<?php

namespace App\Support;

use App\Models\PostImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SecureImageStore
{
    /**
     * @return array{mime: string, width: int, height: int, size_bytes: int}
     */
    public function inspect(UploadedFile $file, int $index): array
    {
        $attribute = 'images.'.$index;
        $sizeBytes = $file->getSize();
        $maxBytes = (int) config('souq.posts.max_image_kb') * 1024;

        if ($sizeBytes === false || $sizeBytes > $maxBytes) {
            throw ValidationException::withMessages([
                $attribute => __('validation.posts.image_size', [
                    'max' => (int) config('souq.posts.max_image_kb'),
                ]),
            ]);
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $fileInfo->file($file->getPathname());
        $image = getimagesize($file->getPathname());

        if (! is_array($image) || ! $this->isAllowedImage($detectedMime, $image)) {
            throw ValidationException::withMessages([
                $attribute => __('validation.posts.image_type'),
            ]);
        }

        $width = (int) $image[0];
        $height = (int) $image[1];
        $minimum = (int) config('souq.posts.min_dimension_px');
        $maximum = (int) config('souq.posts.max_dimension_px');
        $maximumPixels = (int) config('souq.posts.max_pixels');

        if (
            min($width, $height) < $minimum
            || max($width, $height) > $maximum
            || ($width * $height) > $maximumPixels
        ) {
            throw ValidationException::withMessages([
                $attribute => __('validation.posts.image_dimensions', [
                    'min' => $minimum,
                    'max' => $maximum,
                ]),
            ]);
        }

        return [
            'mime' => $detectedMime,
            'width' => $width,
            'height' => $height,
            'size_bytes' => (int) $sizeBytes,
        ];
    }

    /**
     * @param  array{mime: string, width: int, height: int, size_bytes: int}  $inspection
     * @return array{path: string, width: int, height: int, size_bytes: int}
     */
    public function store(UploadedFile $file, int $postId, array $inspection): array
    {
        if (
            ! function_exists('imagecreatefromjpeg')
            || ! function_exists('imagecreatefrompng')
            || ! function_exists('imagecreatefromwebp')
            || ! function_exists('imagewebp')
        ) {
            throw new RuntimeException('GD with WebP support is required to process post images.');
        }

        try {
            $source = match ($inspection['mime']) {
                'image/jpeg' => imagecreatefromjpeg($file->getPathname()),
                'image/png' => imagecreatefrompng($file->getPathname()),
                'image/webp' => imagecreatefromwebp($file->getPathname()),
                default => false,
            };
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'images' => __('validation.posts.image_decode'),
            ]);
        }

        if (! $source instanceof \GdImage) {
            throw ValidationException::withMessages([
                'images' => __('validation.posts.image_decode'),
            ]);
        }

        $scale = min(
            1,
            (int) config('souq.posts.output_longest_side_px')
                / max($inspection['width'], $inspection['height']),
        );
        $width = max(1, (int) round($inspection['width'] * $scale));
        $height = max(1, (int) round($inspection['height'] * $scale));
        $resized = imagecreatetruecolor($width, $height);

        if (! $resized instanceof \GdImage) {
            imagedestroy($source);

            throw new RuntimeException('Unable to allocate a destination image.');
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefill($resized, 0, 0, $transparent);

        if (! imagecopyresampled(
            $resized,
            $source,
            0,
            0,
            0,
            0,
            $width,
            $height,
            $inspection['width'],
            $inspection['height'],
        )) {
            imagedestroy($source);
            imagedestroy($resized);

            throw ValidationException::withMessages([
                'images' => __('validation.posts.image_decode'),
            ]);
        }

        ob_start();

        try {
            if (! imagewebp($resized, null, 85)) {
                throw new RuntimeException('Unable to encode an image.');
            }

            $encoded = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($source);
            imagedestroy($resized);
        }

        if (! is_string($encoded) || $encoded === '') {
            throw new RuntimeException('Unable to encode an image.');
        }

        $path = 'posts/'.$postId.'/'.(string) Str::ulid().'.webp';

        $disk = Storage::disk('posts_private');

        try {
            if (! $disk->put($path, $encoded, 'private')) {
                throw new RuntimeException('Unable to store a processed image.');
            }
        } catch (Throwable $exception) {
            try {
                if (! $disk->delete($path)) {
                    report(new RuntimeException('Unable to clean up an incomplete processed image.'));
                }
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }

        return [
            'path' => $path,
            'width' => $width,
            'height' => $height,
            'size_bytes' => strlen($encoded),
        ];
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function deleteFilesForPost(int $postId, array $paths): void
    {
        foreach ($paths as $path) {
            if (! $this->isPathForPost($path, $postId)) {
                throw new RuntimeException('Refusing to delete a file outside the post image directory.');
            }
        }

        foreach ($paths as $path) {
            if (! Storage::disk('posts_private')->delete($path)) {
                throw new RuntimeException('Unable to delete a processed image.');
            }
        }
    }

    public function absolutePathFor(PostImage $image): ?string
    {
        if (! $this->isPathForPost($image->path, (int) $image->post_id)) {
            return null;
        }

        $disk = Storage::disk('posts_private');

        if (! $disk->exists($image->path)) {
            return null;
        }

        return $disk->path($image->path);
    }

    /**
     * @param  array<int|string, mixed>  $image
     */
    private function isAllowedImage(string|false $detectedMime, array $image): bool
    {
        return match ($detectedMime) {
            'image/jpeg' => ($image[2] ?? null) === IMAGETYPE_JPEG && ($image['mime'] ?? null) === 'image/jpeg',
            'image/png' => ($image[2] ?? null) === IMAGETYPE_PNG && ($image['mime'] ?? null) === 'image/png',
            'image/webp' => ($image[2] ?? null) === IMAGETYPE_WEBP && ($image['mime'] ?? null) === 'image/webp',
            default => false,
        };
    }

    private function isPathForPost(string $path, int $postId): bool
    {
        return preg_match(
            '/\Aposts\/'.preg_quote((string) $postId, '/').'\/[0-9A-HJKMNP-TV-Z]{26}\.webp\z/D',
            $path,
        ) === 1;
    }
}
