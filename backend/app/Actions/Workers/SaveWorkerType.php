<?php

namespace App\Actions\Workers;

use App\Models\User;
use App\Models\WorkerType;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveWorkerType
{
    /**
     * The code is made once from the first name and never changes, so renaming keeps it.
     *
     * @param  array{name: string, active?: bool}  $data
     */
    public function handle(?WorkerType $type, array $data, User $admin): WorkerType
    {
        $name = $data['name'];
        $taken = WorkerType::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($type, fn ($query) => $query->whereKeyNot($type->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['name' => 'Ya existe un tipo con ese nombre.']);
        }

        $type ??= new WorkerType;

        try {
            $type->forceFill([
                'code' => $type->code ?? $this->uniqueCode($name),
                'name' => $name,
                'active' => $data['active'] ?? $type->active ?? true,
                'updated_by' => $admin->id,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Ya existe un tipo con ese nombre.']);
        }

        return $type;
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::limit(Str::slug($name, '_'), 40, '') ?: 'type';
        $code = $base;

        for ($number = 2; WorkerType::query()->where('code', $code)->exists(); $number++) {
            $code = "{$base}_{$number}";
        }

        return $code;
    }
}
