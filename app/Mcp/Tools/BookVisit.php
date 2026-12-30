<?php

namespace App\Mcp\Tools;

use App\Booking\BookingException;
use App\Booking\Bookings;
use App\Mcp\Visitor;
use App\Models\Barber;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive(false)]
class BookVisit extends Tool
{
    protected string $name = 'book_visit';

    protected string $title = 'Book a visit';

    protected string $description = 'Books a visit at a time find_slots returned. Needs the client\'s name. The visitor confirms the call in the chat.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'service' => $schema->string()->description('The service\'s name, from list_services.')->required(),
            'barber' => $schema->string()->description('The barber\'s name.')->required(),
            'starts_at' => $schema->string()->description('Start as YYYY-MM-DD HH:MM.')->required(),
            'client_name' => $schema->string()->description('Name for the booking.')->required(),
        ];
    }

    public function handle(Request $request, Bookings $bookings): Response|ResponseFactory
    {
        $input = $request->validate([
            'service' => 'required|string|exists:services,name',
            'barber' => 'required|string|exists:barbers,name',
            'starts_at' => 'required|date_format:Y-m-d H:i',
            'client_name' => 'required|string|max:80',
        ]);

        try {
            $booking = $bookings->book(
                Visitor::id(),
                Service::firstWhere('name', $input['service']),
                Barber::firstWhere('name', $input['barber']),
                CarbonImmutable::createFromFormat('!Y-m-d H:i', $input['starts_at']),
                $input['client_name'],
                $request->meta()['app.tensorpass/idempotencyKey'] ?? null,
            );
        } catch (BookingException $e) {
            return Response::error($e->getMessage());
        }

        return Response::structured($booking->summary());
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return BookingSchema::fields($schema);
    }
}
