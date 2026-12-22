<?php

namespace App\Actions\Workers;

use App\Actions\Images\DeleteStoredImage;
use App\Actions\Images\StoreWebpImage;
use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class SaveStaffPhoto
{
    private const MAX_SIDE = 600;

    public function __construct(private StoreWebpImage $storeImage, private DeleteStoredImage $deleteImage) {}

    // Without an image the photo is removed, and the initial shows instead.
    public function handle(User $member, ?UploadedFile $image, User $admin): void
    {
        if ($member->pendingInvitation()) {
            throw new ApiException(409, 'Esta persona todavía no acepta su invitación. Su foto se sube cuando entre al equipo.');
        }

        $newPath = $image ? $this->storeImage->handle($image, 'team', self::MAX_SIDE) : null;

        try {
            // Locked, so two admins changing the same photo don't leave a file behind.
            $oldPath = DB::transaction(function () use ($member, $newPath, $admin) {
                $locked = User::query()->lockForUpdate()->findOrFail($member->id);
                $oldPath = $locked->storedAvatarPath();
                $locked->forceFill(['avatar' => $newPath, 'updated_by' => $admin->id])->save();

                return $oldPath;
            });
        } catch (Throwable $error) {
            $this->deleteImage->handle($newPath);

            throw $error;
        }

        $this->deleteImage->handle($oldPath);
    }
}
