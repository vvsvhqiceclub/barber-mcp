<?php

namespace App\Booking;

use App\Models\Barber;
use App\Models\Booking;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class Bookings
{
    public function __construct(private Schedule $schedule) {}

    public function book(string $visitor, Service $service, Barber $barber, CarbonImmutable $start, string $client, ?string $key = null): Booking
    {
        if ($existing = $this->findByKey($visitor, $key)) {
            return $existing;
        }

        if (! $this->schedule->isOpenFor($service, $start)) {
            throw new BookingException('The shop takes no bookings at that time. Call find_slots for free times.');
        }

        try {
            return DB::transaction(function () use ($visitor, $service, $barber, $start, $client, $key) {
                $booking = Booking::create([
                    'visitor_id' => $visitor,
                    'service_id' => $service->id,
                    'barber_id' => $barber->id,
                    'client_name' => $client,
                    'starts_at' => $start,
                    'idempotency_key' => $key,
                ]);

                DB::table('booked_slots')->insert(array_map(
                    fn ($slot) => ['booking_id' => $booking->id, 'barber_id' => $barber->id, 'starts_at' => $slot],
                    $this->schedule->slots($service, $start),
                ));

                return $booking;
            });
        } catch (UniqueConstraintViolationException) {
            // a copy of the same call may have won the race
            return $this->findByKey($visitor, $key)
                ?? throw new BookingException('That time was just taken. Call find_slots and offer another one.');
        }
    }

    public function cancel(string $visitor, int $id): Booking
    {
        $booking = Booking::where('visitor_id', $visitor)->find($id)
            ?? throw new BookingException('This visitor has no booking with that id.');

        if ($booking->cancelled_at) {
            return $booking;
        }

        if ($booking->starts_at->isPast()) {
            throw new BookingException('That visit has already started and cannot be cancelled.');
        }

        DB::transaction(function () use ($booking) {
            DB::table('booked_slots')->where('booking_id', $booking->id)->delete();
            $booking->update(['cancelled_at' => now()]);
        });

        return $booking;
    }

    private function findByKey(string $visitor, ?string $key): ?Booking
    {
        return $key === null ? null : Booking::where('visitor_id', $visitor)->where('idempotency_key', $key)->first();
    }
}
