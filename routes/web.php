<?php

use App\Booking\Board;
use App\Mcp\Visitor;
use App\Models\Barber;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    Visitor::id();

    $days = collect(range(0, 13))->map(fn ($ahead) => now()->addDays($ahead)->format('D Y-m-d'))->join(', ');

    return view('shop', ['days' => $days, 'services' => Service::orderBy('id')->get(), 'barbers' => Barber::orderBy('id')->get()]);
});

Route::get('/board', function (Request $request, Board $board) {
    $request->validate(['day' => 'nullable|date_format:Y-m-d']);
    $days = $board->days();
    $upcoming = $board->upcoming(Visitor::id());
    $day = CarbonImmutable::parse($request->day ?? $upcoming->first()?->starts_at ?? $days[1])->startOfDay();

    return view('board', [
        'days' => $days,
        'day' => $day,
        'barbers' => $board->day(Visitor::id(), $day),
        'upcoming' => $upcoming,
    ]);
});

Route::view('/sdk-fix', 'sdk-fix');
