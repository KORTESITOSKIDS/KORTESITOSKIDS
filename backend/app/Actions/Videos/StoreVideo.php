<?php

namespace App\Actions\Videos;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class StoreVideo
{
    public const MAX_UPLOAD_KB = 10 * 1024;

    public const MAX_OUTPUT_BYTES = 3 * 1024 * 1024;

    public const MAX_DURATION = 10;

    public function handle(UploadedFile $file, string $directory): string
    {
        if (! $file->isValid() || $file->getSize() <= 0 || $file->getSize() > self::MAX_UPLOAD_KB * 1024 ||
            strtolower($file->getClientOriginalExtension()) !== 'mp4' || $file->getMimeType() !== 'video/mp4') {
            $this->invalid('Sube un video MP4 válido de hasta 10 MB.');
        }

        $source = $file->getRealPath();
        $probe = $this->probe($source);
        $duration = $this->validateVideo($probe);
        $temporary = tempnam(sys_get_temp_dir(), 'kk-video-');

        if ($temporary === false) {
            throw new RuntimeException('Could not create a temporary video.');
        }

        try {
            $this->encode($source, $temporary, $duration, $file->getSize());
            clearstatcache(true, $temporary);
            $size = filesize($temporary);
            if ($size === false || $size === 0 || $size > self::MAX_OUTPUT_BYTES) {
                $this->invalid('No pudimos comprimir el video a 3 MB. Elige un video más liviano.');
            }
            $this->validateVideo($this->probe($temporary));

            $path = $directory.'/'.Str::uuid().'.mp4';
            $stream = fopen($temporary, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Could not open the processed video.');
            }

            try {
                if (! Storage::disk('s3')->put($path, $stream, ['mimetype' => 'video/mp4'])) {
                    throw new RuntimeException('Could not store the video.');
                }
            } finally {
                fclose($stream);
            }

            return $path;
        } finally {
            unlink($temporary);
        }
    }

    private function inputOptions(): array
    {
        return ['-protocol_whitelist', 'file', '-f', 'mov', '-enable_drefs', '0',
            '-use_absolute_path', '0', '-max_streams', '8', '-max_alloc', '67108864'];
    }

    private function probe(string $path): array
    {
        $output = $this->run([
            'ffprobe', '-v', 'error', ...$this->inputOptions(),
            '-show_entries', 'format=duration:stream=codec_type,width,height,duration:stream_disposition=attached_pic',
            '-of', 'json', '-i', $path,
        ], 10);
        $data = json_decode($output, true);
        if (! is_array($data)) {
            $this->invalid('No pudimos leer el contenido del video.');
        }

        return $data;
    }

    private function validateVideo(array $probe): float
    {
        $duration = (float) ($probe['format']['duration'] ?? 0);
        $videos = array_values(array_filter($probe['streams'] ?? [], fn ($stream) => ($stream['codec_type'] ?? null) === 'video'));
        if (count($videos) !== 1 || ($videos[0]['disposition']['attached_pic'] ?? 0) ||
            ! is_finite($duration) || $duration <= 0 || $duration > self::MAX_DURATION) {
            $this->invalid('Sube un video MP4 de máximo 10 segundos.');
        }

        $video = $videos[0];
        $width = (int) ($video['width'] ?? 0);
        $height = (int) ($video['height'] ?? 0);
        $videoDuration = (float) ($video['duration'] ?? $duration);
        if ($width < 2 || $height < 2 || $width > 4096 || $height > 4096 || $width * $height > 16_000_000 ||
            ! is_finite($videoDuration) || $videoDuration <= 0 || $videoDuration > self::MAX_DURATION) {
            $this->invalid('El video debe tener una resolución válida y durar como máximo 10 segundos.');
        }

        return $duration;
    }

    private function encode(string $source, string $output, float $duration, int $size): void
    {
        // Target an 80% reduction without forcing an already small clip to an unusable bitrate.
        $target = min(self::MAX_OUTPUT_BYTES, (int) ($size * 0.2));
        $bitrate = max(160_000, min(2_000_000, (int) ($target * 8 / $duration * 0.9) - 64_000));
        $scale = "scale=w='if(gte(iw,ih),min(iw,1280),min(iw,720))':h='if(gte(iw,ih),min(ih,720),min(ih,1280))':force_original_aspect_ratio=decrease:force_divisible_by=2,setsar=1";

        $this->run([
            'ffmpeg', '-hide_banner', '-loglevel', 'error', '-nostdin', '-xerror',
            ...$this->inputOptions(), '-threads', '2', '-err_detect', 'explode', '-i', $source,
            '-map', '0:v:0', '-map', '0:a:0?', '-map_metadata', '-1', '-map_chapters', '-1',
            '-sn', '-dn', '-t', (string) self::MAX_DURATION, '-filter_threads', '1', '-vf', $scale,
            '-c:v', 'libx264', '-preset', 'fast', '-pix_fmt', 'yuv420p', '-r', '30', '-threads', '2',
            '-crf', '25', '-maxrate', (string) $bitrate, '-bufsize', (string) ($bitrate * 2),
            '-c:a', 'aac', '-b:a', '64k', '-ac', '2',
            '-movflags', '+faststart', '-f', 'mp4', '-y', $output,
        ], 45);
    }

    private function run(array $command, int $timeout): string
    {
        $process = new Process($command, timeout: $timeout);
        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            $this->invalid('El video tardó demasiado en procesarse. Elige un archivo más liviano.');
        }

        if (! $process->isSuccessful()) {
            if ($process->getExitCode() === 127) {
                throw new RuntimeException('The video processing executable is unavailable.');
            }
            $this->invalid('No pudimos procesar el contenido del video. Verifica que sea un MP4 válido.');
        }

        return $process->getOutput();
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['video' => $message]);
    }
}
