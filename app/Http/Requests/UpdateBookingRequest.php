<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['sometimes', 'string', 'max:160'],
            'customer_email' => ['sometimes', 'email:rfc', 'max:255'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'status' => ['sometimes', Rule::in(['pending', 'confirmed', 'cancelled'])],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Booking $booking */
            $booking = $this->route('booking');
            $startsAt = $this->date('starts_at') ?? $booking->starts_at;
            $endsAt = $this->date('ends_at') ?? $booking->ends_at;

            if ($endsAt->lessThanOrEqualTo($startsAt)) {
                $validator->errors()->add('ends_at', 'The end time must be after the start time.');
            }
        }];
    }
}
