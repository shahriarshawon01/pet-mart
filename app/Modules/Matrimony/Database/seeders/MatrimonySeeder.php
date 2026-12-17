<?php

namespace App\Modules\Matrimony\Database\seeders;

use App\Core\Billing\Feature;
use App\Core\Billing\PaymentMethod;
use App\Core\Billing\Plan;
use App\Core\Sites\SiteContext;
use App\Models\GeneralSetting;
use App\Modules\Matrimony\Models\EducationLevel;
use App\Modules\Matrimony\Models\IncomeRange;
use App\Modules\Matrimony\Models\Occupation;
use App\Modules\Matrimony\Models\Question;
use App\Modules\Matrimony\Models\Religion;
use App\Modules\Matrimony\Models\ReportReason;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Reference data for the matrimony site. Safe to run again: rows are matched by name/key and
 * existing rows are not overwritten (admins may have edited them).
 *
 * Plan prices are PLACEHOLDERS for development. Payment account numbers are left empty on purpose:
 * set the real bKash/Nagad/Rocket numbers in the admin panel before going live.
 */
class MatrimonySeeder extends Seeder
{
    /** Default receiving number for bKash, Nagad and Rocket (given by the owner, 17 Dec 2026). Change it in admin → Plans → Payment methods. */
    public const DEFAULT_PAYMENT_NUMBER = '01641959086';

