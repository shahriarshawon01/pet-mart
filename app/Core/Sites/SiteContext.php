<?php

namespace App\Core\Sites;

/**
 * The site the current request (or job) works for. Module routes set it with the `site:<key>`
 * middleware; everything else falls back to config('platform.default_site').
 */
class SiteContext
{
    private ?Site $site = null;

    public function set(Site|string $site): void
    {
        $this->site = $site instanceof Site ? $site : Site::byKey($site);
    }

    public function current(): Site
    {
        return $this->site ??= Site::byKey(config('platform.default_site'));
    }

    public function id(): int
    {
        return (int) $this->current()->id;
    }

    public function key(): string
    {
        return $this->current()->key;
    }

    public function is(string $key): bool
    {
        return $this->key() === $key;
    }
}
