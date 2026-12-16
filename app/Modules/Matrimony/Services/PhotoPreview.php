<?php

namespace App\Modules\Matrimony\Services;

use App\Core\Media\Media;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * A tiny (16 px wide) copy of a locked photo, sent as a data URI so the app can show a blurred hint.
 * At this size a face cannot be recognised, so the real photo URL never reaches a viewer without access.
 */
class PhotoPreview
{
    private const WIDTH = 16;

    public function for(?Media $media): ?string
    {
        if (! $media || ! $media->sha256) {
            return null;
        }

        return Cache::rememberForever('mat:photo-preview:'.$media->id.':'.$media->sha256, fn () => $this->make($media));
    }

    private function make(Media $media): ?string
    {
        try {
            $source = @imagecreatefromstring((string) Storage::disk($media->disk)->get($media->path));
            if (! $source) {
                return null;
            }
            $height = max(1, (int) round(imagesy($source) * self::WIDTH / max(1, imagesx($source))));
            $small = imagescale($source, self::WIDTH, $height, IMG_BILINEAR_FIXED);
            imagedestroy($source);
            if (! $small) {
                return null;
            }

            ob_start();
            imagejpeg($small, null, 40);
            imagedestroy($small);

            return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
