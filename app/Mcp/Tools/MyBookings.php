<?php

namespace App\Mcp\Tools;

use App\Mcp\Visitor;
use App\Models\Booking;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class MyBookings extends Tool
{
    protected string $name = 'my_bookings';

    protected string $title = 'Your bookings';

    protected string $description = 'Lists the visitor\'s own upcoming bookings.';

    public function handle(): ResponseFactory
    {
        return Response::structured([
            'bookings' => Booking::with(['barber', 'service'])
                ->where('visitor_id', Visitor::id())
                ->whereNull('cancelled_at')
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->get()
                ->map->summary()
                ->all(),
        ]);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'bookings' => $schema->array()->items($schema->object(BookingSchema::fields($schema)))->required(),
        ];
    }
}
