<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationStatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'reservation_id',
        'changed_by',
        'old_status',
        'new_status',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_status' => ReservationStatus::class,
            'new_status' => ReservationStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
