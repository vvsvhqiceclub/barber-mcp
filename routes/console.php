<?php

use App\Booking\BookingException;
use App\Booking\Bookings;
use App\Models\Barber;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;

Artisan::command('shop:fill', function (Bookings $bookings) {
    $visitor = '00000000-0000-0000-0000-000000000000';
    $services = Service::orderBy('id')->get();

    foreach (range(0, config('shop.days_ahead')) as $ahead) {
        $day = CarbonImmutable::today()->addDays($ahead);

        foreach (Barber::all() as $barber) {
            foreach (range(1, 6) as $i) {
                $key = $day->toDateString()."-{$barber->id}-$i";
                $pick = crc32($key);
                $start = $day->setTimeFromTimeString(config('shop.opens'))->addMinutes(30 * ($pick % 17));

                try {
                    $bookings->book($visitor, $services[$pick % 3], $barber, $start, 'Demo client', $key);
                } catch (BookingException) {
                }
            }
        }
    }
})->purpose('Fill the calendar with made-up clients');
