<?php

namespace App\Http\Requests\Booking;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BookingWorkersRequest extends FormRequest
{
    private const SERVICE_GONE = 'Este servicio ya no está disponible. Elige otro.';

    private ?Service $service = null;

    public function rules(): array
    {
        return [
            'service' => ['required', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'service.*' => self::SERVICE_GONE,
        ];
    }

    // The service must exist and still be offered.
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->service = Service::query()->where('slug', $this->input('service'))->where('active', true)->first();
            if ($this->service === null) {
                $validator->errors()->add('service', self::SERVICE_GONE);
            }
        }];
    }

    public function service(): Service
    {
        return $this->service;
    }
}
