<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\SlotStatus;
use App\Exceptions\DomainConflictException;
use App\Exceptions\DomainValidationException;
use App\Models\Facility;
use App\Models\FacilitySlot;
use App\Models\Reservation;
use App\Models\ReservationStatusHistory;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public const PENDING_TTL_MINUTES = 30;

    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function createBooking(
        User $user,
        int $facilityId,
        int $sportId,
        int $slotId,
        ?string $notes = null
    ): Reservation {
        if (! $user->is_active) {
            throw new DomainValidationException('Akun Anda tidak aktif.');
        }

        if (! $user->isUser()) {
            throw new DomainValidationException('Saat ini hanya role User yang dapat membuat booking.');
        }

        $facility = Facility::findOrFail($facilityId);
        if (! $facility->is_active) {
            throw new DomainValidationException('Fasilitas sedang tidak aktif.');
        }

        $sport = Sport::where('id', $sportId)->where('is_active', true)->first();
        if (! $sport) {
            throw new DomainValidationException('Olahraga tidak ditemukan atau sedang tidak aktif.');
        }

        $sportAttached = $facility->sports()->where('sports.id', $sport->id)->exists();
        if (! $sportAttached) {
            throw new DomainValidationException('Olahraga yang dipilih tidak tersedia pada fasilitas ini.');
        }

        return DB::transaction(function () use ($user, $facility, $sport, $slotId, $notes) {
            // Lock order: slot first
            $slot = FacilitySlot::where('id', $slotId)->lockForUpdate()->firstOrFail();

            if ($slot->facility_id !== $facility->id) {
                throw new DomainValidationException('Slot tidak sesuai dengan fasilitas yang dipilih.');
            }

            if ($slot->startDateTime()->lte(now())) {
                throw new DomainValidationException('Slot waktu sudah dimulai atau telah berlalu.');
            }

            if ($slot->status === SlotStatus::BLOCKED) {
                throw new DomainConflictException('Slot sedang ditutup/diblokir untuk operasional.');
            }

            if ($slot->status !== SlotStatus::AVAILABLE) {
                throw new DomainConflictException('Slot sudah dipesan atau sedang menunggu persetujuan.');
            }

            $hasActiveReservation = Reservation::where('facility_slot_id', $slot->id)
                ->whereIn('status', ReservationStatus::activeValues())
                ->lockForUpdate()
                ->exists();

            if ($hasActiveReservation) {
                throw new DomainConflictException('Slot sudah ditempati oleh booking aktif lain.');
            }

            $reservation = Reservation::create([
                'booking_code' => 'TMP-' . Str::random(24),
                'user_id' => $user->id,
                'facility_id' => $facility->id,
                'sport_id' => $sport->id,
                'facility_slot_id' => $slot->id,
                'status' => ReservationStatus::PENDING,
                'notes' => $notes,
                'expires_at' => now()->addMinutes(self::PENDING_TTL_MINUTES),
            ]);

            $bookingCode = sprintf('BC-%s-%06d', now()->format('Y'), $reservation->id);
            $reservation->update(['booking_code' => $bookingCode]);

            $slot->update(['status' => SlotStatus::PENDING]);

            ReservationStatusHistory::create([
                'reservation_id' => $reservation->id,
                'changed_by' => $user->id,
                'old_status' => null,
                'new_status' => ReservationStatus::PENDING,
                'notes' => 'Pengajuan booking dibuat. Menunggu persetujuan Facilitator (batas 30 menit).',
                'created_at' => now(),
            ]);

            $this->auditLogService->log($user, 'reservation.created', 'Reservation', $reservation->id, [
                'booking_code' => $bookingCode,
                'facility_id' => $facility->id,
                'sport_id' => $sport->id,
                'facility_slot_id' => $slot->id,
            ]);

            return $reservation->load(['user', 'facility', 'sport', 'slot', 'reviewer', 'statusHistories.changer']);
        });
    }

    public function approveBooking(User $facilitator, Reservation $reservation): Reservation
    {
        if ($this->expireIfOverdue($reservation)) {
            throw new DomainConflictException('Pengajuan booking sudah kedaluwarsa (melewati batas 30 menit) dan slot telah dilepas.');
        }

        return DB::transaction(function () use ($facilitator, $reservation) {
            // Consistent lock order: slot first, reservation second
            $slot = FacilitySlot::where('id', $reservation->facility_slot_id)->lockForUpdate()->firstOrFail();
            $locked = Reservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::PENDING) {
                throw new DomainConflictException('Hanya booking dengan status pending yang dapat disetujui.');
            }

            if ($locked->expires_at !== null && $locked->expires_at->lte(now())) {
                throw new DomainConflictException('Pengajuan booking sudah kedaluwarsa dan tidak dapat disetujui.');
            }

            $otherConfirmed = Reservation::where('facility_slot_id', $slot->id)
                ->where('id', '!=', $locked->id)
                ->whereIn('status', ReservationStatus::activeValues())
                ->exists();

            if ($otherConfirmed) {
                throw new DomainConflictException('Terdapat booking aktif lain pada slot ini.');
            }

            $oldStatus = $locked->status;

            $locked->update([
                'status' => ReservationStatus::CONFIRMED,
                'reviewed_by' => $facilitator->id,
                'reviewed_at' => now(),
            ]);

            $slot->update(['status' => SlotStatus::BOOKED]);

            ReservationStatusHistory::create([
                'reservation_id' => $locked->id,
                'changed_by' => $facilitator->id,
                'old_status' => $oldStatus,
                'new_status' => ReservationStatus::CONFIRMED,
                'notes' => 'Booking disetujui oleh Facilitator.',
                'created_at' => now(),
            ]);

            $this->auditLogService->log($facilitator, 'reservation.approved', 'Reservation', $locked->id, [
                'booking_code' => $locked->booking_code,
                'facility_slot_id' => $slot->id,
            ]);

            return $locked->fresh(['user', 'facility', 'sport', 'slot', 'reviewer', 'statusHistories.changer']);
        });
    }

    public function rejectBooking(User $facilitator, Reservation $reservation, string $reason): Reservation
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainValidationException('Alasan penolakan wajib diisi.');
        }

        if ($this->expireIfOverdue($reservation)) {
            throw new DomainConflictException('Pengajuan booking sudah kedaluwarsa (melewati batas 30 menit) dan slot telah dilepas.');
        }

        return DB::transaction(function () use ($facilitator, $reservation, $cleanReason) {
            // Consistent lock order: slot first, reservation second
            $slot = FacilitySlot::where('id', $reservation->facility_slot_id)->lockForUpdate()->firstOrFail();
            $locked = Reservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::PENDING) {
                throw new DomainConflictException('Hanya booking dengan status pending yang dapat ditolak.');
            }

            $oldStatus = $locked->status;

            $locked->update([
                'status' => ReservationStatus::REJECTED,
                'reviewed_by' => $facilitator->id,
                'reviewed_at' => now(),
                'rejection_reason' => $cleanReason,
            ]);

            if ($slot->status === SlotStatus::PENDING) {
                $slot->update(['status' => SlotStatus::AVAILABLE]);
            }

            ReservationStatusHistory::create([
                'reservation_id' => $locked->id,
                'changed_by' => $facilitator->id,
                'old_status' => $oldStatus,
                'new_status' => ReservationStatus::REJECTED,
                'notes' => $cleanReason,
                'created_at' => now(),
            ]);

            $this->auditLogService->log($facilitator, 'reservation.rejected', 'Reservation', $locked->id, [
                'booking_code' => $locked->booking_code,
                'reason' => $cleanReason,
            ]);

            return $locked->fresh(['user', 'facility', 'sport', 'slot', 'reviewer', 'statusHistories.changer']);
        });
    }

    public function cancelBooking(User $actor, Reservation $reservation): Reservation
    {
        if ($reservation->user_id !== $actor->id) {
            throw new DomainValidationException('Anda hanya dapat membatalkan booking milik sendiri.');
        }

        return DB::transaction(function () use ($actor, $reservation) {
            // Consistent lock order: slot first, reservation second
            $slot = FacilitySlot::where('id', $reservation->facility_slot_id)->lockForUpdate()->firstOrFail();
            $locked = Reservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isActive()) {
                throw new DomainConflictException('Booking dengan status saat ini tidak dapat dibatalkan.');
            }

            if (now()->gte($slot->startDateTime())) {
                throw new DomainValidationException('Pembatalan ditolak karena waktu mulai slot sudah lewat atau sedang berlangsung.');
            }

            $oldStatus = $locked->status;

            $locked->update([
                'status' => ReservationStatus::CANCELLED,
                'cancelled_at' => now(),
            ]);

            if (in_array($slot->status, [SlotStatus::PENDING, SlotStatus::BOOKED], true)) {
                $slot->update(['status' => SlotStatus::AVAILABLE]);
            }

            ReservationStatusHistory::create([
                'reservation_id' => $locked->id,
                'changed_by' => $actor->id,
                'old_status' => $oldStatus,
                'new_status' => ReservationStatus::CANCELLED,
                'notes' => 'Booking dibatalkan oleh pemesan.',
                'created_at' => now(),
            ]);

            $this->auditLogService->log($actor, 'reservation.cancelled', 'Reservation', $locked->id, [
                'booking_code' => $locked->booking_code,
                'old_status' => $oldStatus->value,
            ]);

            return $locked->fresh(['user', 'facility', 'sport', 'slot', 'reviewer', 'statusHistories.changer']);
        });
    }

    public function markOutcome(User $facilitator, Reservation $reservation, ReservationStatus $outcome): Reservation
    {
        if (! in_array($outcome, [ReservationStatus::COMPLETED, ReservationStatus::NO_SHOW], true)) {
            throw new DomainValidationException('Status akhir harus completed atau no_show.');
        }

        return DB::transaction(function () use ($facilitator, $reservation, $outcome) {
            $slot = FacilitySlot::where('id', $reservation->facility_slot_id)->lockForUpdate()->firstOrFail();
            $locked = Reservation::where('id', $reservation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::CONFIRMED) {
                throw new DomainConflictException('Hanya booking berstatus confirmed yang dapat ditandai selesai atau no-show.');
            }

            if (now()->lt($slot->endDateTime())) {
                throw new DomainValidationException('Status historis hanya dapat ditetapkan setelah waktu penggunaan slot selesai.');
            }

            $locked->update(['status' => $outcome]);

            ReservationStatusHistory::create([
                'reservation_id' => $locked->id,
                'changed_by' => $facilitator->id,
                'old_status' => ReservationStatus::CONFIRMED,
                'new_status' => $outcome,
                'notes' => $outcome === ReservationStatus::COMPLETED
                    ? 'Booking Finished — penggunaan fasilitas selesai.'
                    : 'Pemesan tidak hadir (no-show).',
                'created_at' => now(),
            ]);

            $this->auditLogService->log($facilitator, "reservation.{$outcome->value}", 'Reservation', $locked->id, [
                'booking_code' => $locked->booking_code,
            ]);

            return $locked->fresh(['user', 'facility', 'sport', 'slot', 'reviewer', 'statusHistories.changer']);
        });
    }

    public function expirePendingReservations(): int
    {
        $candidates = Reservation::where('status', ReservationStatus::PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->select(['id', 'facility_slot_id'])
            ->get();

        $expiredCount = 0;

        foreach ($candidates as $candidate) {
            $didExpire = DB::transaction(function () use ($candidate) {
                // Consistent lock order: slot first, reservation second
                $slot = FacilitySlot::where('id', $candidate->facility_slot_id)->lockForUpdate()->first();
                $locked = Reservation::where('id', $candidate->id)->lockForUpdate()->first();

                if (! $locked || $locked->status !== ReservationStatus::PENDING) {
                    return false;
                }

                if ($locked->expires_at === null || $locked->expires_at->gt(now())) {
                    return false;
                }

                $locked->update(['status' => ReservationStatus::EXPIRED]);

                if ($slot && $slot->status === SlotStatus::PENDING) {
                    $slot->update(['status' => SlotStatus::AVAILABLE]);
                }

                ReservationStatusHistory::create([
                    'reservation_id' => $locked->id,
                    'changed_by' => null,
                    'old_status' => ReservationStatus::PENDING,
                    'new_status' => ReservationStatus::EXPIRED,
                    'notes' => 'Booking kedaluwarsa otomatis setelah melewati batas tunggu 30 menit.',
                    'created_at' => now(),
                ]);

                $this->auditLogService->log(null, 'reservation.expired', 'Reservation', $locked->id, [
                    'booking_code' => $locked->booking_code,
                    'facility_slot_id' => $locked->facility_slot_id,
                ]);

                return true;
            });

            if ($didExpire) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /**
     * Automatically mark confirmed bookings whose booking date has passed as Booking Finished (completed).
     */
    public function finishPastConfirmedReservations(): int
    {
        $todayStr = today()->format('Y-m-d');

        $candidates = Reservation::query()
            ->join('facility_slots', 'reservations.facility_slot_id', '=', 'facility_slots.id')
            ->where('reservations.status', ReservationStatus::CONFIRMED->value)
            ->whereDate('facility_slots.slot_date', '<', $todayStr)
            ->select(['reservations.id', 'reservations.facility_slot_id'])
            ->get();

        $finishedCount = 0;

        foreach ($candidates as $candidate) {
            $didFinish = DB::transaction(function () use ($candidate, $todayStr) {
                $slot = FacilitySlot::where('id', $candidate->facility_slot_id)->lockForUpdate()->first();
                $locked = Reservation::where('id', $candidate->id)->lockForUpdate()->first();

                if (! $locked || ! $slot || $locked->status !== ReservationStatus::CONFIRMED) {
                    return false;
                }

                if ($slot->slot_date->format('Y-m-d') >= $todayStr) {
                    return false;
                }

                $locked->update(['status' => ReservationStatus::COMPLETED]);

                ReservationStatusHistory::create([
                    'reservation_id' => $locked->id,
                    'changed_by' => null,
                    'old_status' => ReservationStatus::CONFIRMED,
                    'new_status' => ReservationStatus::COMPLETED,
                    'notes' => 'Status otomatis berubah menjadi Booking Finished karena tanggal booking telah terlewati.',
                    'created_at' => now(),
                ]);

                $this->auditLogService->log(null, 'reservation.auto_finished', 'Reservation', $locked->id, [
                    'booking_code' => $locked->booking_code,
                    'slot_date' => $slot->slot_date->format('Y-m-d'),
                ]);

                return true;
            });

            if ($didFinish) {
                $finishedCount++;
            }
        }

        return $finishedCount;
    }

    public function blockSlot(User $facilitator, FacilitySlot $slot, string $reason): FacilitySlot
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new DomainValidationException('Alasan penutupan slot wajib diisi.');
        }

        return DB::transaction(function () use ($facilitator, $slot, $cleanReason) {
            $lockedSlot = FacilitySlot::where('id', $slot->id)->lockForUpdate()->firstOrFail();

            $hasActive = Reservation::where('facility_slot_id', $lockedSlot->id)
                ->whereIn('status', ReservationStatus::activeValues())
                ->lockForUpdate()
                ->exists();

            if ($hasActive || in_array($lockedSlot->status, [SlotStatus::PENDING, SlotStatus::BOOKED], true)) {
                throw new DomainConflictException('Slot memiliki booking pending atau confirmed. Selesaikan/tolak booking terlebih dahulu sebelum memblokir slot.');
            }

            if ($lockedSlot->status === SlotStatus::BLOCKED) {
                throw new DomainConflictException('Slot sudah dalam status diblokir.');
            }

            $lockedSlot->update([
                'status' => SlotStatus::BLOCKED,
                'block_reason' => $cleanReason,
                'blocked_by' => $facilitator->id,
                'blocked_at' => now(),
            ]);

            $this->auditLogService->log($facilitator, 'slot.blocked', 'FacilitySlot', $lockedSlot->id, [
                'slot_date' => $lockedSlot->slot_date->format('Y-m-d'),
                'start_time' => $lockedSlot->start_time,
                'reason' => $cleanReason,
            ]);

            return $lockedSlot->fresh(['blocker']);
        });
    }

    public function unblockSlot(User $facilitator, FacilitySlot $slot): FacilitySlot
    {
        return DB::transaction(function () use ($facilitator, $slot) {
            $lockedSlot = FacilitySlot::where('id', $slot->id)->lockForUpdate()->firstOrFail();

            if ($lockedSlot->status !== SlotStatus::BLOCKED) {
                throw new DomainConflictException('Slot tidak sedang diblokir.');
            }

            $lockedSlot->update([
                'status' => SlotStatus::AVAILABLE,
                'block_reason' => null,
                'blocked_by' => null,
                'blocked_at' => null,
            ]);

            $this->auditLogService->log($facilitator, 'slot.unblocked', 'FacilitySlot', $lockedSlot->id, [
                'slot_date' => $lockedSlot->slot_date->format('Y-m-d'),
                'start_time' => $lockedSlot->start_time,
            ]);

            return $lockedSlot->fresh();
        });
    }

    private function expireIfOverdue(Reservation $reservation): bool
    {
        if (
            $reservation->status !== ReservationStatus::PENDING
            || $reservation->expires_at === null
            || $reservation->expires_at->gt(now())
        ) {
            return false;
        }

        return DB::transaction(function () use ($reservation) {
            $slot = FacilitySlot::where('id', $reservation->facility_slot_id)->lockForUpdate()->first();
            $locked = Reservation::where('id', $reservation->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== ReservationStatus::PENDING) {
                return false;
            }

            if ($locked->expires_at === null || $locked->expires_at->gt(now())) {
                return false;
            }

            $locked->update(['status' => ReservationStatus::EXPIRED]);

            if ($slot && $slot->status === SlotStatus::PENDING) {
                $slot->update(['status' => SlotStatus::AVAILABLE]);
            }

            ReservationStatusHistory::create([
                'reservation_id' => $locked->id,
                'changed_by' => null,
                'old_status' => ReservationStatus::PENDING,
                'new_status' => ReservationStatus::EXPIRED,
                'notes' => 'Booking kedaluwarsa otomatis karena melewati batas waktu 30 menit.',
                'created_at' => now(),
            ]);

            $this->auditLogService->log(null, 'reservation.expired', 'Reservation', $locked->id, [
                'booking_code' => $locked->booking_code,
            ]);

            return true;
        });
    }
}
