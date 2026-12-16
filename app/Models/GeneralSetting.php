<?php

namespace App\Models;

use App\Core\Sites\Concerns\BelongsToSite;
use App\Core\Sites\SiteContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class GeneralSetting extends Model
{
    use BelongsToSite;

    protected $fillable = ['key', 'value', 'type', 'group', 'display_name', 'is_public'];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    public const PUBLIC_CACHE_KEY = 'general_settings.public';

    /** Public settings are cached per site. */
    public static function publicCacheKey(int $siteId): string
    {
        return self::PUBLIC_CACHE_KEY . '.' . $siteId;
    }

    protected static function booted(): void
    {
        $flush = fn (self $setting) => Cache::forget(self::publicCacheKey((int) $setting->site_id));
        static::saved($flush);
        static::deleted($flush);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public function presentedValue(): mixed
    {
        if ($this->type === 'image' && $this->value) {
            return str_starts_with($this->value, 'http') ? $this->value : asset('storage/' . $this->value);
        }
        if ($this->type === 'boolean') {
            return filter_var($this->value, FILTER_VALIDATE_BOOLEAN);
        }

        return $this->value;
    }

    public static function publicMap(): array
    {
        return Cache::rememberForever(self::publicCacheKey(app(SiteContext::class)->id()), function () {
            return static::where('is_public', true)
                ->get()
                ->mapWithKeys(fn (self $s) => [$s->key => $s->presentedValue()])
                ->all();
        });
    }
}
