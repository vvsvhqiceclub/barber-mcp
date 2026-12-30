# Barber MCP

A barbershop site where visitors book through a chat. The chat is [AI Connect](https://github.com/tensorpass/aiconnect), the booking tools are an MCP server built with [laravel/mcp](https://github.com/laravel/mcp).

## Run it

PHP 8.3+ with SQLite, and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan shop:fill   # made-up clients, so some times are taken
php artisan serve
```

Open http://localhost:8000. To give visitors free answers, put a TensorPass site key in `TENSORPASS_SITE_KEY`.

## Tools

| Tool | What it does | Asks first |
| --- | --- | --- |
| `list_services` | services, prices, barbers, hours | no |
| `find_slots` | free times for a service on a day | no |
| `my_bookings` | the visitor's upcoming bookings | no |
| `book_visit` | books a visit | yes |
| `cancel_booking` | cancels the visitor's own booking | yes |

## How it holds up

- **Two people, one time.** Every booking writes its half hours to `booked_slots`, where barber and time are the primary key. The database refuses the second booking, whatever the app checked before.
- **One call sent twice.** AI Connect puts an idempotency key in the call's `_meta`. It is stored with the booking, so a copy gets the first result back.
- **The model is not trusted.** The server checks opening hours, the slot grid and who owns a booking. The visitor comes from the session, never from an argument.

`php artisan test` covers these. I also ran the server against AI Connect's `McpToolSource`: two servers racing for one slot, and a proxy that drops the answer after the booking was made.

## Limits

It is a demo: made up data, no accounts, no payments, one time zone. A visitor who clears cookies loses access to their bookings.

Made with Claude Code.

The fonts, Jost and Onest, are under the SIL Open Font License.
