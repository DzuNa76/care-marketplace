<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingCancellationRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_ESCALATED = 'escalated';

    protected $fillable = [
        'booking_id',
        'requester_id',
        'reason',
        'status',
        'response_deadline',
        'responded_by',
        'response_reason',
        'responded_at',
        'admin_id',
        'admin_notes',
        'admin_decided_at',
    ];

    protected function casts(): array
    {
        return [
            'response_deadline' => 'datetime',
            'responded_at' => 'datetime',
            'admin_decided_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
