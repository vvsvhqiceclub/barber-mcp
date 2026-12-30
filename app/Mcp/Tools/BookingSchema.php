<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;

class BookingSchema
{
    public static function fields(JsonSchema $schema): array
    {
        return [
            'booking_id' => $schema->integer()->required(),
            'service' => $schema->string()->required(),
            'barber' => $schema->string()->required(),
            'starts_at' => $schema->string()->required(),
            'price_eur' => $schema->number()->required(),
            'status' => $schema->string()->enum(['booked', 'cancelled'])->required(),
        ];
    }
}