    public function run(): void
    {
        app(SiteContext::class)->set('matrimony');

        $this->lookups(Religion::class, [
            ['Islam', 'ইসলাম'], ['Hinduism', 'হিন্দু'], ['Christianity', 'খ্রিস্টান'], ['Buddhism', 'বৌদ্ধ'], ['Other', 'অন্যান্য'],
        ]);
        $this->lookups(EducationLevel::class, [
            ['SSC / Dakhil / O Level', 'এসএসসি / দাখিল / ও লেভেল'], ['HSC / Alim / A Level', 'এইচএসসি / আলিম / এ লেভেল'],
            ['Diploma', 'ডিপ্লোমা'], ["Bachelor's / Fazil", 'স্নাতক / ফাজিল'], ["Master's / Kamil", 'স্নাতকোত্তর / কামিল'],
            ['MBBS / BDS', 'এমবিবিএস / বিডিএস'], ['PhD', 'পিএইচডি'], ['Qawmi', 'কওমি'], ['Other', 'অন্যান্য'],
        ]);
        $this->lookups(Occupation::class, [
            ['Student', 'ছাত্র/ছাত্রী'], ['Private job', 'বেসরকারি চাকরি'], ['Government job', 'সরকারি চাকরি'], ['Business', 'ব্যবসা'],
            ['Doctor', 'ডাক্তার'], ['Engineer', 'ইঞ্জিনিয়ার'], ['Teacher', 'শিক্ষক'], ['Banker', 'ব্যাংকার'], ['Lawyer', 'আইনজীবী'],
            ['Armed forces', 'সশস্ত্র বাহিনী'], ['Police', 'পুলিশ'], ['Freelancer', 'ফ্রিল্যান্সার'], ['Living abroad (job)', 'প্রবাসী (চাকরি)'],
            ['Homemaker', 'গৃহিণী'], ['Not working', 'কর্মরত নন'], ['Other', 'অন্যান্য'],
        ]);
        $this->lookups(IncomeRange::class, [
            ['Below 20,000 BDT / month', 'মাসে ২০,০০০ টাকার কম'], ['20,000 – 50,000 BDT / month', 'মাসে ২০,০০০ – ৫০,০০০ টাকা'],
            ['50,000 – 100,000 BDT / month', 'মাসে ৫০,০০০ – ১,০০,০০০ টাকা'], ['Above 100,000 BDT / month', 'মাসে ১,০০,০০০ টাকার বেশি'],
            ['Prefer not to say', 'বলতে চাই না'],
        ]);
        $this->lookups(ReportReason::class, [
            ['Fake profile', 'ভুয়া প্রোফাইল'], ['Wrong information', 'ভুল তথ্য'], ['Already married', 'ইতিমধ্যে বিবাহিত'],
            ['Asking for money', 'টাকা চাইছে'], ['Harassment or abuse', 'হয়রানি বা অসদাচরণ'], ['Inappropriate photo', 'অনুপযুক্ত ছবি'], ['Other', 'অন্যান্য'],
        ]);

        $questions = [
            ['lifestyle', 'smoking', 'Do you smoke?', 'আপনি কি ধূমপান করেন?', 'select', ['No', 'Occasionally', 'Yes']],
            ['lifestyle', 'diet', 'Diet', 'খাদ্যাভ্যাস', 'select', ['Non-vegetarian', 'Vegetarian', 'Other']],
            ['lifestyle', 'relocate', 'Willing to relocate after marriage?', 'বিয়ের পর অন্য জায়গায় যেতে আগ্রহী?', 'select', ['Yes', 'No', 'Depends']],
            ['lifestyle', 'job_after_marriage', 'Plans to work after marriage?', 'বিয়ের পর চাকরি করার পরিকল্পনা?', 'select', ['Yes', 'No', 'Undecided']],
            ['religious', 'religious_practice', 'Religious practice', 'ধর্মীয় অনুশীলন', 'select', ['Very practising', 'Practising', 'Moderate', 'Not practising']],
            ['other', 'hobbies', 'Hobbies and interests', 'শখ ও আগ্রহ', 'textarea', null],
        ];
        foreach ($questions as $i => [$section, $key, $label, $bn, $type, $options]) {
            Question::firstOrCreate(['key' => $key], [
                'section' => $section, 'label' => $label, 'label_bn' => $bn, 'type' => $type, 'options' => $options, 'sort_order' => $i,
            ]);
        }

        $features = [
            'profile_view' => ['Profile views', 'quota', 'Open the full profile of different members'],
            'contact_request' => ['Contact requests', 'quota', 'Ask to see a member\'s contact details'],
            'send_interest' => ['Send interest', 'quota', 'Send an interest to a member'],
            'chat' => ['Chat', 'boolean', 'Message members who accepted your interest'],
            'profile_highlight' => ['Profile highlight', 'boolean', 'Shown first in search results'],
            'view_photos' => ['View photos', 'boolean', 'See other members\' photos without blur'],
        ];
        $featureIds = [];
        $order = 0;
        foreach ($features as $key => [$name, $type, $desc]) {
            $featureIds[$key] = Feature::firstOrCreate(['key' => $key], ['name' => $name, 'type' => $type, 'description' => $desc, 'sort_order' => $order++])->id;
        }

        // [code, name, price, days, public, [feature => quota|true]]
        $plans = [
            ['free', 'Free', 0, null, false, ['send_interest' => 5]],
            ['basic', 'Basic', 499, 30, true, ['profile_view' => 20, 'send_interest' => 30, 'contact_request' => 5, 'chat' => true, 'view_photos' => true]],
            ['standard', 'Standard', 1499, 90, true, ['profile_view' => 60, 'send_interest' => 100, 'contact_request' => 20, 'chat' => true, 'view_photos' => true]],
            ['premium', 'Premium', 2999, 180, true, ['profile_view' => 150, 'send_interest' => null, 'contact_request' => 50, 'chat' => true, 'profile_highlight' => true, 'view_photos' => true]],
            // Top-up pack: adds its views to the current paid plan; no duration of its own.
            ['views_10', '10 extra profile views', 199, null, true, ['profile_view' => 10], 'pack', 'Added to your current plan. Your plan end date does not change.'],
        ];
        foreach ($plans as $i => $row) {
            [$code, $name, $price, $days, $public, $grants] = $row;
            $plan = Plan::firstOrCreate(['code' => $code], [
                'name' => $name, 'price' => $price, 'duration_days' => $days, 'is_public' => $public, 'sort_order' => $i,
                'kind' => $row[6] ?? Plan::KIND_PLAN, 'description' => $row[7] ?? null,
            ]);
            if ($plan->wasRecentlyCreated) {
                foreach ($grants as $key => $quota) {
                    $plan->planFeatures()->create(['feature_id' => $featureIds[$key], 'quota' => $quota === true ? null : $quota]);
                }
            }
        }

        foreach ([['bkash', 'bKash'], ['nagad', 'Nagad'], ['rocket', 'Rocket']] as $i => [$key, $name]) {
            PaymentMethod::firstOrCreate(['key' => $key], [
                'type' => 'manual', 'display_name' => $name, 'account_number' => self::DEFAULT_PAYMENT_NUMBER, 'account_type' => 'personal',
                'instructions' => null, // the app shows the payment steps
                'is_active' => true, 'sort_order' => $i,
            ]);
        }

        $siteId = app(SiteContext::class)->id();
        $templates = [
            ['otp', 'Login code', 'আপনার লগইন কোড {code}। {minutes} মিনিটের মধ্যে ব্যবহার করুন। কাউকে দেবেন না।'],
            ['profile_approved', 'Profile approved', 'আপনার প্রোফাইল ({code}) অনুমোদিত হয়েছে এবং এখন সার্চে দেখা যাচ্ছে।'],
            ['profile_rejected', 'Profile rejected', 'আপনার প্রোফাইল ({code}) অনুমোদিত হয়নি। কারণ: {reason}'],
            ['payment_approved', 'Payment approved', 'আপনার পেমেন্ট ({invoice}) যাচাই হয়েছে। {plan} প্ল্যান চালু হয়েছে, মেয়াদ {ends}।'],
            ['payment_rejected', 'Payment rejected', 'আপনার পেমেন্ট ({invoice}) যাচাই করা যায়নি। কারণ: {reason}'],
            ['interest_received', 'Interest received', '{code} প্রোফাইল থেকে আপনি একটি আগ্রহ পেয়েছেন।'],
            ['contact_request_received', 'Contact request', '{code} প্রোফাইল আপনার যোগাযোগের তথ্য দেখতে চেয়েছে। অ্যাপে গিয়ে অনুমতি দিন বা বাতিল করুন।'],
            ['contact_request_approved', 'Contact request approved', '{code} প্রোফাইলের যোগাযোগের তথ্য এখন আপনার জন্য খোলা।'],
            ['profile_corrected', 'Profile corrected by staff', 'আপনার বায়োডাটা ({code}) আমাদের টিম সংশোধন করেছে। কোনো প্রশ্ন থাকলে আমাদের সাথে যোগাযোগ করুন।'],
            ['plan_expiring', 'Plan expiring', 'আপনার {plan} প্ল্যানের মেয়াদ {days} দিনের মধ্যে শেষ হবে।'],
        ];
        foreach ($templates as [$key, $name, $bn]) {
            DB::table('sms_templates')->insertOrIgnore([
                'site_id' => $siteId, 'key' => $key, 'name' => $name, 'body_bn' => $bn, 'status' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->siteSettings();
    }

    /**
     * Same setting keys as the pet site (GeneralSettingSeeder), with matrimony text, so the admin
     * "General settings" screen works for this site. Existing values are never overwritten.
     */
    private function siteSettings(): void
    {
        $settings = [
            ['general', 'site_name', 'text', 'Site name', 'Matrimonial'],
            ['general', 'site_tagline', 'text', 'Tagline', 'Find a life partner, the respectful way'],
            ['homepage', 'home_hero_banner', 'image', 'Homepage banner image', null],
            ['homepage', 'home_hero_badge', 'text', 'Banner badge text', 'Every profile reviewed by our team'],
            ['homepage', 'home_hero_title', 'text', 'Banner title', 'Find a life partner, the respectful way.'],
            ['homepage', 'home_hero_subtitle', 'textarea', 'Banner subtitle', 'Detailed biodata, NID-verified members, and contact details that are shared only when the other family agrees.'],
            ['contact', 'contact_phone', 'text', 'Support phone', null],
            ['contact', 'contact_email', 'email', 'Support email', null],
            ['social', 'facebook_url', 'url', 'Facebook page URL', null],
            ['social', 'linkedin_url', 'url', 'LinkedIn page URL', null],
            ['social', 'youtube_url', 'url', 'YouTube channel URL', null],
            ['social', 'instagram_url', 'url', 'Instagram page URL', null],
            ['social', 'whatsapp_number', 'text', 'WhatsApp number', null],
            ['footer', 'footer_about', 'textarea', 'Footer: about text', 'Moderated biodata, verified members and contact details shared only with consent.'],
            ['footer', 'footer_help_title', 'text', 'Footer: help section heading', 'Help'],
            ['footer', 'footer_notice_title', 'text', 'Footer: notice box title', 'Stay safe'],
            ['footer', 'footer_notice_text', 'textarea', 'Footer: notice box text', 'Never send money to anyone you meet here. Meet in public places with family.'],
            ['footer', 'footer_copyright', 'text', 'Footer: copyright name', 'Matrimonial'],
        ];

        foreach ($settings as [$group, $key, $type, $label, $default]) {
            $row = GeneralSetting::firstOrNew(['key' => $key]); // site scope = matrimony (set in run())
            if (! $row->exists) {
                $row->value = $default;
            }
            $row->fill(['group' => $group, 'type' => $type, 'display_name' => $label, 'is_public' => true])->save();
        }
    }

    private function lookups(string $model, array $rows): void
    {
        foreach ($rows as $i => [$name, $bn]) {
            $model::firstOrCreate(['name' => $name], ['bn_name' => $bn, 'sort_order' => $i, 'is_active' => true]);
        }
    }
}
