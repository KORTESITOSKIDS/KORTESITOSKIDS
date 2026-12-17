<?php

namespace App\Actions\Images;

use App\Jobs\Images\DeleteImage;
use Throwable;

class DeleteStoredImage
{
    public function handle(?string $path): void
    {
        if ($path === null) {
            return;
        }

        try {
            retry(2, fn () => (new DeleteImage($path))->handle(), 100);
        } catch (Throwable $error) {
            report($error);

            try {
                DeleteImage::dispatch($path)->onConnection('database');
            } catch (Throwable $dispatchError) {
                report($dispatchError);
            }
        }
    }
}
