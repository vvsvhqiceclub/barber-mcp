<?php

namespace App\Booking;

use App\Models\Barber;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Board
{
    /** @return list<CarbonImmutable> */
    public function days(int $count = 6): array
    {
        $days = [];

        for ($day = CarbonImmutable::today(); count($days) < $count; $day = $day->addDay()) {
            if ($this->isOpen($day) && $day->setTimeFromTimeString(config('shop.closes'))->isFuture()) {
                $days[] = $day;
            }
        }

        return $days;
    }

    /** @return array<string, array<string, string>> free, taken, yours or past, by barber and time */
    public function day(string $visitor, CarbonImmutable $day): array
    {
        $owners = DB::table('booked_slots')
            ->join('bookings', 'bookings.id', '=', 'booked_slots.booking_id')
            ->whereBetween('booked_slots.starts_at', [$day->startOfDay(), $day->endOfDay()])
            ->get(['booked_slots.barber_id', 'booked_slots.starts_at', 'bookings.visitor_id'])
            ->groupBy('barber_id')
            ->map(fn ($slots) => $slots->pluck('visitor_id', 'starts_at'));

        $board = [];

        foreach (Barber::orderBy('id')->get() as $barber) {
            $closes = $day->setTimeFromTimeString(config('shop.closes'));

            for ($at = $day->setTimeFromTimeString(config('shop.opens')); $at < $closes; $at = $at->addMinutes(config('shop.slot_minutes'))) {
                $owner = $owners->get($barber->id)?->get($at->toDateTimeString());

                $board[$barber->name][$at->format('H:i')] = match (true) {
                    $owner === $visitor => 'yours',
                    $at->isPast() || ! $this->isOpen($day) => 'past',
                    $owner !== null => 'taken',
                    default => 'free',
                };
            }
        }

        return $board;
    }

    /** @return Collection<int, Booking> */
    public function upcoming(string $visitor): Collection
    {
        return Booking::with(['barber', 'service'])
            ->where('visitor_id', $visitor)
            ->whereNull('cancelled_at')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get();
    }

    private function isOpen(CarbonImmutable $day): bool
    {
        return ! in_array($day->dayOfWeek, config('shop.closed_weekdays'), true);
    }
}
