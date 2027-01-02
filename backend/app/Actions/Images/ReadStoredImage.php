<?php

namespace App\Actions\Images;

use App\Exceptions\ApiException;
use Illuminate\Support\Facades\Storage;

class ReadStoredImage
{
    // R2 doesn't let the browser read its files to crop them, so the image travels inside the response.
    public function handle(?string $path): string
    {
        if ($path === null) {
            throw new ApiException(404, 'No hay una foto guardada para ajustar. Sube una nueva.');
        }

        $contents = Storage::disk('s3')->get($path);
        $info = $contents ? @getimagesizefromstring($contents) : false;

        if (! $info) {
            throw new ApiException(404, 'No encontramos la foto guardada. Sube una nueva.');
        }

        return 'data:'.$info['mime'].';base64,'.base64_encode($contents);
    }
}
