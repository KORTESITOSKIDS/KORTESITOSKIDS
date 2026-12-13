<?php

namespace Tests\Feature\Actions\Images;

use App\Actions\Images\DeleteStoredImage;
use App\Jobs\Images\DeleteImage;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class DeleteStoredImageTest extends TestCase
{
    public function test_a_failed_delete_is_queued_for_retry(): void
    {
        Queue::fake();
        Exceptions::fake();
        $path = 'categories/old.webp';
        $disk = Mockery::mock();
        $disk->shouldReceive('delete')->with($path)->twice()->andReturnFalse();
        Storage::shouldReceive('disk')->with('s3')->twice()->andReturn($disk);

        app(DeleteStoredImage::class)->handle($path);

        Queue::assertPushed(DeleteImage::class, fn (DeleteImage $job) => $job->path === $path && $job->connection === 'database');
    }
}
