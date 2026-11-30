<?php

namespace App\Core\Media;

use App\Core\Audit\Audit;
use App\Core\Sites\SiteContext;
use App\Models\User;
use App\Services\ImageStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Stores images as Media rows. Every image is re-encoded by ImageStorage (EXIF/GPS removed).
 * Private images go to the non-public `local` disk under private/ and are served only via signed links.
 */
class MediaService
{
    public function __construct(private ImageStorage $images, private SiteContext $sites) {}

    public function storeImage(UploadedFile $file, string $purpose, string $visibility = 'public', ?Model $owner = null, ?User $uploadedBy = null): Media
    {
        $private = $visibility === 'private';
        $disk = $private ? 'local' : 'public';
        $folder = ($private ? 'private/' : '').$this->sites->key().'/'.$purpose;

        // Hash of the original upload, so the same screenshot submitted twice can be detected.
        $sha256 = hash_file('sha256', $file->getRealPath());
        $path = $this->images->store($file, $folder, $disk);
        $info = @getimagesizefromstring((string) Storage::disk($disk)->get($path)) ?: [null, null, 'mime' => null];

        return Media::create([
            'site_id' => $this->sites->id(),
            'uploaded_by' => $uploadedBy?->id,
            'owner_type' => $owner?->getMorphClass(),
            'owner_id' => $owner?->getKey(),
            'purpose' => $purpose,
            'disk' => $disk,
            'path' => $path,
            'visibility' => $private ? 'private' : 'public',
            'mime' => $info['mime'] ?? 'application/octet-stream',
            'size_bytes' => Storage::disk($disk)->size($path),
            'width' => $info[0],
            'height' => $info[1],
            'sha256' => $sha256,
        ]);
    }

    /** Short-lived link to a private file. Every link handed out is written to the audit log. */
    public function privateUrl(Media $media, ?User $viewer = null): string
    {
        Audit::record('media.private_link', $media, ['purpose' => $media->purpose], $viewer);

        return URL::temporarySignedRoute('media.private', now()->addMinutes(config('platform.private_media_ttl')), ['media' => $media->id]);
    }

    public function url(Media $media, ?User $viewer = null): string
    {
        return $media->isPrivate() ? $this->privateUrl($media, $viewer) : $media->publicUrl();
    }

    public function delete(Media $media): void
    {
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();
    }
}
