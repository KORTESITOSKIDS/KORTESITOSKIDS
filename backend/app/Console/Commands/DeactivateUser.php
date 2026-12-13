<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;

class DeactivateUser extends Command
{
    protected $signature = 'app:deactivate-user {email : Correo de la cuenta}';

    protected $description = 'Desactiva una cuenta sin borrarla';

    public function handle(): int
    {
        $user = User::query()->where('email', mb_strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->components->error('No existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        if (! $user->active) {
            $this->components->info('La cuenta ya estaba desactivada.');

            return self::SUCCESS;
        }

        if (! confirm("¿Desactivar la cuenta de {$user->name} ({$user->email})?", default: false)) {
            $this->components->info('No se cambió nada.');

            return self::SUCCESS;
        }

        $user->forceFill(['active' => false])->save();
        $this->components->info('Cuenta desactivada: ya no puede iniciar sesión.');

        return self::SUCCESS;
    }
}
