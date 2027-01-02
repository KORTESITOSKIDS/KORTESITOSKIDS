<?php

namespace Tests\Feature\Models;

use App\Enums\AppointmentAction;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AppointmentVersion;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkerType;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_hold_starts_in_version_one_without_reminder(): void
    {
        $appointment = $this->appointment();

        $fresh = $appointment->fresh();
        $this->assertSame(AppointmentStatus::Held, $fresh->status);
        $this->assertSame(1, $fresh->version);
        $this->assertNull($fresh->reminder_at);
        $this->assertInstanceOf(CarbonImmutable::class, $fresh->starts_at);
        $this->assertSame('2027-01-08 15:00:00', $fresh->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('Laura', $fresh->worker->user->name);
        $this->assertSame('Corte clásico', $fresh->service->name);
    }

    public function test_only_the_client_data_can_be_filled_from_input(): void
    {
        $appointment = new Appointment([
            'client_name' => 'Camila',
            'client_phone' => '3001234567',
            'client_email' => 'camila@correo.com',
            'reminder_at' => '2027-01-08 13:00:00',
            'status' => 'confirmed',
            'price' => 1000,
            'version' => 9,
            'worker_id' => 'otro',
            'cancelled_by' => 'otra',
            'reminder_sent_at' => '2027-01-08 13:00:00',
        ]);

        $this->assertSame('Camila', $appointment->client_name);
        $this->assertNull($appointment->status);
        $this->assertNull($appointment->price);
        $this->assertSame(1, $appointment->version);
        $this->assertNull($appointment->worker_id);
        $this->assertNull($appointment->cancelled_by);
        $this->assertNull($appointment->reminder_at);
        $this->assertNull($appointment->reminder_sent_at);
    }

    public function test_only_the_allowed_durations_can_be_saved(): void
    {
        $this->expectException(QueryException::class);

        $this->appointment(['duration_min' => 45]);
    }

    public function test_the_history_lists_the_newest_version_first(): void
    {
        $appointment = $this->appointment(['status' => AppointmentStatus::Confirmed]);
        $this->version($appointment, 1, AppointmentAction::Confirmed);
        $this->version($appointment, 2, AppointmentAction::Moved);

        $this->assertSame([2, 1], $appointment->versions()->pluck('version')->all());
        $this->assertSame(AppointmentAction::Moved, $appointment->versions()->first()->action);
    }

    public function test_a_version_number_cannot_repeat(): void
    {
        $appointment = $this->appointment(['status' => AppointmentStatus::Confirmed]);
        $this->version($appointment, 1, AppointmentAction::Confirmed);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->version($appointment, 1, AppointmentAction::Moved);
    }

    public function test_a_saved_version_cannot_be_changed(): void
    {
        $version = $this->version($this->appointment(['status' => AppointmentStatus::Confirmed]), 1, AppointmentAction::Confirmed);

        $this->expectException(LogicException::class);

        $version->update(['action' => AppointmentAction::Moved]);
    }

    public function test_a_saved_version_cannot_be_deleted(): void
    {
        $version = $this->version($this->appointment(['status' => AppointmentStatus::Confirmed]), 1, AppointmentAction::Confirmed);

        $this->expectException(LogicException::class);

        $version->delete();
    }

    private function appointment(array $overrides = []): Appointment
    {
        $user = User::factory()->create(['name' => 'Laura']);
        $worker = $user->worker()->forceCreate(['worker_type_id' => WorkerType::query()->where('code', 'hairdresser')->value('id')]);
        $service = Service::query()->forceCreate([
            'name' => 'Corte clásico', 'slug' => 'corte-clasico', 'reference' => 'SRV-10000001', 'price' => 35000, 'duration_min' => 30,
        ]);

        return Appointment::query()->forceCreate([
            'status' => AppointmentStatus::Held,
            'worker_id' => $worker->id,
            'service_id' => $service->id,
            'starts_at' => '2027-01-08 15:00:00',
            'ends_at' => '2027-01-08 15:30:00',
            'duration_min' => 30,
            'hold_expires_at' => '2027-01-07 14:10:00',
            ...$overrides,
        ]);
    }

    private function version(Appointment $appointment, int $number, AppointmentAction $action): AppointmentVersion
    {
        return AppointmentVersion::create([
            'appointment_id' => $appointment->id,
            'version' => $number,
            'action' => $action,
            'status' => AppointmentStatus::Confirmed,
            'worker_id' => $appointment->worker_id,
            'starts_at' => $appointment->starts_at,
            'ends_at' => $appointment->ends_at,
        ]);
    }
}
