<?php

namespace App\Http\Requests\Booking;

use App\Models\Worker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Validator;

class BookingScheduleRequest extends BookingWorkersRequest
{
    private const WORKER_GONE = 'Este peluquero ya no hace este servicio. Elige otro.';

    private ?Worker $worker = null;

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'worker' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'worker.*' => self::WORKER_GONE,
        ];
    }

    // The worker must be active and still do the service.
    public function after(): array
    {
        return [...parent::after(), function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->worker = Worker::query()->assignable()
                ->select('workers.*')
                ->whereKey($this->input('worker'))
                ->whereHas('services', fn (Builder $services) => $services->whereKey($this->service()->id))
                ->first();
            if ($this->worker === null) {
                $validator->errors()->add('worker', self::WORKER_GONE);
            }
        }];
    }

    public function worker(): Worker
    {
        return $this->worker;
    }
}
