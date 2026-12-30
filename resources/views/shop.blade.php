<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="/shop.css?v={{ filemtime(public_path('shop.css')) }}">
    <script src="https://cdn.jsdelivr.net/npm/@tensorpass/aiconnect-elements@0.1.30/dist/aiconnect-elements.js"
        @if (config('shop.site_key')) data-site-key="{{ config('shop.site_key') }}" @endif defer></script>
    <script src="/board.js?v={{ filemtime(public_path('board.js')) }}" defer></script>
</head>
<body>
@include('nav')
<main>
    <section>
        <h1>Tell it when. It books the chair.</h1>
        <ul>
            @foreach ($services as $service)
                <li>
                    <b>{{ $service->name }}</b>
                    <span>{{ $service->minutes }} min</span>
                    <span>€{{ $service->price_cents / 100 }}</span>
                </li>
            @endforeach
        </ul>
        <p>{{ $barbers->pluck('name')->join(', ', ' and ') }}. Monday to Saturday, {{ config('shop.opens') }} to {{ config('shop.closes') }}.</p>
        <p class="note">A demo shop with made-up clients. <a href="https://github.com/vvsvhqiceclub/barber-mcp" target="_blank" rel="noopener">Code on GitHub</a></p>
        <div id="board"></div>
    </section>
    <aiconnect-chat data-aic-theme="dark" variant="inline" mcp="/mcp" approval="ask" heading="Book a visit"
        system="You book visits at a barbershop. Today is {{ now()->format('l Y-m-d') }}, time zone {{ config('app.timezone') }}. The next days are {{ $days }}: take dates from this list. Offer only times find_slots returned. Once you know the service, barber, time and the client's name, call book_visit in the same answer: the chat itself asks the visitor to confirm, so do not ask or announce it. Say a visit is booked or cancelled only after the tool returned it. Answer in the visitor's language."
        tool-labels='{"list_services": "Reading the services", "find_slots": "Checking free times", "book_visit": "Booking the visit", "my_bookings": "Reading your bookings", "cancel_booking": "Cancelling the booking"}'
        suggestions='["Haircut tomorrow after 17:00", "Show my bookings"]'></aiconnect-chat>
</main>
<footer>My real product is <a href="https://bookonslot.com" target="_blank" rel="noopener">Slot</a>, online booking for salons in Latvia.</footer>
</body>
</html>
