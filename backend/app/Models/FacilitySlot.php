<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use App\Enums\SlotStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FacilitySlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'facility_id',
        'slot_date',
        'start_time',
        'end_time',
        'status',
        'block_reason',
        'blocked_by',
        'blocked_at',
    ];

    protected function casts(): array
    {
        return [
            'slot_date' => 'date:Y-m-d',
            'status' => SlotStatus::class,
            'blocked_at' => 'datetime',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function activeReservation(): HasOne
    {
        return $this->hasOne(Reservation::class)
            ->whereIn('status', ReservationStatus::activeValues());
    }

    public function startDateTime(): Carbon
    {
        $date = $this->slot_date instanceof Carbon
            ? $this->slot_date->format('Y-m-d')
            : (string) $this->slot_date;

        return Carbon::parse("{$date} {$this->start_time}", config('app.timezone'));
    }

    public function endDateTime(): Carbon
    {
        $date = $this->slot_date instanceof Carbon
            ? $this->slot_date->format('Y-m-d')
            : (string) $this->slot_date;

        return Carbon::parse("{$date} {$this->end_time}", config('app.timezone'));
    }
}
