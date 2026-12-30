<?php

namespace Tests\Feature;

use App\Mcp\BarberServer;
use App\Mcp\Tools\FindSlots;
use App\Mcp\Tools\ListServices;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 12:10:00'); // a Monday
    }

    private function mcp(string $tool, array $arguments = [], ?string $key = null, string $visitor = 'anna'): TestResponse
    {
        return $this->withSession(['visitor' => $visitor])->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => array_filter([
                'name' => $tool,
                'arguments' => (object) $arguments,
                '_meta' => $key ? ['app.tensorpass/idempotencyKey' => $key] : null,
            ]),
        ])->assertOk();
    }

    private function visit(array $changes = []): array
    {
        return $changes + ['service' => 'Haircut', 'barber' => 'Marks', 'starts_at' => '2027-01-05 17:00', 'client_name' => 'Jana'];
    }

    public function test_lists_services(): void
    {
        BarberServer::tool(ListServices::class)->assertOk()->assertStructuredContentCount(3, 'services');
    }

    public function test_slots_start_in_the_future_and_end_before_closing(): void
    {
        BarberServer::tool(FindSlots::class, ['service' => 'Haircut and beard', 'date' => '2027-01-04', 'barber' => 'Marks'])
            ->assertStructuredContentPath('free.0.times.0', '12:30')
            ->assertStructuredContentPath('free.0.times', fn ($times) => collect($times)->last() === '18:00');
    }

    public function test_closed_on_sunday(): void
    {
        BarberServer::tool(FindSlots::class, ['service' => 'Haircut', 'date' => '2027-01-10', 'barber' => 'Marks'])
            ->assertStructuredContentPath('free.0.times', []);
    }

    public function test_a_date_with_the_wrong_year_is_an_error_and_not_a_full_day(): void
    {
        $this->mcp('find_slots', ['service' => 'Haircut', 'date' => '2026-01-05'])
            ->assertJsonPath('result.isError', true)
            ->assertSee('Today is Monday 2027-01-04');
    }

    public function test_the_chat_is_told_the_dates_across_new_year(): void
    {
        $this->travelTo('2026-12-30 12:00:00');
        $this->get('/')->assertSee('Sat 2027-01-02');
    }

    public function test_a_booking_takes_every_slot_it_covers(): void
    {
        $this->mcp('book_visit', $this->visit(['service' => 'Haircut and beard']))->assertJsonPath('result.structuredContent.status', 'booked');

        $times = $this->mcp('find_slots', ['service' => 'Haircut', 'date' => '2027-01-05', 'barber' => 'Marks'])
            ->json('result.structuredContent.free.0.times');

        $this->assertNotContains('17:00', $times);
        $this->assertNotContains('17:30', $times);
        $this->assertContains('16:30', $times);
        $this->assertContains('18:00', $times);
    }

    public function test_overlapping_booking_is_refused_and_leaves_nothing_behind(): void
    {
        $this->mcp('book_visit', $this->visit(['starts_at' => '2027-01-05 17:30']));
        $this->mcp('book_visit', $this->visit(['service' => 'Haircut and beard']), visitor: 'peter')->assertJsonPath('result.isError', true);

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, DB::table('booked_slots')->count());
    }

    public function test_a_repeated_call_books_once(): void
    {
        $first = $this->mcp('book_visit', $this->visit(), key: 'k1')->json('result.structuredContent');
        $second = $this->mcp('book_visit', $this->visit(), key: 'k1')->json('result.structuredContent');

        $this->assertSame($first, $second);
        $this->assertSame(1, Booking::count());
    }

    public function test_the_same_key_from_another_visitor_is_another_call(): void
    {
        $this->mcp('book_visit', $this->visit(), key: 'k1');
        $this->mcp('book_visit', $this->visit(), key: 'k1', visitor: 'peter')->assertJsonPath('result.isError', true);
    }

    public function test_refuses_times_outside_the_schedule(): void
    {
        foreach (['2027-01-04 11:00', '2027-01-05 17:10', '2027-01-05 19:00', '2027-01-10 12:00', '2027-06-01 12:00'] as $start) {
            $this->mcp('book_visit', $this->visit(['starts_at' => $start]))->assertJsonPath('result.isError', true);
        }

        $this->assertSame(0, Booking::count());
    }

    public function test_visitors_see_and_cancel_only_their_own_bookings(): void
    {
        $id = $this->mcp('book_visit', $this->visit())->json('result.structuredContent.booking_id');

        $this->mcp('my_bookings', visitor: 'peter')->assertJsonPath('result.structuredContent.bookings', []);
        $this->mcp('cancel_booking', ['booking_id' => $id], visitor: 'peter')->assertJsonPath('result.isError', true);
        $this->mcp('cancel_booking', ['booking_id' => $id])->assertJsonPath('result.structuredContent.status', 'cancelled');
        $this->mcp('book_visit', $this->visit(), visitor: 'peter')->assertJsonPath('result.structuredContent.status', 'booked');
    }

    public function test_page_shows_the_chat(): void
    {
        $this->get('/')->assertOk()->assertSee('mcp="/mcp"', false)->assertSee('Haircut and beard');
    }

    public function test_board_marks_the_visitors_own_time_and_hides_who_took_the_rest(): void
    {
        $this->mcp('book_visit', $this->visit());
        $this->mcp('book_visit', $this->visit(['starts_at' => '2027-01-05 12:00', 'client_name' => 'Peteris']), visitor: 'peter');

        $this->withSession(['visitor' => 'anna'])->get('/board?day=2027-01-05')
            ->assertSee('title="17:00 yours"', false)
            ->assertSee('title="12:00 taken"', false)
            ->assertSee('Your booking: Haircut with Marks')
            ->assertDontSee('Peteris');
    }

    public function test_filling_the_calendar_twice_adds_nothing(): void
    {
        $this->artisan('shop:fill');
        $count = Booking::count();
        $this->artisan('shop:fill');

        $this->assertGreaterThan(100, $count);
        $this->assertSame($count, Booking::count());
    }
}
