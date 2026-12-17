<?php

namespace App\Modules\Matrimony\Database\seeders;

use App\Core\Billing\Plan;
use App\Core\Billing\SubscriptionService;
use App\Core\Locations\Country;
use App\Core\Media\MediaService;
use App\Core\Sites\SiteContext;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Modules\Matrimony\Models\EducationLevel;
use App\Modules\Matrimony\Models\Occupation;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\Religion;
use App\Modules\Matrimony\Models\Verification;
use App\Modules\Matrimony\Services\InteractionService;
use App\Modules\Matrimony\Services\ProfileService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Extra demo members with realistic photos, for showing the matrimony site to clients.
 * Development only: refuses to run in production. Runs once (skips when member 01300000101 exists).
 *
 * The faces in database/demo/faces are AI-generated (thispersondoesnotexist.com): no real person is shown.
 * That folder is git-ignored: copy it by hand to another machine before running this seeder.
 * NID cards are drawn here and stamped "DEMO / SPECIMEN"; names, numbers and phones are fictitious
 * (+8801300000101 – 118).
 *
 * Fills the staff queues: photos waiting / rejected, NID checks pending / approved / rejected.
 *
 * Run: php artisan db:seed --class="App\Modules\Matrimony\Database\seeders\MatrimonyShowcaseSeeder"
 */
class MatrimonyShowcaseSeeder extends Seeder
{
    private const PHONE_PREFIX = '+8801300000';

    private const FONT = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';

    private const FONT_BOLD = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';

    private User $admin;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('MatrimonyShowcaseSeeder skipped: never runs in production.');

