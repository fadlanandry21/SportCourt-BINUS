<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'action_label' => $this->formatActionLabel(),
            'summary' => $this->formatSummary(),
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'metadata' => $this->metadata,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'role' => $this->user->role?->value,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function formatActionLabel(): string
    {
        return match ($this->action) {
            'user.role_updated' => 'Perubahan Role',
            'user.status_updated' => 'Status Akun',
            'auth.login' => 'Login',
            'auth.logout' => 'Logout',
            'auth.register' => 'Registrasi Akun',
            'profile.updated' => 'Edit Profil',
            'profile.avatar_updated' => 'Upload Foto Profil',
            'profile.avatar_deleted' => 'Hapus Foto Profil',
            default => $this->action,
        };
    }

    private function formatSummary(): string
    {
        $meta = $this->metadata ?? [];
        $targetEmail = $meta['target_email'] ?? $meta['email'] ?? ("User #{$this->entity_id}");

        return match ($this->action) {
            'user.role_updated' => sprintf(
                'Role %s diubah dari %s menjadi %s',
                $targetEmail,
                ucfirst((string) ($meta['old_role'] ?? '-')),
                ucfirst((string) ($meta['new_role'] ?? '-'))
            ),
            'user.status_updated' => sprintf(
                'Akun %s %s',
                $targetEmail,
                ! empty($meta['new_is_active']) ? 'diaktifkan kembali' : 'dinonaktifkan'
            ),
            'auth.register' => "Akun baru {$targetEmail} berhasil mendaftar",
            'auth.login' => 'Berhasil masuk ke sistem',
            'auth.logout' => 'Keluar dari sistem',
            'profile.updated' => 'Memperbarui data profil pribadi',
            'profile.avatar_updated' => 'Mengunggah foto profil baru',
            'profile.avatar_deleted' => 'Menghapus foto profil',
            default => "{$this->entity_type} #{$this->entity_id}",
        };
    }
}
