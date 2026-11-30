<?php

namespace App\Core\Media;

use App\Services\ImageStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A stored file. Public files have a plain URL; private files only get short-lived signed links (MediaService::privateUrl). */
class Media extends Model
{
    use SoftDeletes;

    protected $table = 'media';

    protected $fillable = [
        'site_id', 'uploaded_by', 'owner_type', 'owner_id', 'purpose', 'disk', 'path',
        'visibility', 'mime', 'size_bytes', 'width', 'height', 'sha256',
    ];

    protected $hidden = ['disk', 'path', 'sha256'];

    protected $casts = ['size_bytes' => 'integer', 'width' => 'integer', 'height' => 'integer'];

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPrivate(): bool
    {
        return $this->visibility === 'private';
    }

    /** Plain URL for public files; null for private files (never expose those without a signed link). */
    public function publicUrl(): ?string
    {
        return $this->isPrivate() ? null : ImageStorage::url($this->path);
    }
}
