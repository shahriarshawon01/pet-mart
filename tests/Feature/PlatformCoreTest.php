<?php

namespace Tests\Feature;

use App\Core\Audit\AuditLog;
use App\Core\Media\MediaService;
use App\Core\Sites\Site;
use App\Core\Sites\SiteContext;
use App\Models\Banner;
use App\Models\GeneralSetting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformCoreTest extends TestCase
{
    use DatabaseTransactions;

    private function member(): User
    {
        return User::create([
            'name' => 'Member '.Str::random(4), 'phone' => '+88019'.random_int(10000000, 99999999),
            'password' => Hash::make('secret123'), 'type' => 2, 'status' => true,
        ]);
    }

    private function inSite(string $key, callable $fn): mixed
    {
        $context = app(SiteContext::class);
        $previous = $context->current();
        $context->set($key);
        try {
            return $fn();
        } finally {
            $context->set($previous);
        }
    }

    public function test_site_scoped_rows_are_only_visible_in_their_site(): void
    {
        $petBanner = Banner::create(['title' => 'Pet '.Str::random(4), 'image' => 'x.jpg', 'position' => 'home_top']);
        $matBanner = $this->inSite('matrimony', fn () => Banner::create(['title' => 'Mat '.Str::random(4), 'image' => 'y.jpg', 'position' => 'home_top']));

        $this->assertSame(Site::byKey('pet')->id, (int) $petBanner->site_id);
        $this->assertSame(Site::byKey('matrimony')->id, (int) $matBanner->site_id);

        $this->assertTrue(Banner::whereKey($petBanner->id)->exists());
        $this->assertFalse(Banner::whereKey($matBanner->id)->exists());
        $this->assertTrue($this->inSite('matrimony', fn () => Banner::whereKey($matBanner->id)->exists()));

        // Public pet API never shows matrimony banners
        $ids = collect($this->getJson('/api/v1/banners')->assertOk()->json('data'))->pluck('id');
        $this->assertNotContains($matBanner->id, $ids);
    }

    public function test_admin_x_site_header_selects_the_site(): void
    {
        $admin = User::create([
            'name' => 'Admin', 'phone' => '+88018'.random_int(10000000, 99999999), 'email' => Str::random(8).'@example.com',
            'password' => Hash::make('secret123'), 'type' => 1, 'role_id' => Role::SUPER_ADMIN_ID, 'status' => true,
        ]);
        $this->actingAs($admin, 'web')->withoutMiddleware(ValidateCsrfToken::class);
        $title = 'Mat only '.Str::random(6);
        $this->inSite('matrimony', fn () => Banner::create(['title' => $title, 'image' => 'y.jpg', 'position' => 'home_top']));

        $pet = collect($this->getJson('/api/v1/admin/banners?keyword='.urlencode($title))->assertOk()->json('result.data'));
        $mat = collect($this->getJson('/api/v1/admin/banners?keyword='.urlencode($title), ['X-Site' => 'matrimony'])->assertOk()->json('result.data'));

        $this->assertFalse($pet->pluck('title')->contains($title));
        $this->assertTrue($mat->pluck('title')->contains($title));
        $this->getJson('/api/v1/admin/banners', ['X-Site' => 'nope'])->assertNotFound();
    }

    public function test_settings_are_per_site_with_separate_cache(): void
    {
        $key = 'test_'.Str::lower(Str::random(6));
        GeneralSetting::create(['key' => $key, 'value' => 'pet value', 'is_public' => true]);
        $this->inSite('matrimony', fn () => GeneralSetting::create(['key' => $key, 'value' => 'mat value', 'is_public' => true]));

        $this->assertSame('pet value', GeneralSetting::publicMap()[$key]);
        $this->assertSame('mat value', $this->inSite('matrimony', fn () => GeneralSetting::publicMap()[$key]));
    }

    public function test_join_site_does_not_lift_a_ban(): void
    {
        $user = $this->member();
        $mat = Site::byKey('matrimony');
        $user->joinSite($mat);
        $user->sites()->updateExistingPivot($mat->id, ['status' => 'banned']);

        $user->joinSite($mat);

        $this->assertTrue($user->isBannedOn($mat));
        $this->assertSame(1, $user->sites()->where('sites.id', $mat->id)->count());
    }

    public function test_registration_joins_the_pet_site(): void
    {
        $phone = '017'.random_int(10000000, 99999999);
        $this->postJson('/api/v1/auth/register', ['name' => 'New Person', 'phone' => $phone, 'password' => 'secret123'])->assertCreated();

        $user = User::where('phone', '+88'.$phone)->firstOrFail();
        $this->assertTrue($user->sites()->where('key', 'pet')->exists());
    }

    public function test_registration_needs_an_eleven_digit_number_that_is_not_taken(): void
    {
        $phone = '018'.random_int(10000000, 99999999);
        $register = fn (string $p) => $this->postJson('/api/v1/auth/register', ['name' => 'New Person', 'phone' => $p, 'password' => 'secret123']);

        $register(substr($phone, 1))->assertStatus(422)->assertJsonValidationErrors('phone'); // 10 digits
        $register($phone.'1')->assertStatus(422)->assertJsonValidationErrors('phone');         // 12 digits
        $register($phone)->assertCreated();
        $register('+88'.$phone)->assertStatus(422)->assertJsonPath('errors.phone.0', 'This mobile number is already registered.');
        $this->assertSame(1, User::where('phone', '+88'.$phone)->count());
    }

    public function test_private_media_needs_a_valid_signed_link_and_is_audited(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $viewer = $this->member();

        $media = $this->inSite('matrimony', fn () => app(MediaService::class)
            ->storeImage(UploadedFile::fake()->image('nid.jpg', 600, 400), 'nid', 'private', null, $viewer));

        $this->assertSame('private', $media->visibility);
        $this->assertSame('local', $media->disk);
        $this->assertStringStartsWith('private/matrimony/nid/', $media->path);
        $this->assertSame(64, strlen($media->sha256));
        $this->assertNull($media->publicUrl());

        $this->get("/api/v1/core/media/{$media->id}/file")->assertForbidden();

        $url = app(MediaService::class)->privateUrl($media, $viewer);
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get($url.'x')->assertForbidden();

        $this->assertTrue(AuditLog::where('action', 'media.private_link')->where('subject_id', $media->id)->where('actor_id', $viewer->id)->exists());
    }

    public function test_same_upload_gives_same_hash_for_duplicate_detection(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $file = UploadedFile::fake()->image('pay.png', 300, 600);
        $copy = new UploadedFile($file->getRealPath(), 'pay-again.png', 'image/png', null, true);

        $a = app(MediaService::class)->storeImage($file, 'payment', 'private');
        $b = app(MediaService::class)->storeImage($copy, 'payment', 'private');

        $this->assertSame($a->sha256, $b->sha256);
        $this->assertNotSame($a->path, $b->path);
    }
}
