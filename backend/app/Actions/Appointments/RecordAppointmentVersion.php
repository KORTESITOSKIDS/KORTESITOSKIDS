<?php

namespace App\Actions\Appointments;

use App\Enums\AppointmentAction;
use App\Models\Appointment;
use App\Models\AppointmentVersion;
use App\Models\User;

class RecordAppointmentVersion
{
    // Saves how the appointment is now; call it inside the transaction that changed it.
    public function handle(Appointment $appointment, AppointmentAction $action, ?User $by = null): AppointmentVersion
    {
        return AppointmentVersion::query()->create([
            'appointment_id' => $appointment->id,
            'version' => $appointment->version,
            'action' => $action,
            'status' => $appointment->status,
            'worker_id' => $appointment->worker_id,
            'starts_at' => $appointment->starts_at,
            'ends_at' => $appointment->ends_at,
            'reminder_at' => $appointment->reminder_at,
            'changed_by' => $by?->id,
        ]);
    }
}
