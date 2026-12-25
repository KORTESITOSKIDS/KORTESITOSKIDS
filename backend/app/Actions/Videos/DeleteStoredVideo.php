<?php

namespace App\Actions\Videos;

use App\Jobs\Videos\DeleteVideo;
use Throwable;

class DeleteStoredVideo
{
    public function handle(?string $path): void
    {
        if ($path === null) {
            return;
        }

        try {
            retry(2, fn () => (new DeleteVideo($path))->handle(), 100);
        } catch (Throwable $error) {
            report($error);

            try {
                DeleteVideo::dispatch($path)->onConnection('database');
            } catch (Throwable $dispatchError) {
                report($dispatchError);
            }
        }
    }
}
