<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Country;
use App\Models\User;
use App\Rules\PhoneNumber;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateUser extends Command
{
    protected $signature = 'app:create-user';

    protected $description = 'Crea la cuenta de un administrador o de un trabajador';

    private const ROLES = [
        'admin' => 'Administrador',
        'worker' => 'Trabajador',
    ];

    public function handle(): int
    {
        $name = trim(text('Nombre', required: 'Escribe el nombre.', validate: fn (string $value) => match (true) {
            trim($value) === '' => 'Escribe el nombre.',
            mb_strlen(trim($value)) > 255 => 'El nombre es demasiado largo.',
            default => null,
        }));

        $email = mb_strtolower(trim(text('Correo', required: 'Escribe el correo.', validate: fn (string $value) => $this->emailError($value))));

        $role = select('Rol', self::ROLES);

        $countries = Country::query()->active()->orderBy('id')->get();
        $countryId = (int) select(
            'País del WhatsApp',
            $countries->mapWithKeys(fn (Country $country) => [$country->id => "{$country->name} ({$country->dial_code})"])->all(),
            default: $countries->firstWhere('iso_code', 'CO')?->id,
            validate: fn (int|string $value) => $countries->contains('id', (int) $value) ? null : 'Elige un país de la lista.',
        );

        $phone = $this->cleanPhone(text('Número de WhatsApp', required: 'Escribe el número de WhatsApp.', validate: fn (string $value) => Validator::make(
            ['phone' => $this->cleanPhone($value)],
            ['phone' => [new PhoneNumber($countryId)]],
        )->errors()->first('phone') ?: null));

        $password = password('Contraseña', required: 'Escribe la contraseña.', validate: fn (string $value) => mb_strlen($value) < 8
            ? 'La contraseña debe tener al menos 8 caracteres.'
            : null);

        password('Repite la contraseña', required: 'Repite la contraseña.', validate: fn (string $value) => $value === $password
            ? null
            : 'Las contraseñas no coinciden.');

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'phone_country_id' => $countryId,
            'phone' => $phone,
        ]);
        $user->forceFill(['role' => Role::from($role), 'email_verified_at' => now()])->save();

        $roleName = mb_strtolower(self::ROLES[$role]);
        $this->components->info("Cuenta creada: {$name} ({$email}) con el rol {$roleName}.");

        return self::SUCCESS;
    }

    private function emailError(string $value): ?string
    {
        $email = mb_strtolower(trim($value));

        if (Validator::make(['email' => $email], ['email' => ['email', 'max:255']])->fails()) {
            return 'Escribe un correo válido.';
        }

        return User::query()->where('email', $email)->exists() ? 'Ya existe una cuenta con ese correo.' : null;
    }

    private function cleanPhone(string $value): string
    {
        return preg_replace('/[\s().-]/', '', $value);
    }
}
