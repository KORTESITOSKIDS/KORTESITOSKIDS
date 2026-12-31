<?php

namespace App\Console\Commands;

use App\Actions\Workers\ReactivateStaff;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Console\Command;

class ActivateUser extends Command
{
    protected $signature = 'app:activate-user {email : Correo de la cuenta}';

    protected $description = 'Vuelve a activar una cuenta desactivada';

    public function handle(ReactivateStaff $reactivateStaff): int
    {
        $user = User::query()->where('email', mb_strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->components->error('No existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        if ($user->active) {
            $this->components->info('La cuenta ya estaba activa.');

            return self::SUCCESS;
        }

        if ($user->role === Role::Client) {
            $user->forceFill(['active' => true])->save();
        } else {
            // The team follows the panel's rules: an account whose invitation is pending stays off.
            try {
                $reactivateStaff->handle($user, null);
            } catch (ApiException $exception) {
                $this->components->error($exception->getMessage());

                return self::FAILURE;
            }
        }

        $this->components->info('Cuenta activada: ya puede iniciar sesión.');

        return self::SUCCESS;
    }
}
