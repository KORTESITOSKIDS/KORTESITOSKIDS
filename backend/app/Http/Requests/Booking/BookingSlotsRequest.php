<?php

namespace App\Http\Requests\Booking;

use App\Support\BusinessTime;
use Illuminate\Validation\Validator;

class BookingSlotsRequest extends BookingScheduleRequest
{
    private const DAY_CLOSED = 'Ese día no se puede reservar.';

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'date.*' => self::DAY_CLOSED,
        ];
    }

    // The day must be between today and the last Sunday of the booking weeks.
    public function after(): array
    {
        return [...parent::after(), function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $date = $this->input('date');
            if ($date < BusinessTime::today()->toDateString() || $date > BusinessTime::endOfWeek(config('booking.weeks'))->toDateString()) {
                $validator->errors()->add('date', self::DAY_CLOSED);
            }
        }];
    }
}
