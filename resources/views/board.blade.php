<div class="days">
    @foreach ($days as $tab)
        <button type="button" data-day="{{ $tab->toDateString() }}" aria-pressed="{{ $tab->isSameDay($day) ? 'true' : 'false' }}">{{ $tab->format('D j') }}</button>
    @endforeach
</div>
@foreach ($barbers as $name => $slots)
    <div class="row">
        <b>{{ $name }}</b>
        <div class="slots">
            @foreach ($slots as $time => $state)
                <i class="{{ $state }}" title="{{ $time }} {{ $state }}"></i>
            @endforeach
        </div>
    </div>
@endforeach
<div class="row hours">
    <span>{{ $day->format('j M') }}</span>
    <div><span>{{ config('shop.opens') }}</span><span>{{ config('shop.closes') }}</span></div>
</div>
<p class="legend"><i class="free"></i> free <i class="taken"></i> taken <i class="yours"></i> yours</p>
@forelse ($upcoming as $booking)
    <p class="mine" data-booking="{{ $booking->id }}" data-day="{{ $booking->starts_at->toDateString() }}">Your booking: {{ $booking->service->name }} with {{ $booking->barber->name }}, {{ $booking->starts_at->format('D j M, H:i') }}</p>
@empty
    <p class="note">You have no bookings yet. Ask the chat for one and it shows up here.</p>
@endforelse
