<?php

namespace App\Actions\Images;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StoreWebpImage
{
    public function handle(UploadedFile $file, string $directory, int $maxSide): string
    {
        $contents = $file->get();
        $info = $contents === false || $contents === '' ? false : @getimagesizefromstring($contents);
        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        $image = $info && in_array($info[2], $allowedTypes, true) ? @imagecreatefromstring($contents) : false;

        if ($image === false) {
            throw ValidationException::withMessages(['image' => 'Sube una imagen JPG, PNG o WebP válida.']);
        }

        if (! imagepalettetotruecolor($image)) {
            throw new RuntimeException('Could not convert the image to true color.');
        }

        [$width, $height] = $info;
        $scale = $maxSide / max($width, $height);

        if ($scale < 1) {
            $image = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

            if ($image === false) {
                throw new RuntimeException('Could not resize the image.');
            }
        }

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
}
