<?php

namespace App\Actions\Workers;

use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateTeamMember
{
    /**
     * Admins have no type, so the type only changes for people who attend clients.
     *
     * @param  array{name: string, worker_type_id?: string}  $data
     */
    public function handle(User $member, array $data, User $admin): User
    {
        return DB::transaction(function () use ($member, $data, $admin) {
            $member->forceFill(['name' => $data['name'], 'updated_by' => $admin->id])->save();

            $worker = $member->worker;
            $typeId = $data['worker_type_id'] ?? null;

            if ($worker && $typeId && $typeId !== $worker->worker_type_id) {
                // A turned-off type stays with whoever has it, but nobody new gets it.
                if (! WorkerType::query()->whereKey($typeId)->where('active', true)->exists()) {
                    throw ValidationException::withMessages(['worker_type_id' => 'Ese tipo de trabajador no está disponible.']);
                }

                $worker->forceFill(['worker_type_id' => $typeId, 'updated_by' => $admin->id])->save();
            }

            return $member;
        });
    }
}
