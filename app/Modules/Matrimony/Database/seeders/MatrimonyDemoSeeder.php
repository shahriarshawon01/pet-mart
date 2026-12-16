<?php

namespace App\Modules\Matrimony\Database\seeders;

use App\Core\Billing\ManualPaymentService;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Billing\SubscriptionService;
use App\Core\Locations\Country;
use App\Core\Media\MediaService;
use App\Core\Sites\SiteContext;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Modules\Matrimony\Models\Appointment;
use App\Modules\Matrimony\Models\Consultant;
use App\Modules\Matrimony\Models\EducationLevel;
use App\Modules\Matrimony\Models\Interest;
use App\Modules\Matrimony\Models\Lead;
use App\Modules\Matrimony\Models\Occupation;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\ProfileView;
use App\Modules\Matrimony\Models\Religion;
use App\Modules\Matrimony\Models\ReportReason;
use App\Modules\Matrimony\Models\SavedSearch;
use App\Modules\Matrimony\Models\SuccessStory;
use App\Modules\Matrimony\Models\Verification;
use App\Modules\Matrimony\Services\ChatService;
use App\Modules\Matrimony\Services\InteractionService;
use App\Modules\Matrimony\Services\ProfileService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo members and activity for the matrimony site, so the admin screens and the member app have data to show.
 * Development only: refuses to run in production. All people are fictitious; phone numbers use the
 * +8801300000xxx range and photos are cartoon portraits drawn locally (no real faces).
 *
 * Run: php artisan db:seed --class="App\Modules\Matrimony\Database\seeders\MatrimonyDemoSeeder"
 * Log in on the member site with any demo number (e.g. 01300000001); the OTP is written to storage/logs/laravel.log.
 */
class MatrimonyDemoSeeder extends Seeder
{
    private const PHONE_PREFIX = '+88013000000';

    private User $admin;

    /** @var array<int, Profile> keyed by demo number */
    private array $p = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('MatrimonyDemoSeeder skipped: never runs in production.');

