<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = ['X-API-Key' => 'test-api-key'];

    public function test_api_requires_a_valid_key(): void
    {
        $this->getJson('/api/v1/bookings')->assertUnauthorized();
    }

    public function test_booking_can_be_created_and_returned_as_a_resource(): void
    {
        $response = $this->postJson('/api/v1/bookings', $this->payload(), self::HEADERS);

        $response->assertCreated()
            ->assertJsonPath('data.customer_email', 'client@example.com')
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('bookings', ['customer_email' => 'client@example.com']);
    }

    public function test_invalid_time_range_is_rejected(): void
    {
        $payload = $this->payload([
            'starts_at' => '2027-01-10T11:00:00Z',
            'ends_at' => '2027-01-10T10:00:00Z',
        ]);

        $this->postJson('/api/v1/bookings', $payload, self::HEADERS)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ends_at');
    }

    public function test_overlapping_booking_is_rejected(): void
    {
        Booking::create($this->payload());

        $this->postJson('/api/v1/bookings', $this->payload([
            'customer_email' => 'second@example.com',
            'starts_at' => '2027-01-10T10:30:00Z',
            'ends_at' => '2027-01-10T11:30:00Z',
        ]), self::HEADERS)->assertConflict();
    }

    public function test_cancelled_booking_does_not_block_the_time_slot(): void
    {
        Booking::create($this->payload(['status' => 'cancelled']));

        $this->postJson('/api/v1/bookings', $this->payload([
            'customer_email' => 'replacement@example.com',
        ]), self::HEADERS)->assertCreated();
    }

    public function test_partial_update_validates_against_existing_time(): void
    {
        $booking = Booking::create($this->payload());

        $this->putJson("/api/v1/bookings/{$booking->id}", [
            'starts_at' => '2027-01-10T13:00:00Z',
        ], self::HEADERS)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ends_at');
    }

    public function test_list_can_be_filtered_by_date(): void
    {
        Booking::create($this->payload());
        Booking::create($this->payload([
            'customer_email' => 'later@example.com',
            'starts_at' => '2027-01-11T10:00:00Z',
            'ends_at' => '2027-01-11T11:00:00Z',
        ]));

        $this->getJson('/api/v1/bookings?date=2027-01-10', self::HEADERS)
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Example Client',
            'customer_email' => 'client@example.com',
            'starts_at' => '2027-01-10T10:00:00Z',
            'ends_at' => '2027-01-10T11:00:00Z',
            'status' => 'confirmed',
            'notes' => 'Client-safe test data.',
        ], $overrides);
    }
}
