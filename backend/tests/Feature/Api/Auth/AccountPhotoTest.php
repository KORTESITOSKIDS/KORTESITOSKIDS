<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountPhotoTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO = '/api/auth/account/photo';

    public function test_an_admin_uploads_and_removes_their_own_photo(): void
    {
        $disk = Storage::fake('s3');
        $ana = User::factory()->admin()->create(['name' => 'Ana Ruiz']);

        $response = $this->fromFrontend()->actingAs($ana)->withHeader('Accept', 'application/json')
            ->post(self::PHOTO, ['image' => UploadedFile::fake()->image('ana.jpg', 2000, 1000)])
            ->assertOk()
            ->assertJsonPath('message', 'Guardamos tu foto.');
        $path = $ana->refresh()->storedAvatarPath();

        $response->assertJsonPath('data.avatar', $disk->url($path));
        [$width, $height, $format] = getimagesizefromstring($disk->get($path));
        $this->assertSame([600, 300, IMAGETYPE_WEBP], [$width, $height, $format]);
        $this->getJson('/api/auth/session')->assertJsonPath('data.avatar', $disk->url($path));
        $this->getJson(self::PHOTO)
            ->assertOk()
            ->assertJsonPath('data.image', 'data:image/webp;base64,'.base64_encode($disk->get($path)));

        $this->deleteJson(self::PHOTO)
            ->assertOk()
            ->assertJsonPath('message', 'Quitamos tu foto.')
            ->assertJsonPath('data.avatar', null);
        $disk->assertMissing($path);
        $this->getJson(self::PHOTO)
            ->assertNotFound()
            ->assertJsonPath('message', 'No hay una foto guardada para ajustar. Sube una nueva.');
    }

    public function test_workers_and_clients_cannot_choose_their_own_photo(): void
    {
        $disk = Storage::fake('s3');

        foreach ([User::factory()->worker()->create(), User::factory()->create()] as $user) {
            $this->fromFrontend()->actingAs($user)->withHeader('Accept', 'application/json')
                ->post(self::PHOTO, ['image' => UploadedFile::fake()->image('me.jpg')])
                ->assertForbidden();
            $this->actingAs($user)->deleteJson(self::PHOTO)->assertForbidden();
            $this->actingAs($user)->getJson(self::PHOTO)->assertForbidden();
        }

        $this->assertSame([], $disk->allFiles());
    }

    public function test_a_guest_cannot_upload_a_photo(): void
    {
        $this->getJson(self::PHOTO)->assertUnauthorized();
        $this->fromFrontend()->withHeader('Accept', 'application/json')
            ->post(self::PHOTO, ['image' => UploadedFile::fake()->image('me.jpg')])
            ->assertUnauthorized();
    }
}
