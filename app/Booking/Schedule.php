<?php

namespace App\Booking;

use App\Models\Barber;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class Schedule
{
    /** @return array<string, list<string>> free start times by barber name */
    public function free(Service $service, CarbonImmutable $day, ?Barber $only = null): array
    {
        $taken = DB::table('booked_slots')
            ->whereBetween('starts_at', [$day->startOfDay(), $day->endOfDay()])
            ->get()
            ->groupBy('barber_id')
            ->map(fn ($slots) => $slots->pluck('starts_at')->flip());

        $free = [];

        foreach ($only ? [$only] : Barber::orderBy('id')->get() as $barber) {
            $busy = $taken->get($barber->id, collect());

            $free[$barber->name] = array_values(array_map(
                fn ($start) => $start->format('H:i'),
                array_filter(
                    $this->starts($service, $day),
                    fn ($start) => ! collect($this->slots($service, $start))->contains(fn ($slot) => $busy->has($slot)),
                ),
            ));
        }

        return $free;
    }

    public function isOpenFor(Service $service, CarbonImmutable $start): bool
    {
        return collect($this->starts($service, $start))->contains(fn ($open) => $open->equalTo($start));
    }

    /** @return list<string> */
    public function slots(Service $service, CarbonImmutable $start): array
    {
        $step = config('shop.slot_minutes');

        return array_map(
            fn ($i) => $start->addMinutes($i * $step)->toDateTimeString(),
            range(0, (int) ceil($service->minutes / $step) - 1),
        );
    }

    /** @return list<CarbonImmutable> */
    private function starts(Service $service, CarbonImmutable $day): array
    {
        if (in_array($day->dayOfWeek, config('shop.closed_weekdays'), true)
            || $day->startOfDay()->greaterThan(now()->addDays(config('shop.days_ahead')))) {
            return [];
        }

        $last = $day->setTimeFromTimeString(config('shop.closes'))->subMinutes($service->minutes);
        $starts = [];

        for ($at = $day->setTimeFromTimeString(config('shop.opens')); $at <= $last; $at = $at->addMinutes(config('shop.slot_minutes'))) {
            if ($at->isFuture()) {
                $starts[] = $at;
            }
        }

        return $starts;
    }
}
