<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    public function __construct(private readonly BookingAvailabilityService $availability) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['date' => ['sometimes', 'date_format:Y-m-d']]);

        $bookings = Booking::query()
            ->when($request->date, fn ($query, $date) => $query->whereDate('starts_at', $date))
            ->orderBy('starts_at')
            ->paginate(20);

        return BookingResource::collection($bookings);
    }

    public function store(StoreBookingRequest $request): JsonResponse|Response
    {
        if ($this->availability->overlaps($request->date('starts_at'), $request->date('ends_at'))) {
            return response(['message' => 'The requested time overlaps an existing booking.'], 409);
        }

        return (new BookingResource(Booking::create($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Booking $booking): BookingResource
    {
        return new BookingResource($booking);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): BookingResource|Response
    {
        $startsAt = $request->date('starts_at') ?? $booking->starts_at;
        $endsAt = $request->date('ends_at') ?? $booking->ends_at;
        $status = $request->input('status', $booking->status);

        if ($status !== 'cancelled' && $this->availability->overlaps($startsAt, $endsAt, $booking->id)) {
            return response(['message' => 'The requested time overlaps an existing booking.'], 409);
        }

        $booking->update($request->validated());

        return new BookingResource($booking->fresh());
    }
}
