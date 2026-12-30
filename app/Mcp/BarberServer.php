<?php

namespace App\Mcp;

use App\Mcp\Tools\BookVisit;
use App\Mcp\Tools\CancelBooking;
use App\Mcp\Tools\FindSlots;
use App\Mcp\Tools\ListServices;
use App\Mcp\Tools\MyBookings;
use Laravel\Mcp\Server;

class BarberServer extends Server
{
    protected string $name = 'Barbershop';

    protected string $version = '1.0.0';

    protected string $instructions = 'Look up services and free times, then book or cancel a visit.';

    protected array $tools = [ListServices::class, FindSlots::class, BookVisit::class, MyBookings::class, CancelBooking::class];
}
