<?php

namespace App\Core\Media;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Serves a private file. Reachable only through a valid, unexpired signed URL (route middleware `signed`). */
class PrivateMediaController extends Controller
{
    public function __invoke(Media $media): Response
    {
        abort_unless($media->isPrivate() && Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
