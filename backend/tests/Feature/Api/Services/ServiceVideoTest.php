<?php

namespace Tests\Feature\Api\Services;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ServiceVideoTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/admin/services';

    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            unlink($file);
        }
        parent::tearDown();
    }

    public function test_upload_rejects_documents_scripts_and_renamed_files(): void
    {
        $disk = Storage::fake('s3');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());

        foreach ([
            UploadedFile::fake()->createWithContent('document.docx', 'Not a video'),
            UploadedFile::fake()->createWithContent('presentation.pptx', 'Not a video'),
            UploadedFile::fake()->createWithContent('script.php', '<?php echo "test";'),
            UploadedFile::fake()->createWithContent('renamed.mp4', '<?php echo "test";'),
            UploadedFile::fake()->create('oversized.mp4', 10241, 'video/mp4'),
            UploadedFile::fake()->image('photo.png'),
            UploadedFile::fake()->createWithContent('renamed.mp4', UploadedFile::fake()->image('photo.png')->get()),
        ] as $file) {
            $this->post(self::ENDPOINT, $this->payload(['video' => $file]))
                ->assertUnprocessable()->assertJsonValidationErrors('video');
        }

        $this->post(self::ENDPOINT, $this->payload([
            'image' => UploadedFile::fake()->createWithContent('renamed.png', 'Not an image'),
        ]))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseCount('services', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_real_video_is_processed_replaced_and_removed_with_catalog_invalidation(): void
    {
        $disk = Storage::fake('s3');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $category = Category::query()->forceCreate(['name' => 'Cortes', 'slug' => 'cortes', 'active' => true]);
        $clip = $this->clip(10);
        file_put_contents($clip->getRealPath(), 'KK_TRAILING_TEST_DATA', FILE_APPEND);
        $created = $this->post(self::ENDPOINT, $this->payload([
            'category_slug' => $category->slug,
            'video' => $clip,
            'image' => UploadedFile::fake()->image('photo.png'),
        ]))->assertCreated();
        $reference = $created->json('data.reference');
        $service = Service::query()->where('reference', $reference)->firstOrFail();
        $firstPath = $service->video_path;
        $imagePath = $service->image_path;
        $this->assertMatchesRegularExpression('#^services/videos/[a-f0-9-]+\.mp4$#', $firstPath);
        $disk->assertExists([$firstPath, $imagePath]);
        $this->assertLessThanOrEqual(3 * 1024 * 1024, $disk->size($firstPath));
        $this->assertStringNotContainsString('KK_TRAILING_TEST_DATA', $disk->get($firstPath));
        $probe = new Process(['ffprobe', '-v', 'error', '-show_entries', 'format=duration:stream=codec_name,width,height',
            '-of', 'json', $disk->path($firstPath)]);
        $probe->mustRun();
        $info = json_decode($probe->getOutput(), true);
        $this->assertLessThanOrEqual(10, (float) $info['format']['duration']);
        $this->assertSame('h264', $info['streams'][0]['codec_name']);
        $this->assertLessThanOrEqual(1280, $info['streams'][0]['width']);
        $this->assertLessThanOrEqual(720, $info['streams'][0]['height']);
        $url = self::ENDPOINT.'/'.$reference;
        $catalog = $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.video_url', $created->json('data.video_url'));
        $etag = $catalog->headers->get('ETag');

        $this->post($url, $this->payload(['_method' => 'PUT', 'expected_version' => $service->version, 'video' => $this->clip(11)]))
            ->assertUnprocessable()->assertJsonValidationErrors('video');
        $disk->assertExists([$firstPath, $imagePath]);
        $this->assertSame($firstPath, $service->fresh()->video_path);

        $updated = $this->post($url, $this->payload(['_method' => 'PUT', 'expected_version' => $service->version, 'video' => $this->clip(1)]))->assertOk();
        $secondPath = $service->fresh()->video_path;
        $this->assertNotSame($firstPath, $secondPath);
        $disk->assertMissing($firstPath);
        $disk->assertExists([$secondPath, $imagePath]);
        $this->getJson('/api/services', ['If-None-Match' => $etag])->assertOk()
            ->assertJsonPath('data.0.video_url', $updated->json('data.video_url'));

        $this->putJson($url, [
            'name' => 'Corte infantil', 'description' => 'Corte con calma.', 'price' => 35000,
            'duration_min' => 30, 'active' => true, 'remove_video' => true, 'expected_version' => $service->fresh()->version,
        ])->assertOk()->assertJsonPath('data.video_url', null);
        $disk->assertMissing($secondPath);
        $disk->assertExists($imagePath);
        $this->getJson('/api/services')->assertOk()->assertJsonPath('data.0.video_url', null);
    }

    public function test_invalid_video_does_not_publish_a_new_image_or_service(): void
    {
        $disk = Storage::fake('s3');
        $this->fromFrontend()->actingAs(User::factory()->admin()->create());
        $this->post(self::ENDPOINT, $this->payload([
            'image' => UploadedFile::fake()->image('photo.png'),
            'video' => $this->clip(11),
        ]))->assertUnprocessable()->assertJsonValidationErrors('video');
        $this->assertDatabaseCount('services', 0);
        $this->assertSame([], $disk->allFiles());
    }

    private function clip(int $seconds): UploadedFile
    {
        $finder = new ExecutableFinder;
        if (! $finder->find('ffmpeg') || ! $finder->find('ffprobe')) {
            $this->markTestSkipped('The real video processing tests require FFmpeg and FFprobe.');
        }

        $path = tempnam(sys_get_temp_dir(), 'kk-video-test-');
        $this->temporaryFiles[] = $path;
        (new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'testsrc2=size=320x240:rate=15',
            '-t', (string) $seconds, '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-f', 'mp4', '-y', $path]))->mustRun();

        return new UploadedFile($path, 'clip.mp4', 'video/mp4', null, true);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Corte infantil',
            'description' => 'Corte con calma.',
            'price' => '35000',
            'duration_min' => '30',
            'active' => '1',
        ], $overrides);
    }
}
