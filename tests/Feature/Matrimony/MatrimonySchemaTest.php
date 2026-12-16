<?php

namespace Tests\Feature\Matrimony;

use App\Core\Billing\Plan;
use App\Modules\Matrimony\Enums\Gender;
use App\Modules\Matrimony\Enums\ProfileStatus;
use App\Modules\Matrimony\Models\Block;
use App\Modules\Matrimony\Models\Conversation;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfileContact;
use App\Modules\Matrimony\Models\Religion;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\MatrimonyFixtures;
use Tests\TestCase;

class MatrimonySchemaTest extends TestCase
{
    use DatabaseTransactions, MatrimonyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useMatrimony();
    }

    public function test_profile_gets_public_code_and_enum_casts(): void
    {
        $profile = $this->makeProfile(['gender' => 'male']);

        $this->assertMatchesRegularExpression('/^MB-\d{6}$/', $profile->profile_code);
        $this->assertSame(Gender::Male, $profile->gender);
        $this->assertSame(Gender::Female, $profile->gender->opposite());
        $this->assertSame(ProfileStatus::Active, $profile->status);
        $this->assertSame(25, $profile->age());
    }

    public function test_one_profile_per_user(): void
    {
        $profile = $this->makeProfile();

        $this->expectException(QueryException::class);
        $this->makeProfile([], $profile->user);
    }

    public function test_contact_details_are_encrypted_at_rest_and_hidden(): void
    {
        $profile = $this->makeProfile();
        ProfileContact::create(['profile_id' => $profile->id, 'phone' => '+8801712345678', 'guardian_phone' => '+8801812345678']);

        $raw = DB::table('mat_profile_contacts')->where('profile_id', $profile->id)->first();
        $this->assertStringNotContainsString('1712345678', $raw->phone);
        $this->assertSame('+8801712345678', $profile->contact->phone);
        $this->assertArrayNotHasKey('phone', $profile->contact->toArray());
    }

    public function test_visible_to_hides_self_and_blocks_in_both_directions(): void
    {
        $viewer = $this->makeProfile(['gender' => 'male']);
        [$a, $b, $c] = [$this->makeProfile(), $this->makeProfile(), $this->makeProfile()];
        Block::create(['profile_id' => $viewer->id, 'target_profile_id' => $a->id]);
        Block::create(['profile_id' => $b->id, 'target_profile_id' => $viewer->id]);

        $ids = Profile::visibleTo($viewer)->whereIn('id', [$viewer->id, $a->id, $b->id, $c->id])->pluck('id')->all();

        $this->assertSame([$c->id], $ids);
        $this->assertTrue($viewer->hasBlockBetween($b));
    }

    public function test_age_filter_uses_birth_date(): void
    {
        $young = $this->makeProfile(['birth_date' => now()->subYears(22)->toDateString()]);
        $old = $this->makeProfile(['birth_date' => now()->subYears(35)->subDay()->toDateString()]);

        $ids = Profile::ageBetween(20, 30)->whereIn('id', [$young->id, $old->id])->pluck('id')->all();
        $this->assertSame([$young->id], $ids);
        $this->assertSame([$old->id], Profile::ageBetween(35, 35)->whereIn('id', [$young->id, $old->id])->pluck('id')->all());
    }

    public function test_conversation_is_unique_per_pair_in_either_order(): void
    {
        [$a, $b] = [$this->makeProfile(), $this->makeProfile()];

        $first = Conversation::between($b->id, $a->id);
        $second = Conversation::between($a->id, $b->id);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(min($a->id, $b->id), (int) $first->profile_low_id);
        $this->assertSame($a->id, $first->otherThan($b->id));
    }

    public function test_preference_pivots_and_reference_data(): void
    {
        $profile = $this->makeProfile();
        $profile->prefReligions()->attach(Religion::pluck('id')->take(2));

        $this->assertCount(2, $profile->prefReligions);
        $this->assertGreaterThanOrEqual(5, Religion::active()->count());
        $this->assertTrue(Plan::where('code', 'free')->exists(), 'matrimony seeder has run');
    }
}
