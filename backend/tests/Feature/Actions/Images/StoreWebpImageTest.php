<?php

namespace Tests\Feature\Actions\Images;

use App\Actions\Images\StoreWebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreWebpImageTest extends TestCase
{
    public function test_it_resizes_and_stores_the_image_as_webp(): void
    {
        $disk = Storage::fake('s3');
        $image = UploadedFile::fake()->image('category.png', 1600, 400);

        $path = app(StoreWebpImage::class)->handle($image, 'categories', 800);

        $this->assertMatchesRegularExpression('/^categories\/[a-f0-9-]+\.webp$/', $path);
        $disk->assertExists($path);
        [$width, $height, $format] = getimagesizefromstring($disk->get($path));
        $this->assertSame([800, 200, IMAGETYPE_WEBP], [$width, $height, $format]);
    }

    public function test_it_rejects_an_unreadable_image_before_uploading(): void
    {
        $disk = Storage::fake('s3');
        $image = UploadedFile::fake()->createWithContent('category.jpg', 'Invalid image data');

        try {
            app(StoreWebpImage::class)->handle($image, 'categories', 800);
            $this->fail('Expected image validation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('image', $exception->errors());
            $this->assertSame([], $disk->allFiles());
        }
    }
}
