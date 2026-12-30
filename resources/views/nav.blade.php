<nav>
    <a href="/" @if (request()->is('/')) aria-current="page" @endif>1. Booking chat</a>
    <a href="/sdk-fix" @if (request()->is('sdk-fix')) aria-current="page" @endif>2. SDK fix</a>
</nav>
