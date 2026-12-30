<?php

namespace App\Mcp\Tools;

use App\Booking\Schedule;
use App\Models\Barber;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class FindSlots extends Tool
{
    protected string $name = 'find_slots';

    protected string $title = 'Free times';

    protected string $description = 'Finds the free start times for a service on one day, for one barber or for all of them.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'service' => $schema->string()->description('The service\'s name, from list_services.')->required(),
            'date' => $schema->string()->description('Day as YYYY-MM-DD, in the shop\'s time zone.')->required(),
            'barber' => $schema->string()->description('A barber\'s name. Leave out for all barbers.'),
        ];
    }

    public function handle(Request $request, Schedule $schedule): Response|ResponseFactory
    {
        $input = $request->validate([
            'service' => 'required|string|exists:services,name',
            'date' => 'required|date_format:Y-m-d',
            'barber' => 'nullable|string|exists:barbers,name',
        ]);

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $input['date']);
        $last = CarbonImmutable::today()->addDays(config('shop.days_ahead'));

        if ($day->isBefore(today()) || $day->isAfter($last)) {
            return Response::error("{$day->format('l Y-m-d')} cannot be booked. Today is ".now()->format('l Y-m-d').", bookings are open until {$last->toDateString()}. Check the year and call find_slots again.");
        }

        $free = $schedule->free(
            Service::firstWhere('name', $input['service']),
            $day,
            isset($input['barber']) ? Barber::firstWhere('name', $input['barber']) : null,
        );

        return Response::structured([
            'date' => $input['date'],
            'free' => array_map(
                fn ($barber, $times) => ['barber' => $barber, 'times' => $times],
                array_keys($free),
                $free,
            ),
        ]);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'date' => $schema->string()->required(),
            'free' => $schema->array()->items($schema->object([
                'barber' => $schema->string()->required(),
                'times' => $schema->array()->items($schema->string())->required(),
            ]))->required(),
        ];
    }
}
