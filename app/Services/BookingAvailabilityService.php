<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\CarbonInterface;

class BookingAvailabilityService
{
    public function overlaps(CarbonInterface $startsAt, CarbonInterface $endsAt, ?int $exceptId = null): bool
    {
        return Booking::query()
            ->where('status', '!=', 'cancelled')
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();
    }
}
