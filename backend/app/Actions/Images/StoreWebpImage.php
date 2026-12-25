<?php

namespace App\Actions\Images;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StoreWebpImage
{
    public function handle(UploadedFile $file, string $directory, int $maxSide): string
    {
        if (! $file->isValid() || $file->getSize() > 10 * 1024 * 1024 ||
            ! in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages(['image' => 'Sube una imagen JPG, PNG o WebP de hasta 10 MB.']);
        }

        $contents = $file->get();
        $info = $contents === false || $contents === '' ? false : @getimagesizefromstring($contents);
        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (! $info || ! in_array($info[2], $allowedTypes, true)) {
            throw ValidationException::withMessages(['image' => 'Sube una imagen JPG, PNG o WebP válida.']);
        }

        [$width, $height] = $info;
        if ($width < 1 || $height < 1 || $width * $height > 16_000_000) {
            throw ValidationException::withMessages(['image' => 'La imagen debe tener como máximo 16 megapíxeles.']);
        }

        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            throw ValidationException::withMessages(['image' => 'Sube una imagen JPG, PNG o WebP válida.']);
        }

        if (! imagepalettetotruecolor($image)) {
            throw new RuntimeException('Could not convert the image to true color.');
        }

        $scale = $maxSide / max($width, $height);

        if ($scale < 1) {
            $image = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

            if ($image === false) {
                throw new RuntimeException('Could not resize the image.');
            }
        }

        // Turning after resizing keeps a single full-size copy in memory.
        $image = $this->orient($image, $file, $info[2]);
        imagesavealpha($image, true);
        $path = $directory.'/'.Str::uuid().'.webp';
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw new RuntimeException('Could not open the image stream.');
        }

        try {
            if (! imagewebp($image, $stream, 80) || ! ftell($stream)) {
                throw new RuntimeException('Could not encode the image as WebP.');
            }

            rewind($stream);

            if (! Storage::disk('s3')->put($path, $stream, ['mimetype' => 'image/webp'])) {
                throw new RuntimeException('Could not store the image.');
            }

            return $path;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    // Phone cameras save the pixels sideways and store the turn in EXIF.
    private function orient(GdImage $image, UploadedFile $file, int $type): GdImage
    {
        $path = $file->getRealPath();
        $exif = $type === IMAGETYPE_JPEG && $path !== false && function_exists('exif_read_data')
            ? @exif_read_data($path)
            : false;
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$orientation] ?? 0;

        if ($angle !== 0) {
            $image = imagerotate($image, $angle, 0);

            if ($image === false) {
                throw new RuntimeException('Could not rotate the image.');
            }
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }
}
