<?php

namespace Tests\Feature\Api\Workers;

use App\Actions\Images\DeleteStoredImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use Tests\TestCase;

class TeamMemberPhotoTest extends TestCase
{
    use InvitesStaff;
    use RefreshDatabase;

    private const PHOTO = '/api/admin/workers/photo/';

    public function test_admin_uploads_changes_and_removes_a_photo(): void
    {
        $disk = Storage::fake('s3');
        $laura = $this->hiredWorker();

        $this->upload($laura, UploadedFile::fake()->image('laura.jpg', 1200, 900))
            ->assertOk()
            ->assertJsonPath('message', 'Guardamos la foto de Laura Gómez.');
        $first = $laura->refresh()->storedAvatarPath();

        $this->assertStringStartsWith('team/', $first);
        [$width, $height, $format] = getimagesizefromstring($disk->get($first));
        $this->assertSame([600, 450, IMAGETYPE_WEBP], [$width, $height, $format]);
        $this->assertDatabaseHas('users', ['id' => $laura->id, 'updated_by' => $this->admin->id]);

        $response = $this->upload($laura, UploadedFile::fake()->image('small.png', 300, 400))->assertOk();
        $second = $laura->refresh()->storedAvatarPath();

        $response->assertJsonPath('data.avatar', $disk->url($second));
        $disk->assertMissing($first);
        [$width, $height] = getimagesizefromstring($disk->get($second));
        $this->assertSame([300, 400], [$width, $height]);

        $this->fromFrontend()->actingAs($this->admin)->deleteJson(self::PHOTO.$laura->id)
            ->assertOk()
            ->assertJsonPath('message', 'Quitamos la foto de Laura Gómez.')
            ->assertJsonPath('data.avatar', null);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_a_google_photo_is_removed_without_deleting_any_file(): void
    {
        Storage::fake('s3');
        $google = 'https://lh3.googleusercontent.com/a/laura';
        $laura = $this->hiredWorker(['avatar' => $google]);
        $this->mock(DeleteStoredImage::class, fn (MockInterface $mock) => $mock->shouldReceive('handle')->once()->with(null));

        $this->fromFrontend()->actingAs($this->admin)->getJson('/api/admin/workers/'.$laura->id)
            ->assertJsonPath('data.avatar', $google);
        $this->deleteJson(self::PHOTO.$laura->id)->assertOk()->assertJsonPath('data.avatar', null);
    }

    public function test_admin_gets_the_stored_photo_to_adjust_it(): void
    {
        $disk = Storage::fake('s3');
        $laura = $this->hiredWorker();
        $this->upload($laura, UploadedFile::fake()->image('laura.jpg', 1200, 900))->assertOk();
        $stored = $disk->get($laura->refresh()->storedAvatarPath());

        $this->getJson(self::PHOTO.$laura->id)
            ->assertOk()
            ->assertJsonPath('data.image', 'data:image/webp;base64,'.base64_encode($stored));
    }

    public function test_there_is_nothing_to_adjust_without_a_stored_photo(): void
    {
        Storage::fake('s3');
        $laura = $this->hiredWorker();
        $missing = 'No hay una foto guardada para ajustar. Sube una nueva.';

        $this->fromFrontend()->actingAs($this->admin)->getJson(self::PHOTO.$laura->id)
            ->assertNotFound()
            ->assertJsonPath('message', $missing);

        $laura->forceFill(['avatar' => 'https://lh3.googleusercontent.com/a/laura'])->save();
        $this->getJson(self::PHOTO.$laura->id)->assertNotFound()->assertJsonPath('message', $missing);

        $laura->forceFill(['avatar' => 'team/lost.webp'])->save();
        $this->getJson(self::PHOTO.$laura->id)
            ->assertNotFound()
            ->assertJsonPath('message', 'No encontramos la foto guardada. Sube una nueva.');
    }

    public function test_a_pending_person_gets_a_photo_only_after_accepting(): void
    {
        $disk = Storage::fake('s3');
        $this->invite();
        $laura = User::query()->where('email', 'laura@correo.com')->firstOrFail();

        $this->upload($laura, UploadedFile::fake()->image('laura.jpg'))
            ->assertConflict()
            ->assertJsonPath('message', 'Esta persona todavía no acepta su invitación. Su foto se sube cuando entre al equipo.');
        $this->assertSame([], $disk->allFiles());
    }

    public function test_the_photo_is_a_jpg_png_or_webp_of_up_to_10_mb(): void
    {
        $disk = Storage::fake('s3');
        $laura = $this->hiredWorker();

        $this->upload($laura, UploadedFile::fake()->create('cv.pdf', 32, 'application/pdf'))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Sube una foto JPG, PNG o WebP.');
        $this->upload($laura, UploadedFile::fake()->image('big.jpg')->size(10241))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'La foto pesa más de 10 MB. Elige una más liviana.');
        $this->postJson(self::PHOTO.$laura->id)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Elige una foto.');
        $this->assertSame([], $disk->allFiles());
    }

    public function test_only_admins_change_photos_and_only_of_the_team(): void
    {
        $disk = Storage::fake('s3');
        $laura = $this->hiredWorker();
        $client = User::factory()->create();

        foreach ([$laura, $client] as $user) {
            $this->fromFrontend()->actingAs($user)->withHeader('Accept', 'application/json')
                ->post(self::PHOTO.$laura->id, ['image' => UploadedFile::fake()->image('laura.jpg')])
                ->assertForbidden();
            $this->actingAs($user)->deleteJson(self::PHOTO.$laura->id)->assertForbidden();
            $this->actingAs($user)->getJson(self::PHOTO.$laura->id)->assertForbidden();
        }

        $this->upload($client, UploadedFile::fake()->image('client.jpg'))->assertNotFound();
        $this->actingAs($this->admin)->getJson(self::PHOTO.$client->id)->assertNotFound();
        $this->assertSame([], $disk->allFiles());
    }

    private function upload(User $member, UploadedFile $image): TestResponse
    {
        return $this->fromFrontend()->actingAs($this->admin)->withHeader('Accept', 'application/json')
            ->post(self::PHOTO.$member->id, ['image' => $image]);
    }
}
