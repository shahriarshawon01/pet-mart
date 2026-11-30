<?php

namespace App\Core;

use App\Core\Media\PrivateMediaController;
use App\Core\Sites\Middleware\EnsureSiteToken;
use App\Core\Sites\Middleware\SetSite;
use App\Core\Sites\SiteContext;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** Platform core shared by every site: site context, private media, `site` middleware. */
class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SiteContext::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('site', SetSite::class);
        $router->aliasMiddleware('site.token', EnsureSiteToken::class);

        Route::middleware(['api', 'signed'])
            ->get('api/v1/core/media/{media}/file', PrivateMediaController::class)
            ->whereNumber('media')
            ->name('media.private');
    }
}
