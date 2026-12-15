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

    public function test_it_turns_phone_photos_upright_before_resizing(): void
    {
        $disk = Storage::fake('s3');
        $photo = UploadedFile::fake()->createWithContent('photo.jpg', $this->jpegWithOrientation(6));

        $path = app(StoreWebpImage::class)->handle($photo, 'categories', 100);
        $image = imagecreatefromstring($disk->get($path));

        $this->assertSame([50, 100], [imagesx($image), imagesy($image)]);
        $this->assertGreaterThan(200, (imagecolorat($image, 45, 5) >> 16) & 0xFF);
        $this->assertLessThan(60, (imagecolorat($image, 5, 5) >> 16) & 0xFF);
    }

    private function jpegWithOrientation(int $orientation): string
    {
        $image = imagecreatetruecolor(200, 100);
        imagefilledrectangle($image, 0, 0, 39, 39, imagecolorallocate($image, 255, 0, 0));
        ob_start();
        imagejpeg($image, null, 100);
        $jpeg = ob_get_clean();
        // APP1 segment with a single big-endian EXIF Orientation tag.
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01".pack('n', $orientation)."\0\0\0\0\0\0";

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    }
}
