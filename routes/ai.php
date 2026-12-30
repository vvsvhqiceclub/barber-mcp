<?php

use App\Mcp\BarberServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', BarberServer::class)->middleware(['web', 'throttle:60,1']);
