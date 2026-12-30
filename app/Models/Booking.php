<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function summary(): array
    {
        return [
            'booking_id' => $this->id,
            'service' => $this->service->name,
            'barber' => $this->barber->name,
            'starts_at' => $this->starts_at->format('Y-m-d H:i'),
            'price_eur' => $this->service->price_cents / 100,
            'status' => $this->cancelled_at ? 'cancelled' : 'booked',
        ];
    }
}
