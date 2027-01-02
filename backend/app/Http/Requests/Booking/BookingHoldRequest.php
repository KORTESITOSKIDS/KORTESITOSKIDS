<?php

namespace App\Http\Requests\Booking;

use Carbon\CarbonImmutable;

class BookingHoldRequest extends BookingScheduleRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'starts_at' => ['required', 'string', 'date_format:Y-m-d\TH:i:s.u\Z'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'starts_at.*' => 'Ese horario ya no se puede reservar.',
        ];
    }

    // The time as the booking sent it in the list of times, in UTC.
    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('starts_at'))->utc();
    }
}
