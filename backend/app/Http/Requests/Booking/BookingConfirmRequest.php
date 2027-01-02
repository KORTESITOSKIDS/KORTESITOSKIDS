<?php

namespace App\Http\Requests\Booking;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// The client's data to confirm; the service, the worker and the time come from the session's hold.
class BookingConfirmRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone_country_id' => ['required', 'integer', Rule::exists('countries', 'id')->where('active', true)],
            'phone' => ['required', 'string', new PhoneNumber($this->input('phone_country_id'))],
            'terms' => ['accepted'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/[\s().-]/', '', (string) $this->input('phone')),
        ]);
    }

    /** @return array{client_name: string, client_phone: string, client_phone_country_id: int, client_email: string} */
    public function client(): array
    {
        return [
            'client_name' => $this->validated('name'),
            'client_phone' => $this->validated('phone'),
            'client_phone_country_id' => (int) $this->validated('phone_country_id'),
            'client_email' => $this->validated('email'),
        ];
    }
}
