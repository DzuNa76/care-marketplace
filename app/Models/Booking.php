<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    public const STATUS_PENDING_PROVIDER = 'pending_provider';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLATION_REQUESTED = 'cancellation_requested';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'customer_id',
        'provider_service_id',
        'provider_service_price_id',
        'package_name',
        'duration_value',
        'duration_unit',
        'price',
        'scheduled_at',
        'service_address',
        'customer_note',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'duration_value' => 'integer',
            'price' => 'integer',
            'scheduled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function providerService(): BelongsTo
    {
        return $this->belongsTo(ProviderService::class);
    }

    public function providerServicePrice(): BelongsTo
    {
        return $this->belongsTo(ProviderServicePrice::class);
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(BookingCancellationRequest::class);
    }
}