            return;
        }
        app(SiteContext::class)->set('matrimony');

        if (User::where('phone', self::PHONE_PREFIX.'01')->exists()) {
            $this->refreshPhotos();
            $this->command?->info('Matrimony demo data already exists: only the demo profile photos were redrawn.');

            return;
        }
        $admin = User::where('type', 1)->where('role_id', Role::SUPER_ADMIN_ID)->first();
        if (! $admin) {
            $this->command?->warn('No super admin found. Run AdminUserSeeder first.');

            return;
        }
        $this->admin = $admin;

        DB::transaction(function () {
            $this->profiles();
            $this->plans();
            $this->activity();
            $this->payments();
            $this->staffSide();
        });

        $this->command?->info('Matrimony demo: '.count($this->p).' members. Log in with 013000000NN (NN = 01–'.str_pad((string) count($this->p), 2, '0', STR_PAD_LEFT).'); OTP is in storage/logs/laravel.log.');
    }

    // ── Members ────────────────────────────────────────────────

    private function profiles(): void
    {
        $edu = fn (string $starts) => EducationLevel::where('name', 'like', $starts.'%')->value('id');
        $occ = fn (string $name) => Occupation::where('name', $name)->value('id');
        $rel = fn (string $name) => Religion::where('name', $name)->value('id');
        $district = fn (string $name) => Location::where('type', 'district')->where('name', $name)->value('id');
        $bd = Country::where('iso2', 'BD')->value('id');

        // [n, name, gender, age, height, religion, marital, occupation, detail, education, subject, district, status, verified, for]
        $people = [
            [1, 'Nusrat Jahan', 'female', 24, 160, 'Islam', 'never_married', 'Teacher', 'Lecturer, private college', "Master's", 'English', 'Dhaka', 'active', true, 'self'],
            [2, 'Tanvir Ahmed', 'male', 29, 175, 'Islam', 'never_married', 'Engineer', 'Software engineer', "Bachelor's", 'CSE', 'Dhaka', 'active', true, 'self'],
            [3, 'Farhana Akter', 'female', 26, 157, 'Islam', 'never_married', 'Doctor', 'Medical officer', 'MBBS', 'Medicine', 'Chattogram', 'active', true, 'daughter'],
            [4, 'Mahmudul Hasan', 'male', 31, 172, 'Islam', 'never_married', 'Banker', 'Senior officer', "Master's", 'Finance', 'Chattogram', 'active', false, 'son'],
            [5, 'Sadia Islam', 'female', 23, 155, 'Islam', 'never_married', 'Student', 'Final year', "Bachelor's", 'Pharmacy', 'Rajshahi', 'active', false, 'self'],
            [6, 'Rakib Hossain', 'male', 27, 178, 'Islam', 'never_married', 'Business', 'Garments accessories', "Bachelor's", 'BBA', 'Gazipur', 'active', false, 'self'],
            [7, 'Ananya Das', 'female', 25, 158, 'Hinduism', 'never_married', 'Private job', 'HR executive', "Master's", 'Sociology', 'Sylhet', 'active', true, 'self'],
            [8, 'Arnab Saha', 'male', 30, 170, 'Hinduism', 'never_married', 'Government job', 'Assistant engineer', "Bachelor's", 'Civil engineering', 'Khulna', 'active', true, 'brother'],
            [9, 'Mariam Sultana', 'female', 28, 162, 'Islam', 'divorced', 'Private job', 'Accountant', "Master's", 'Accounting', 'Dhaka', 'active', false, 'self'],
            [10, 'Imran Kabir', 'male', 34, 168, 'Islam', 'widowed', 'Business', 'Pharmacy owner', "Bachelor's", 'Pharmacy', 'Cumilla', 'active', false, 'self'],
            [11, 'Tasnim Rahman', 'female', 22, 154, 'Islam', 'never_married', 'Student', 'Honours 3rd year', 'HSC', 'Science', 'Mymensingh', 'active', false, 'daughter'],
            [12, 'Shafiqul Islam', 'male', 32, 174, 'Islam', 'never_married', 'Living abroad (job)', 'Site supervisor, Dubai', 'Diploma', 'Electrical', 'Sylhet', 'active', true, 'son'],
            // Waiting for moderation, rejected and draft, so the admin queues are not empty
            [13, 'Jannatul Ferdous', 'female', 24, 159, 'Islam', 'never_married', 'Teacher', 'Primary school teacher', "Bachelor's", 'Bangla', 'Barishal', 'pending', false, 'self'],
            [14, 'Sabbir Rahman', 'male', 28, 171, 'Islam', 'never_married', 'Private job', 'Sales manager', "Bachelor's", 'Marketing', 'Bogura', 'pending', false, 'self'],
            [15, 'Rumana Khatun', 'female', 27, 156, 'Islam', 'never_married', 'Homemaker', null, 'HSC', 'Humanities', 'Rangpur', 'rejected', false, 'sister'],
            [16, 'Nayeem Chowdhury', 'male', 26, 176, 'Islam', 'never_married', 'Freelancer', 'Graphic designer', "Bachelor's", 'Fine arts', 'Narayanganj', 'draft', false, 'self'],
        ];

        $abouts = [
            'female' => 'I come from a respectful, education-focused family. I enjoy reading, cooking with my mother and spending time with my younger siblings. Looking for an honest, caring partner who values family.',
            'male' => 'Practical and family-minded. I work hard, keep my promises and try to stay close to my parents. Looking for a kind, educated partner to build a calm and happy home together.',
        ];
        $answers = [
            'smoking' => 'No', 'diet' => 'Non-vegetarian', 'relocate' => 'Depends', 'job_after_marriage' => 'Undecided',
            'religious_practice' => 'Practising', 'hobbies' => 'Reading, travelling, cooking',
        ];

        $profiles = app(ProfileService::class);
        foreach ($people as [$n, $name, $gender, $age, $height, $religion, $marital, $occupation, $detail, $level, $subject, $dist, $status, $verified, $for]) {
            $user = User::create([
                'name' => $name, 'phone' => $this->phone($n), 'password' => Hash::make(Str::random(40)),
                'type' => 2, 'status' => true, 'is_verified' => false, 'phone_verified_at' => now(),
            ]);
            $profile = $profiles->createDraft($user, [
                'display_name' => $name, 'created_for' => $for, 'gender' => $gender,
                'birth_date' => now()->subYears($age)->subDays(40 + $n * 9)->toDateString(),
                'height_cm' => $height, 'weight_kg' => $gender === 'female' ? 50 + $n % 8 : 65 + $n % 10,
                'blood_group' => ['A+', 'B+', 'O+', 'AB+', 'O-'][$n % 5], 'religion_id' => $rel($religion),
                'marital_status' => $marital, 'children_count' => $marital === 'never_married' ? null : ($n % 2),
                'occupation_id' => $occ($occupation), 'occupation_detail' => $detail,
                'income_range_id' => DB::table('mat_income_ranges')->orderBy('sort_order')->skip($n % 4)->value('id'),
                'family_type' => $n % 3 ? 'nuclear' : 'joint', 'family_economic_status' => ['middle', 'upper_middle', 'lower_middle'][$n % 3],
                'about' => $abouts[$gender],
            ]);

            $place = ['country_id' => $bd, 'location_id' => $district($dist), 'address_line' => null, 'residency_status' => null];
            if ($n === 12) {
                $uae = Country::where('iso2', 'AE')->value('id');
                $present = $uae ? ['country_id' => $uae, 'location_id' => null, 'address_line' => null, 'residency_status' => 'work_permit'] : $place;
                $profiles->updateSection($profile, 'addresses', ['present' => $present, 'permanent' => $place]);
            } elseif ($status !== 'draft') {
                $profiles->updateSection($profile, 'addresses', ['present' => $place, 'permanent' => $place]);
            }

            $profiles->updateSection($profile, 'educations', ['items' => array_values(array_filter([
                ['education_level_id' => $edu('SSC'), 'subject' => 'Science', 'institution' => "{$dist} Government High School", 'passing_year' => now()->year - $age + 16, 'result' => 'GPA 5.00'],
                $level !== 'HSC' ? ['education_level_id' => $edu(explode(' ', $level)[0]), 'subject' => $subject, 'institution' => "{$dist} University College", 'passing_year' => now()->year - $age + 23, 'result' => 'CGPA 3.4'] : null,
            ]))]);
            $profiles->updateSection($profile, 'family', ['items' => [
                ['relation' => 'father', 'occupation_id' => $occ($n % 2 ? 'Business' : 'Government job'), 'occupation_detail' => $n % 2 ? 'Wholesale business' : 'Retired officer', 'is_alive' => $n !== 10],
                ['relation' => 'mother', 'occupation_id' => $occ('Homemaker'), 'is_alive' => true],
                ['relation' => $n % 2 ? 'sister' : 'brother', 'occupation_id' => $occ('Student'), 'marital_status' => 'never_married', 'is_alive' => true],
            ]]);
            if ($status !== 'draft') {
                $profiles->updateSection($profile, 'answers', ['answers' => $answers + ['diet' => $religion === 'Hinduism' ? 'Vegetarian' : 'Non-vegetarian']]);
                $profiles->updateSection($profile, 'contact', [
                    'phone' => $this->phone($n), 'email' => null,
                    'guardian_name' => $for === 'self' ? null : 'Guardian of '.explode(' ', $name)[0], 'guardian_relation' => $for === 'self' ? null : 'Father',
                    'guardian_phone' => $for === 'self' ? null : $this->phone(50 + $n), 'show_guardian_instead' => $for !== 'self',
                ]);
            }
            $profiles->updateSection($profile, 'preference', [
                'age_min' => $gender === 'female' ? $age : max(18, $age - 8), 'age_max' => $gender === 'female' ? $age + 8 : $age,
                'religion_ids' => [$rel($religion)], 'marital_statuses' => ['never_married'], 'note' => 'Educated and from a good family.',
            ]);

            $this->photos($profile, $user, $n, $status);

            $profile->forceFill(array_filter([
                'status' => $status,
                'submitted_at' => $status === 'draft' ? null : now()->subDays(20 - $n),
                'approved_at' => $status === 'active' ? now()->subDays(18 - $n) : null,
                'approved_by' => $status === 'active' ? $this->admin->id : null,
                'verified_at' => $verified ? now()->subDays(10) : null,
                'rejection_reason' => $status === 'rejected' ? 'The photo is not clear. Please upload a clear, recent photo of yourself.' : null,
                'last_active_at' => now()->subHours($n * 5),
                'photo_visibility' => $n === 3 ? 'accepted' : ($n === 7 ? 'members' : 'all'),
            ], fn ($v) => $v !== null))->save();
            $profiles->refreshCompleteness($profile);

            $this->p[$n] = $profile->fresh();
        }

        // An approved member who edited their biodata: the change waits in the revision queue.
        $profiles->updateSection($this->p[4], 'basic', [
            'display_name' => 'Mahmudul Hasan', 'created_for' => 'son', 'birth_date' => $this->p[4]->birth_date->toDateString(),
            'height_cm' => 172, 'religion_id' => $this->p[4]->religion_id, 'marital_status' => 'never_married',
            'occupation_id' => $occ('Banker'), 'occupation_detail' => 'Principal officer (promoted)', 'about' => $this->p[4]->about,
        ]);
    }

    /** Generated silhouette images (no real faces). Members 13 and 14 have photos waiting for review. */
    private function photos(Profile $profile, User $user, int $n, string $status): void
    {
        if ($n === 16) {
            return;
        }
        $media = app(MediaService::class);
        $count = $n <= 4 ? 2 : 1;
        for ($i = 0; $i < $count; $i++) {
            $file = $this->avatar($profile, $n + $i * 7);
            $stored = $media->storeImage($file, 'profile-photo', 'public', $profile, $user);
            $profile->photos()->create([
                'media_id' => $stored->id, 'is_primary' => $i === 0, 'sort_order' => $i,
                'status' => in_array($status, ['pending', 'rejected'], true) ? ($status === 'rejected' ? 'rejected' : 'pending') : 'approved',
                'rejection_reason' => $status === 'rejected' ? 'Photo is blurred.' : null,
                'reviewed_by' => $status === 'active' ? $this->admin->id : null,
                'reviewed_at' => $status === 'active' ? now()->subDays(15) : null,
            ]);
            @unlink($file->getRealPath());
        }
    }

    /** Cartoon portrait for a demo profile (see DemoAvatar). */
    private function avatar(Profile $profile, int $seed): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'matdemo').'.png';
        $style = DemoAvatar::styleFor($profile->gender->value, (string) $profile->religion?->name, $seed);
        DemoAvatar::render($profile->gender->value, $style, $seed, $path);

        return new UploadedFile($path, 'photo.png', 'image/png', null, true);
    }

    /** Redraw the stored photo files of demo members in place (same paths, same format). */
    private function refreshPhotos(): void
    {
        $profiles = Profile::with(['photos.media', 'religion'])
            ->whereHas('user', fn ($q) => $q->where('phone', 'like', self::PHONE_PREFIX.'%'))->get();

        foreach ($profiles as $profile) {
            $n = (int) substr((string) $profile->user->phone, -2);
            foreach ($profile->photos->values() as $i => $photo) {
                $media = $photo->media;
                if (! $media) {
                    continue;
                }
                $disk = Storage::disk($media->disk);
                $ext = strtolower(pathinfo($media->path, PATHINFO_EXTENSION));
                $tmp = tempnam(sys_get_temp_dir(), 'matdemo');
                $seed = $n + $i * 7;
                DemoAvatar::render($profile->gender->value, DemoAvatar::styleFor($profile->gender->value, (string) $profile->religion?->name, $seed), $seed, $tmp, $ext ?: 'png');
                $disk->put($media->path, file_get_contents($tmp));
                @unlink($tmp);
            }
        }
    }

    private function silhouette(string $gender, int $seed): UploadedFile
    {
        $palettes = $gender === 'female'
            ? [[255, 228, 230], [252, 231, 243], [254, 226, 226], [250, 232, 255]]
            : [[228, 228, 231], [224, 231, 255], [220, 252, 231], [254, 243, 199]];
        [$r, $g, $b] = $palettes[$seed % count($palettes)];

        $w = 600;
        $h = 750;
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));
        $shape = imagecolorallocate($img, (int) ($r * 0.72), (int) ($g * 0.72), (int) ($b * 0.72));
        imagefilledellipse($img, $w / 2, 300, 230, 260, $shape);               // head
        if ($gender === 'female') {
            imagefilledellipse($img, $w / 2, 270, 290, 300, $shape);           // headscarf / hair outline
        }
        imagefilledellipse($img, $w / 2, $h + 120, 560, 620, $shape);          // shoulders

        $path = tempnam(sys_get_temp_dir(), 'matdemo').'.png';
        imagepng($img, $path);
        imagedestroy($img);

        return new UploadedFile($path, 'photo.png', 'image/png', null, true);
    }

    // ── Plans ──────────────────────────────────────────────────

    private function plans(): void
    {
        $subs = app(SubscriptionService::class);
        $plan = fn (string $code) => Plan::where('code', $code)->first();
        foreach ([1 => 'premium', 2 => 'standard', 3 => 'standard', 7 => 'basic', 8 => 'basic', 9 => 'basic'] as $n => $code) {
            if ($p = $plan($code)) {
                $subs->grant($this->p[$n]->user, $p, $this->admin);
            }
        }
    }

    // ── Interests, contact requests, chat, lists, reports ─────

    private function activity(): void
    {
        $x = app(InteractionService::class);
        $chat = app(ChatService::class);
        $p = $this->p;

        // [from, to, message, response: accept|decline|null]
        $interests = [
            [2, 1, 'Assalamu alaikum. My family liked your biodata. Would you be open to talking?', 'accept'],
            [4, 3, 'We are from Chattogram as well. Hope to hear from your family.', 'accept'],
            [8, 7, 'Namaskar. Your profile matches what my family is looking for.', 'accept'],
            [6, 1, null, 'decline'],
            [1, 12, 'My parents would like to know more about your family.', null],
            [10, 9, 'I lost my wife two years ago. I am looking for a sincere companion.', null],
            [12, 5, null, null],
            [2, 3, 'Hello, I liked your profile.', null],
            [6, 11, null, null],
        ];
        foreach ($interests as [$from, $to, $msg, $response]) {
            $interest = $x->sendInterest($p[$from], $p[$to], $msg);
            if ($response) {
                $x->respondToInterest($p[$to], $interest, $response === 'accept');
            }
        }
        Interest::query()->update(['created_at' => DB::raw('DATE_SUB(NOW(), INTERVAL id HOUR)')]);

        // Contact requests: approved by owner, pending, declined
        $x->decideContactRequest($x->requestContact($p[2], $p[1]), true, 'owner', $p[1]->user_id);
        $x->requestContact($p[1], $p[2]);
        $x->requestContact($p[3], $p[4]);
        $x->decideContactRequest($x->requestContact($p[9], $p[10]), false, 'owner', $p[10]->user_id);
        $x->requestContact($p[7], $p[8]);

        // Chats between connected members
        $thread = [
            [2, 1, 'Assalamu alaikum. Thank you for accepting.'],
            [1, 2, 'Walaikum assalam. My father would like to speak with your family first.'],
            [2, 1, 'Of course. My mother will call this weekend, if that suits you.'],
            [1, 2, 'That is fine. Please call after Asr.'],
            [8, 7, 'Thank you for accepting. Where in Sylhet does your family live?'],
            [7, 8, 'Near Zindabazar. Your family is in Khulna, right?'],
        ];
        foreach ($thread as [$from, $to, $body]) {
            $chat->send($p[$from], $p[$to], $body);
        }
        DB::table('mat_messages')->whereNull('read_at')->where('sender_profile_id', $p[2]->id)->update(['read_at' => now()]);

        foreach ([[1, 2], [1, 12], [1, 8], [3, 4], [5, 2], [9, 10]] as [$me, $target]) {
            $x->shortlist($p[$me], $p[$target], true);
        }
        foreach ([[1, 6], [3, 2], [5, 12], [7, 8], [9, 10], [11, 2], [2, 1], [2, 3]] as $i => [$viewer, $viewed]) {
            ProfileView::insertOrIgnore(['viewer_profile_id' => $p[$viewer]->id, 'viewed_profile_id' => $p[$viewed]->id, 'viewed_on' => now()->subDays($i % 4)->toDateString()]);
        }

        $reason = fn (string $name) => ReportReason::where('name', $name)->value('id');
        $x->report($p[5], $p[6], $reason('Asking for money'), 'He asked me to send bKash money for a "visa fee" after two messages.');
        $x->report($p[11], $p[6], $reason('Wrong information'), 'The age in the profile does not match what he told us.');
        $x->block($p[11], $p[6], true);

        SavedSearch::create(['profile_id' => $p[1]->id, 'name' => 'Dhaka, 28–34, engineers', 'filters' => ['age_min' => 28, 'age_max' => 34, 'occupation_ids' => [Occupation::where('name', 'Engineer')->value('id')]], 'alert_enabled' => true]);

        SuccessStory::create([
            'profile_id' => $p[4]->id, 'partner_profile_id' => $p[3]->id, 'title' => 'Two families from Chattogram',
            'story' => "Our families connected here in the spring. After a few calls between our parents we met at a relative's home, and the rest went naturally. Thank you to the team for checking every profile so carefully.",
            'consent_given' => true, 'status' => 'published', 'reviewed_by' => $this->admin->id, 'published_at' => now()->subDays(3),
        ]);
        SuccessStory::create([
            'profile_id' => $p[8]->id, 'title' => 'Found each other across two cities',
            'story' => 'We were in Khulna and Sylhet and would never have met otherwise. Our families spoke for a month before we met. We are getting married this winter.',
            'consent_given' => true, 'status' => 'pending',
        ]);
    }

    // ── Payments (verification queue) ─────────────────────────

    private function payments(): void
    {
        $method = PaymentMethod::where('key', 'bkash')->first();
        $plans = Plan::whereIn('code', ['basic', 'standard', 'premium'])->get()->keyBy('code');
        if (! $method || $plans->isEmpty()) {
            return;
        }

        // The live config keeps payment methods inactive with no number until an admin sets them.
        // Switch bKash on only while the demo payments are created, then put it back exactly as it was.
        $original = $method->only(['is_active', 'account_number']);
        $method->forceFill(['is_active' => true, 'account_number' => $original['account_number'] ?: '01XXXXXXXXX'])->save();

        try {
            $svc = app(ManualPaymentService::class);
            $shot = fn (int $seed) => $this->silhouette('male', $seed); // stand-in for a receipt screenshot

            $approved = $svc->submit($this->p[5]->user, $plans['basic'], $method, $this->phone(5), 'DEMO7A1K9Q2', $shot(1));
            $svc->approve($approved, $this->admin, 'Matched in bKash statement.');

            $svc->submit($this->p[6]->user, $plans['standard'], $method, $this->phone(6), 'DEMO8B2L0R3', $shot(2));
            $svc->submit($this->p[11]->user, $plans['basic'], $method, '01399999999', 'DEMO9C3M1S4', $shot(3));
            $svc->submit($this->p[10]->user, $plans['premium'], $method, $this->phone(10), 'DEMO0D4N2T5', $shot(3)); // same image as above → duplicate warning

            $rejected = $svc->submit($this->p[12]->user, $plans['basic'], $method, $this->phone(12), 'DEMO1E5P3U6', $shot(4));
            $svc->reject($rejected, $this->admin, 'Transaction ID was not found in our bKash statement.');
        } finally {
            $method->forceFill($original)->save();
        }
    }

    // ── Staff side: verification queue, consultant, appointments, leads ─

    private function staffSide(): void
    {
        $media = app(MediaService::class);
        foreach ([5, 9] as $n) {
            $profile = $this->p[$n];
            Verification::create([
                'profile_id' => $profile->id, 'nid_number' => '19900000000'.str_pad((string) $n, 6, '0', STR_PAD_LEFT),
                'nid_front_media_id' => $media->storeImage($this->silhouette('male', 20 + $n), 'nid', 'private', $profile, $profile->user)->id,
                'selfie_media_id' => $media->storeImage($this->silhouette($profile->gender->value, 30 + $n), 'nid', 'private', $profile, $profile->user)->id,
                'status' => 'pending',
            ]);
        }

        $consultant = Consultant::firstOrCreate(['user_id' => $this->admin->id], ['branch' => 'Dhaka (Dhanmondi)', 'bio' => 'Senior matchmaking consultant.', 'is_active' => true]);
        if ($consultant->wasRecentlyCreated) {
            foreach ([0, 1, 2, 3, 4] as $day) {
                $consultant->schedules()->create(['weekday' => $day, 'start_time' => '10:00', 'end_time' => '18:00']);
            }
        }
        $next = now()->addDays(2)->setTime(11, 0);
        Appointment::create(['user_id' => $this->p[10]->user_id, 'profile_id' => $this->p[10]->id, 'consultant_id' => $consultant->id, 'start_at' => $next, 'end_at' => $next->copy()->addMinutes(45), 'mode' => 'offline', 'branch' => 'Dhaka (Dhanmondi)', 'status' => 'confirmed', 'notes' => 'Family wants help shortlisting widowed/divorced profiles.']);
        $later = now()->addDays(4)->setTime(15, 30);
        Appointment::create(['user_id' => $this->p[12]->user_id, 'profile_id' => $this->p[12]->id, 'consultant_id' => $consultant->id, 'start_at' => $later, 'end_at' => $later->copy()->addMinutes(30), 'mode' => 'online', 'status' => 'requested', 'notes' => 'Calling from Dubai; prefers evening Bangladesh time.']);

        foreach ([
            ['Abdul Karim (father)', 'new', 'Facebook ad', 'premium', 'Looking for a doctor bride for his son.'],
            ['Shirin Akter', 'contacted', 'Walk-in', 'assisted service', 'Asked about the assisted service package. Will visit on Saturday.'],
            ['Habibur Rahman', 'converted', 'Phone call', 'standard', 'Bought Standard after a call.'],
            ['Kamrun Nahar (mother)', 'lost', 'Website form', 'basic', 'Chose another service.'],
        ] as $i => [$name, $status, $source, $interest, $notes]) {
            Lead::create(['name' => $name, 'phone' => $this->phone(80 + $i), 'source' => $source, 'interest' => $interest, 'status' => $status, 'assigned_to' => $this->admin->id, 'notes' => $notes]);
        }
    }

    private function phone(int $n): string
    {
        return self::PHONE_PREFIX.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }
}
