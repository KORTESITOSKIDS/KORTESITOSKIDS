<?php

namespace App\Actions\Workers;

use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateTeamMember
{
    /**
     * Admins have no type or description: only people who attend clients have them.
     *
     * @param  array{name: string, worker_type_id?: string, bio?: string|null}  $data
     */
    public function handle(User $member, array $data, User $admin): User
    {
        return DB::transaction(function () use ($member, $data, $admin) {
            $member->forceFill(['name' => $data['name'], 'updated_by' => $admin->id])->save();

            $worker = $member->worker;

            if (! $worker) {
                return $member;
            }

            $typeId = $data['worker_type_id'] ?? null;

            if ($typeId && $typeId !== $worker->worker_type_id) {
                // A turned-off type stays with whoever has it, but nobody new gets it.
                if (! WorkerType::query()->whereKey($typeId)->where('active', true)->exists()) {
                    throw ValidationException::withMessages(['worker_type_id' => 'Ese tipo de trabajador no está disponible.']);
                }

                $worker->worker_type_id = $typeId;
            }

            if (array_key_exists('bio', $data)) {
                $worker->bio = $data['bio'];
            }

            if ($worker->isDirty()) {
                $worker->forceFill(['updated_by' => $admin->id])->save();
            }

            return $member;
        });
    }
}
