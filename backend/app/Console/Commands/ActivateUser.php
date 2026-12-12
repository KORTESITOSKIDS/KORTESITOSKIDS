<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ActivateUser extends Command
{
    protected $signature = 'app:activate-user {email : Correo de la cuenta}';

    protected $description = 'Vuelve a activar una cuenta desactivada';

    public function handle(): int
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

        $user->forceFill(['active' => true])->save();
        $this->components->info('Cuenta activada: ya puede iniciar sesión.');

        return self::SUCCESS;
    }
}