            return;
        }
        if (! is_dir(database_path('demo/faces'))) {
            $this->command?->warn('MatrimonyShowcaseSeeder skipped: database/demo/faces is missing (not in git). Copy the demo faces folder from the original machine first.');

            return;
        }
        app(SiteContext::class)->set('matrimony');

        if (User::where('phone', $this->phone(101))->exists()) {
            $this->redrawNidCards();
            $this->command?->info('Showcase members already exist (01300000101–118): only their NID cards were redrawn.');

            return;
        }
        $admin = User::where('type', 1)->where('role_id', Role::SUPER_ADMIN_ID)->first();
        if (! $admin) {
            $this->command?->warn('No super admin found. Run AdminUserSeeder first.');

            return;
        }
        $this->admin = $admin;

        $created = DB::transaction(fn () => $this->members());
        $this->command?->info('Showcase: '.count($created).' members added. Log in with 01300000101–118; OTP is in storage/logs/laravel.log.');
    }

    /** @return array<int, Profile> */
    private function members(): array
    {
        $people = $this->people();

        $edu = fn (string $starts) => EducationLevel::where('name', 'like', $starts.'%')->value('id');
        $occ = fn (string $name) => Occupation::where('name', $name)->value('id');
        $rel = fn (string $name) => Religion::where('name', $name)->value('id');
        $district = fn (string $name) => Location::where('type', 'district')->where('name', $name)->value('id');
        $bd = Country::where('iso2', 'BD')->value('id');
        $profiles = app(ProfileService::class);

        $abouts = [
            'female' => [
                'I grew up in a close, practising family and value honesty and respect above everything. I enjoy reading, cooking and travelling with family. I would like a kind, educated partner who supports my career.',
                'Calm, family-oriented and hard-working. My parents and I are looking for a well-mannered partner from a good family. I like gardening, books and long walks.',
            ],
            'male' => [
                'I am settled in my career and close to my parents and siblings. I believe in mutual respect and sharing responsibilities at home. Looking for an educated, understanding life partner.',
                'Simple, honest and religious-minded. I enjoy football, travelling and spending time with family. My family would like a caring bride who values both faith and education.',
            ],
        ];
        $hobbies = ['Reading, cooking', 'Travelling, photography', 'Gardening, music', 'Cricket, travelling', 'Painting, reading'];

        $made = [];
        foreach ($people as [$n, $face, $name, $gender, $age, $height, $religion, $marital, $occupation, $detail, $level, $subject, $dist, $status, $photo, $nid, $for]) {
            $user = User::create([
                'name' => $name, 'phone' => $this->phone($n), 'password' => Hash::make(Str::random(40)),
                'type' => 2, 'status' => true, 'is_verified' => false, 'phone_verified_at' => now(),
            ]);
            $profile = $profiles->createDraft($user, [
                'display_name' => $name, 'created_for' => $for, 'gender' => $gender,
                'birth_date' => now()->subYears($age)->subDays(30 + $n % 300)->toDateString(),
                'height_cm' => $height, 'weight_kg' => $gender === 'female' ? 48 + $n % 9 : 64 + $n % 12,
                'blood_group' => ['A+', 'B+', 'O+', 'AB+', 'O-', 'A-'][$n % 6], 'religion_id' => $rel($religion),
                'marital_status' => $marital, 'children_count' => $marital === 'never_married' ? null : $n % 2,
                'occupation_id' => $occ($occupation), 'occupation_detail' => $detail,
                'income_range_id' => DB::table('mat_income_ranges')->orderBy('sort_order')->skip(1 + $n % 3)->value('id'),
                'family_type' => $n % 3 ? 'nuclear' : 'joint', 'family_economic_status' => ['middle', 'upper_middle', 'lower_middle'][$n % 3],
                'about' => $abouts[$gender][$n % 2],
            ]);

            $place = ['country_id' => $bd, 'location_id' => $district($dist), 'address_line' => null, 'residency_status' => 'citizen'];
            $profiles->updateSection($profile, 'addresses', ['present' => $place, 'permanent' => $place]);
            $profiles->updateSection($profile, 'educations', ['items' => array_values(array_filter([
                ['education_level_id' => $edu('SSC'), 'subject' => 'Science', 'institution' => "{$dist} Zilla School", 'passing_year' => now()->year - $age + 16, 'result' => 'GPA 5.00'],
                ['education_level_id' => $edu('HSC'), 'subject' => 'Science', 'institution' => "{$dist} Government College", 'passing_year' => now()->year - $age + 18, 'result' => 'GPA 5.00'],
                ['education_level_id' => $edu(explode(' ', $level)[0]), 'subject' => $subject, 'institution' => $this->university($dist), 'passing_year' => now()->year - $age + 23, 'result' => 'CGPA '.(3.3 + ($n % 6) / 10)],
            ]))]);
            $profiles->updateSection($profile, 'family', ['items' => [
                ['relation' => 'father', 'occupation_id' => $occ($n % 2 ? 'Business' : 'Government job'), 'occupation_detail' => $n % 2 ? 'Family business' : 'Retired government officer', 'is_alive' => $n % 7 !== 0],
                ['relation' => 'mother', 'occupation_id' => $occ($n % 4 ? 'Homemaker' : 'Teacher'), 'is_alive' => true],
                ['relation' => $n % 2 ? 'brother' : 'sister', 'occupation_id' => $occ($n % 3 ? 'Student' : 'Private job'), 'marital_status' => $n % 3 ? 'never_married' : 'married', 'is_alive' => true],
            ]]);
            $profiles->updateSection($profile, 'answers', ['answers' => [
                'smoking' => 'No', 'diet' => $religion === 'Hinduism' ? 'Vegetarian' : 'Non-vegetarian',
                'relocate' => ['Yes', 'Depends', 'No'][$n % 3], 'job_after_marriage' => $gender === 'female' ? ['Yes', 'Undecided'][$n % 2] : 'Yes',
                'religious_practice' => 'Practising', 'hobbies' => $hobbies[$n % count($hobbies)],
            ]]);
            $profiles->updateSection($profile, 'contact', [
                'phone' => $this->phone($n), 'email' => null,
                'guardian_name' => $for === 'self' ? null : 'Guardian of '.explode(' ', $name)[0], 'guardian_relation' => $for === 'self' ? null : 'Father',
                'guardian_phone' => $for === 'self' ? null : $this->phone($n + 100), 'show_guardian_instead' => $for !== 'self',
            ]);
            $profiles->updateSection($profile, 'preference', [
                'age_min' => $gender === 'female' ? $age : max(18, $age - 8), 'age_max' => $gender === 'female' ? $age + 8 : $age,
                'height_min_cm' => $gender === 'female' ? $height + 5 : 150, 'height_max_cm' => $gender === 'female' ? 190 : $height,
                'religion_ids' => [$rel($religion)], 'marital_statuses' => $marital === 'never_married' ? ['never_married'] : ['never_married', 'divorced', 'widowed'],
                'note' => $gender === 'female' ? 'Educated, well-mannered and respectful to family.' : 'Educated, caring and from a good family.',
            ]);

            $this->photo($profile, $user, $face, $photo);

            $profile->forceFill(array_filter([
                'status' => $status,
                'submitted_at' => now()->subDays(140 - $n),
                'approved_at' => $status === 'active' ? now()->subDays(138 - $n) : null,
                'approved_by' => $status === 'active' ? $this->admin->id : null,
                'last_active_at' => now()->subHours(($n - 100) * 3),
                'photo_visibility' => 'all',
            ], fn ($v) => $v !== null))->save();

            $this->verification($profile, $face, $nid, $n);
            $profiles->refreshCompleteness($profile);
            $made[$n] = $profile->fresh();
        }

        $this->extras($made);

        return $made;
    }

    /** @return array<int, array> */
    private function people(): array
    {
        // [n, face, name, gender, age, height, religion, marital, occupation, detail, education, subject, district, profile, photo, nid, for]
        // photo: approved | pending | rejected   nid: approved | pending | rejected:<note> | none
        return [
            [101, 'f05', 'Afsana Mim', 'female', 25, 158, 'Islam', 'never_married', 'Engineer', 'Software engineer, Brain Station', "Bachelor's", 'CSE', 'Dhaka', 'active', 'approved', 'approved', 'self'],
            [102, 'f07', 'Shathi Rani Dey', 'female', 27, 155, 'Hinduism', 'never_married', 'Doctor', 'Medical officer, Khulna Medical', 'MBBS', 'Medicine', 'Khulna', 'active', 'approved', 'pending', 'daughter'],
            [103, 'f09', 'Lamia Chowdhury', 'female', 23, 160, 'Islam', 'never_married', 'Student', 'Final year, SUST', "Bachelor's", 'Economics', 'Sylhet', 'active', 'pending', 'none', 'daughter'],
            [104, 'f16', 'Nabila Haque', 'female', 26, 162, 'Islam', 'never_married', 'Banker', 'Officer, Islami Bank', "Master's", 'Finance', 'Chattogram', 'active', 'approved', 'approved', 'self'],
            [105, 'f32', 'Sumaiya Akter', 'female', 24, 154, 'Islam', 'never_married', 'Teacher', 'Assistant teacher', "Bachelor's", 'Bangla', 'Rajshahi', 'pending', 'pending', 'pending', 'self'],
            [106, 'f38', 'Tahmina Yasmin', 'female', 29, 163, 'Islam', 'never_married', 'Doctor', 'Dental surgeon', 'MBBS', 'Dentistry', 'Dhaka', 'active', 'approved', 'approved', 'self'],
            [107, 'f04', 'Rehana Parvin', 'female', 34, 157, 'Islam', 'divorced', 'Business', 'Boutique owner', "Master's", 'Management', 'Cumilla', 'active', 'approved', 'rejected:The NID photo is blurred and the number cannot be read. Please upload a clear photo of both sides.', 'self'],
            [108, 'f15', 'Shirin Sultana', 'female', 36, 156, 'Islam', 'widowed', 'Private job', 'Admin manager', "Master's", 'Sociology', 'Gazipur', 'active', 'approved', 'none', 'self'],
            [109, 'f01', 'Moumita Roy', 'female', 28, 159, 'Hinduism', 'never_married', 'Private job', 'Graphic designer', "Bachelor's", 'Fine arts', 'Dhaka', 'active', 'rejected', 'none', 'self'],
            [110, 'f17', 'Rafiul Islam', 'male', 30, 174, 'Islam', 'never_married', 'Engineer', 'Senior software engineer', "Master's", 'CSE', 'Dhaka', 'active', 'approved', 'approved', 'self'],
            [111, 'f24', 'Tanzim Hossain', 'male', 32, 177, 'Islam', 'never_married', 'Business', 'Import business', "Bachelor's", 'BBA', 'Chattogram', 'active', 'approved', 'pending', 'son'],
            [112, 'f28', 'Ashraful Alam', 'male', 31, 170, 'Islam', 'never_married', 'Government job', 'Assistant commissioner', "Master's", 'Public administration', 'Sylhet', 'active', 'approved', 'none', 'son'],
            [113, 'f29', 'Fahim Rahman', 'male', 29, 176, 'Islam', 'never_married', 'Doctor', 'Resident, Dhaka Medical', 'MBBS', 'Medicine', 'Dhaka', 'active', 'approved', 'approved', 'self'],
            [114, 'f33', 'Zahid Hasan', 'male', 28, 172, 'Islam', 'never_married', 'Engineer', 'Civil engineer', "Bachelor's", 'Civil engineering', 'Rajshahi', 'active', 'pending', 'none', 'self'],
            [115, 'f37', 'Mehedi Hasan', 'male', 27, 169, 'Islam', 'never_married', 'Teacher', 'Lecturer, government college', "Master's", 'Mathematics', 'Khulna', 'pending', 'pending', 'pending', 'self'],
            [116, 'f06', 'Sourav Das', 'male', 33, 175, 'Hinduism', 'never_married', 'Banker', 'Senior officer, Sonali Bank', "Master's", 'Finance', 'Dhaka', 'active', 'approved', 'approved', 'brother'],
            [117, 'f08', 'Kamrul Hasan', 'male', 38, 173, 'Islam', 'divorced', 'Business', 'Electronics shop owner', "Bachelor's", 'Accounting', 'Bogura', 'active', 'approved', 'rejected:The selfie does not match the NID photo. Please take a new selfie in good light.', 'self'],
            [118, 'f21', 'Nafis Ahmed', 'male', 26, 178, 'Islam', 'never_married', 'Freelancer', 'Full-stack developer (Upwork)', "Bachelor's", 'CSE', 'Narayanganj', 'active', 'approved', 'none', 'self'],
        ];
    }

    private function photo(Profile $profile, User $user, string $face, string $status): void
    {
        $stored = app(MediaService::class)->storeImage($this->face($face), 'profile-photo', 'public', $profile, $user);
        $profile->photos()->create([
            'media_id' => $stored->id, 'is_primary' => true, 'sort_order' => 0, 'status' => $status,
            'rejection_reason' => $status === 'rejected' ? 'Please upload a recent, front-facing photo of yourself only.' : null,
            'reviewed_by' => $status === 'pending' ? null : $this->admin->id,
            'reviewed_at' => $status === 'pending' ? null : now()->subDays(5),
        ]);
    }

    /** NID front/back drawn as a "DEMO / SPECIMEN" card plus a selfie, in private storage like a real upload. */
    private function verification(Profile $profile, string $face, string $nid, int $n): void
    {
        if ($nid === 'none') {
            return;
        }
        [$status, $note] = array_pad(explode(':', $nid, 2), 2, null);
        $number = '99'.str_pad((string) (73100000 + $n * 137), 8, '0', STR_PAD_LEFT);
        $media = app(MediaService::class);
        $store = fn (UploadedFile $f) => $media->storeImage($f, 'nid', 'private', $profile, $profile->user)->id;

        Verification::create([
            'profile_id' => $profile->id, 'nid_number' => $number,
            'nid_front_media_id' => $store($this->nidCard($profile, $face, $number, 'front', blurred: $n === 107)),
            'nid_back_media_id' => $store($this->nidCard($profile, $face, $number, 'back', blurred: $n === 107)),
            'selfie_media_id' => $store($this->face($face.'-selfie')),
            'status' => $status, 'note' => $note,
            'reviewed_by' => $status === 'pending' ? null : $this->admin->id,
            'reviewed_at' => $status === 'pending' ? null : now()->subDays(3),
        ]);
        if ($status === 'approved') {
            $profile->forceFill(['verified_at' => now()->subDays(3)])->save();
        }
    }

    /** Draw the stored NID images of showcase members again, in place (same files). */
    private function redrawNidCards(): void
    {
        $faces = [];
        foreach ($this->people() as $row) {
            $faces[$row[0]] = $row[1];
        }
        $verifications = Verification::with(['profile.user', 'nidFront', 'nidBack'])
            ->whereHas('profile.user', fn ($q) => $q->whereIn('phone', array_map(fn ($n) => $this->phone($n), array_keys($faces))))->get();
        foreach ($verifications as $v) {
            $n = (int) substr((string) $v->profile->user->phone, -3);
            foreach (['front' => $v->nidFront, 'back' => $v->nidBack] as $side => $media) {
                if ($media) {
                    $file = $this->nidCard($v->profile, $faces[$n], (string) $v->nid_number, $side, blurred: $n === 107);
                    Storage::disk($media->disk)->put($media->path, file_get_contents($file->getRealPath()));
                    @unlink($file->getRealPath());
                }
            }
        }
    }

    /** A few plans, interests and shortlists, so these members look used. */
    private function extras(array $p): void
    {
        $subs = app(SubscriptionService::class);
        foreach ([101 => 'premium', 110 => 'premium', 104 => 'standard', 113 => 'standard', 116 => 'basic'] as $n => $code) {
            if ($plan = Plan::where('code', $code)->first()) {
                $subs->grant($p[$n]->user, $plan, $this->admin);
            }
        }

        $x = app(InteractionService::class);
        foreach ([
            [110, 101, 'Assalamu alaikum. My family liked your biodata very much.', true],
            [113, 106, 'We are both doctors in Dhaka. Would your family like to talk?', true],
            [116, 102, 'Namaskar. My family would like to know more about you.', null],
            [111, 104, 'We are from Chattogram too. Hope to hear from your family.', null],
            [101, 113, null, null],
            [118, 109, null, false],
        ] as [$from, $to, $message, $accept]) {
            $interest = $x->sendInterest($p[$from], $p[$to], $message);
            if ($accept !== null) {
                $x->respondToInterest($p[$to], $interest, $accept);
            }
        }
        foreach ([[101, 110], [101, 113], [106, 113], [110, 104], [113, 101]] as [$me, $target]) {
            $x->shortlist($p[$me], $p[$target], true);
        }
    }

    private function face(string $file): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'matshow').'.jpg';
        copy(database_path("demo/faces/{$file}.jpg"), $tmp);

        return new UploadedFile($tmp, 'photo.jpg', 'image/jpeg', null, true);
    }

    private function nidCard(Profile $profile, string $face, string $number, string $side, bool $blurred = false): UploadedFile
    {
        $w = 856;
        $h = 540;
        $img = imagecreatetruecolor($w, $h);
        imageantialias($img, true);
        $c = fn (int $r, int $g, int $b, int $a = 0) => imagecolorallocatealpha($img, $r, $g, $b, $a);

        // soft green background with a light pattern
        for ($y = 0; $y < $h; $y++) {
            imageline($img, 0, $y, $w, $y, $c(232 - (int) ($y / 30), 245 - (int) ($y / 40), 236));
        }
        for ($i = -$h; $i < $w; $i += 18) {
            imageline($img, $i, 0, $i + $h, $h, $c(200, 228, 210, 90));
        }
        imagefilledrectangle($img, 0, 0, $w, 78, $c(0, 106, 78));
        $this->text($img, 'DEMO NATIONAL ID CARD', 26, 30, 50, $c(255, 255, 255), true);
        $this->text($img, 'For software demonstration only', 13, 32, 70, $c(214, 240, 228));

        $ink = $c(20, 33, 27);
        $muted = $c(70, 95, 82);
        $b = $profile->birth_date;
        if ($side === 'front') {
            $photo = imagecreatefromjpeg(database_path("demo/faces/{$face}.jpg"));
            imagecopyresampled($img, $photo, 40, 110, 0, 0, 200, 250, imagesx($photo), imagesy($photo));
            imagedestroy($photo);
            imagerectangle($img, 40, 110, 240, 360, $c(0, 106, 78));
            $rows = [['Name', $profile->display_name], ['Father', 'Md. '.Str::of($profile->display_name)->explode(' ')->last().' (demo)'], ['Date of birth', $b->format('d M Y')], ['ID number', chunk_split($number, 4, ' ')]];
            $y = 140;
            foreach ($rows as [$label, $value]) {
                $this->text($img, $label, 14, 280, $y, $muted);
                $this->text($img, $value, 22, 280, $y + 32, $ink, true);
                $y += 72;
            }
        } else {
            $rows = [['Address', 'House 12, Road 4, '.($profile->presentAddress?->location?->name ?? 'Dhaka')], ['Blood group', (string) $profile->blood_group], ['Place of birth', $profile->presentAddress?->location?->name ?? 'Dhaka'], ['Issue date', now()->subYears(4)->format('d M Y')]];
            $y = 130;
            foreach ($rows as [$label, $value]) {
                $this->text($img, $label, 14, 40, $y, $muted);
                $this->text($img, $value, 20, 40, $y + 30, $ink, true);
                $y += 70;
            }
            for ($x = 40, $i = 0; $x < $w - 40; $x += 3 + ($i++ * 7 + strlen($number)) % 5) {      // fake barcode
                imagefilledrectangle($img, $x, 440, $x + 1 + $i % 3, 500, $ink);
            }
        }

        // big diagonal stamp, so the card can never pass as a real document
        $this->text($img, 'SPECIMEN · NOT VALID', 42, 110, 480, $c(220, 38, 38, 70), true, 22);
        $this->text($img, 'DEMO', 24, $w - 120, 120, $c(220, 38, 38, 40), true);

        if ($blurred) {
            for ($i = 0; $i < 25; $i++) {
                imagefilter($img, IMG_FILTER_GAUSSIAN_BLUR);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'matnid').'.jpg';
        imagejpeg($img, $path, 82);
        imagedestroy($img);

        return new UploadedFile($path, "nid-{$side}.jpg", 'image/jpeg', null, true);
    }

    private function text($img, string $text, int $size, int $x, int $y, int $colour, bool $bold = false, float $angle = 0): void
    {
        $font = $bold ? self::FONT_BOLD : self::FONT;
        if (is_file($font)) {
            imagettftext($img, $size, $angle, $x, $y, $colour, $font, $text);
        } else {
            imagestring($img, 5, $x, $y - 14, $text, $colour);   // fallback when the font is missing
        }
    }

    private function university(string $district): string
    {
        return [
            'Dhaka' => 'University of Dhaka', 'Chattogram' => 'University of Chittagong', 'Sylhet' => 'Shahjalal University of Science and Technology',
            'Rajshahi' => 'University of Rajshahi', 'Khulna' => 'Khulna University', 'Cumilla' => 'Comilla University',
            'Gazipur' => 'National University', 'Bogura' => 'Government Azizul Haque College', 'Narayanganj' => 'Jagannath University',
        ][$district] ?? 'National University';
    }

    private function phone(int $n): string
    {
        return self::PHONE_PREFIX.str_pad((string) $n, 3, '0', STR_PAD_LEFT);
    }
}
