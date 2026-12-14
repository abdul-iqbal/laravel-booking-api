# Laravel Booking API

[![Tests](https://github.com/abdul-iqbal/laravel-booking-api/actions/workflows/tests.yml/badge.svg)](https://github.com/abdul-iqbal/laravel-booking-api/actions/workflows/tests.yml)

A client-safe Laravel 13 scheduling API that demonstrates versioned routing, API-key authentication, conflict detection, validated partial updates, resource serialization, automated tests, and CI.

**Status:** runnable engineering sample. It uses synthetic data and intentionally excludes client code.

## Technical highlights

- Versioned `/api/v1` routes outside the browser/CSRF middleware stack
- API-key authentication and rate limiting for every endpoint
- Form Requests and API Resources for validation and controlled serialization
- Booking interval validation for create and partial-update requests
- Overlap protection for active bookings
- Eloquent model casting for schedule data
- Filterable, paginated list endpoint for calendars and dashboards
- SQLite-friendly migration-first design with useful indexes
- Feature tests covering authentication, validation, conflicts, cancellation, updates, and filtering
- GitHub Actions test and formatting checks across supported PHP versions

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Set a local `PORTFOLIO_API_KEY`, then send it as `X-API-Key`:

```bash
curl -H 'X-API-Key: replace-with-a-local-development-key' \
  'http://127.0.0.1:8000/api/v1/bookings?date=2027-01-10'
```

## Endpoints

| Method | Route | Purpose |
| --- | --- | --- |
| `GET` | `/api/v1/bookings` | Paginated list; optional `date=YYYY-MM-DD` filter |
| `POST` | `/api/v1/bookings` | Create a non-overlapping booking |
| `GET` | `/api/v1/bookings/{booking}` | Retrieve one booking |
| `PUT/PATCH` | `/api/v1/bookings/{booking}` | Update a booking with full interval validation |

The machine-readable API contract is available in [`docs/openapi.yaml`](docs/openapi.yaml).

## Verification

```bash
composer test
vendor/bin/pint --test
```

The API returns `401` for a missing/invalid key, `422` for invalid data, and `409` for an overlapping active booking.

## Scope note

This is original, client-safe showcase code. The API-key middleware demonstrates a service-to-service boundary; a production application would normally use an identity provider, scoped tokens, per-user authorization policies, durable audit events, and database-specific concurrency controls.

## License and security

The sample code is available under the [MIT License](LICENSE). Please report suspected vulnerabilities using the [security policy](SECURITY.md).
