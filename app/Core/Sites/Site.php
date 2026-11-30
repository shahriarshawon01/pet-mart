<?php

namespace App\Core\Sites;

use Illuminate\Database\Eloquent\Model;

/** A website (vertical) on the platform, e.g. `pet` or `matrimony`. */
class Site extends Model
{
    protected $table = 'sites';

    protected $fillable = ['key', 'name', 'domain', 'status'];

    protected $casts = ['status' => 'boolean'];

    /** @var array<string, self> Process-wide cache; sites change almost never. */
    private static array $byKey = [];

    protected static function booted(): void
    {
        $flush = fn () => self::$byKey = [];
        static::saved($flush);
        static::deleted($flush);
    }

    public static function byKey(string $key): self
    {
        return self::$byKey[$key] ??= static::where('key', $key)->firstOrFail();
    }

    public static function flushCache(): void
    {
        self::$byKey = [];
    }
}
