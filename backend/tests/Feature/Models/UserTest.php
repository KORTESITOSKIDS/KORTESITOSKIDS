<?php

namespace Tests\Feature\Models;

use App\Enums\Gender;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_user_gets_a_uuid_as_id(): void
    {
        $user = User::factory()->create();

        $this->assertTrue(Str::isUuid($user->id));
        $this->assertSame($user->id, User::query()->sole()->id);
    }

    public function test_a_new_user_is_an_active_client_by_default(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'secret123']);

        $this->assertSame(Role::Client, $user->fresh()->role);
        $this->assertTrue($user->fresh()->active);
    }

    public function test_the_role_cannot_be_set_from_user_input(): void
    {
        $user = User::create([
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'active' => false,
        ]);

        $this->assertSame(Role::Client, $user->fresh()->role);
        $this->assertTrue($user->fresh()->active);
    }

    public function test_password_gender_and_avatar_are_optional(): void
    {
        $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com']);

        $this->assertNull($user->fresh()->password);
        $this->assertNull($user->fresh()->gender);
        $this->assertNull($user->fresh()->avatar);

        $user->update(['gender' => Gender::Female]);
        $this->assertSame(Gender::Female, $user->fresh()->gender);
    }
}
