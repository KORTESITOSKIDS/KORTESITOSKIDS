<?php

namespace App\Console\Commands;

use App\Actions\Workers\DeactivateStaff;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;

class DeactivateUser extends Command
{
    protected $signature = 'app:deactivate-user {email : Correo de la cuenta}';

    protected $description = 'Desactiva una cuenta sin borrarla';

    public function handle(DeactivateStaff $deactivateStaff): int
    {
        $user = User::query()->where('email', mb_strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->components->error('No existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        $team = $user->role !== Role::Client;

        // A pending account is already off, but it turns on when the person accepts.
        if ($team && $user->pendingInvitation()) {
            $this->components->error('Esta persona todavía no acepta su invitación. Cancélala desde «Equipo».');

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

        if ($team) {
            // The panel's rules: an active admin always remains, and the invitations they sent are canceled.
            try {
                $deactivateStaff->handle($user, null);
            } catch (ApiException $exception) {
                $this->components->error($exception->getMessage());

                return self::FAILURE;
            }
        } else {
            $user->forceFill(['active' => false])->save();
        }

        $this->components->info('Cuenta desactivada: ya no puede iniciar sesión.');

        return self::SUCCESS;
    }
}
