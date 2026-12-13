<?php

namespace App\Jobs\Images;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DeleteImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public readonly string $path) {}

    public function handle(): void
    {
        if (! Storage::disk('s3')->delete($this->path)) {
            throw new RuntimeException('Could not delete stored image: '.$this->path);
        }
    }
}
