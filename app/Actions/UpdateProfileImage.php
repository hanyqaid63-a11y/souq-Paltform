<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class UpdateProfileImage
{
    public function updateAvatar(User $user, UploadedFile $file): void
    {
        $this->update($user, $file, 'avatar');
    }

    public function updateCover(User $user, UploadedFile $file): void
    {
        $this->update($user, $file, 'cover');
    }

    public function removeAvatar(User $user): void
    {
        $this->remove($user, 'avatar');
    }

    public function removeCover(User $user): void
    {
        $this->remove($user, 'cover');
    }

    private function update(User $user, UploadedFile $file, string $type): void
    {
        $config = config('souq.profile_image');
        $width = $type === 'avatar'
            ? (int) $config['avatar_output_px']
            : (int) $config['cover_output_width_px'];
        $height = $type === 'avatar'
            ? (int) $config['avatar_output_px']
            : (int) $config['cover_output_height_px'];
        $column = $type === 'avatar' ? 'avatar_path' : 'cover_path';
        $image = $this->encodeWebp($file, $width, $height);
        $directory = 'profiles/'.$user->getKey();
        $newPath = $directory.'/'.Str::ulid().'.webp';
        $disk = Storage::disk('public');

        if (! $disk->put($newPath, $image)) {
            $disk->delete($newPath);

            throw new RuntimeException('Unable to store the profile image.');
        }

        $oldPath = $user->getAttribute($column);

        try {
            DB::transaction(function () use ($user, $column, $newPath): void {
                $user->setAttribute($column, $newPath);
                $user->save();
            });
        } catch (Throwable $exception) {
            $disk->delete($newPath);

            throw $exception;
        }

        $this->deleteOwnedImage($user, $oldPath);
    }

    private function remove(User $user, string $type): void
    {
        $column = $type === 'avatar' ? 'avatar_path' : 'cover_path';
        $oldPath = $user->getAttribute($column);

        DB::transaction(function () use ($user, $column): void {
            $user->setAttribute($column, null);
            $user->save();
        });

        $this->deleteOwnedImage($user, $oldPath);
    }

    private function encodeWebp(UploadedFile $file, int $targetWidth, int $targetHeight): string
    {
        $source = @imagecreatefromwebp($file->getRealPath());

        if (! $source instanceof \GdImage) {
            throw new RuntimeException('Unable to decode the profile image.');
        }

        $destination = imagecreatetruecolor($targetWidth, $targetHeight);

        if (! $destination instanceof \GdImage) {
            imagedestroy($source);

            throw new RuntimeException('Unable to process the profile image.');
        }

        try {
            imagealphablending($destination, false);
            imagesavealpha($destination, true);

            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);
            $targetRatio = $targetWidth / $targetHeight;

            if ($sourceWidth / $sourceHeight > $targetRatio) {
                $cropWidth = (int) round($sourceHeight * $targetRatio);
                $sourceX = (int) floor(($sourceWidth - $cropWidth) / 2);
                $sourceY = 0;
                $cropHeight = $sourceHeight;
            } else {
                $cropWidth = $sourceWidth;
                $sourceX = 0;
                $cropHeight = (int) round($sourceWidth / $targetRatio);
                $sourceY = (int) floor(($sourceHeight - $cropHeight) / 2);
            }

            if (! imagecopyresampled(
                $destination,
                $source,
                0,
                0,
                $sourceX,
                $sourceY,
                $targetWidth,
                $targetHeight,
                $cropWidth,
                $cropHeight,
            )) {
                throw new RuntimeException('Unable to resize the profile image.');
            }

            ob_start();
            $encoded = imagewebp($destination, null, 85);
            $contents = ob_get_clean();

            if (! $encoded || ! is_string($contents)) {
                throw new RuntimeException('Unable to encode the profile image.');
            }

            return $contents;
        } finally {
            imagedestroy($destination);
            imagedestroy($source);
        }
    }

    private function deleteOwnedImage(User $user, mixed $path): void
    {
        if (! is_string($path) || preg_match('~\Aprofiles/'.(int) $user->getKey().'/[^/]+\z~D', $path) !== 1) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('Unable to delete the previous profile image.');
        }
    }
}
