<?php

namespace App\Mcp\Tools;

use App\Booking\BookingException;
use App\Booking\Bookings;
use App\Mcp\Visitor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsDestructive]
#[IsIdempotent]
class CancelBooking extends Tool
{
    protected string $name = 'cancel_booking';

    protected string $title = 'Cancel a booking';

    protected string $description = 'Cancels one of the visitor\'s own bookings and frees its time.';

    public function schema(JsonSchema $schema): array
    {
        return ['booking_id' => $schema->integer()->description('From my_bookings.')->required()];
    }

    public function handle(Request $request, Bookings $bookings): Response|ResponseFactory
    {
        $input = $request->validate(['booking_id' => 'required|integer']);

        try {
            return Response::structured($bookings->cancel(Visitor::id(), $input['booking_id'])->summary());
        } catch (BookingException $e) {
            return Response::error($e->getMessage());
        }
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return BookingSchema::fields($schema);
    }
}
