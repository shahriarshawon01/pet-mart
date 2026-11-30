<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Matrimony profile details: repeating groups as child tables, preferences as pivot tables. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mat_profile_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->enum('type', ['present', 'permanent']);
            $table->foreignId('country_id')->constrained('countries');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete()->comment('deepest known level');
            $table->string('address_line', 255)->nullable()->comment('private, never shown to other members');
            $table->enum('residency_status', ['citizen', 'permanent_resident', 'work_permit', 'student_visa', 'other'])->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'type']);
            $table->index(['type', 'location_id']);
            $table->index(['type', 'country_id']);
        });

        Schema::create('mat_profile_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('education_level_id')->constrained('mat_education_levels');
            $table->string('subject', 120)->nullable();
            $table->string('institution', 150)->nullable();
            $table->unsignedSmallInteger('passing_year')->nullable();
            $table->string('result', 30)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('mat_family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->enum('relation', ['father', 'mother', 'brother', 'sister', 'other']);
            $table->foreignId('occupation_id')->nullable()->constrained('mat_occupations')->nullOnDelete();
            $table->string('occupation_detail', 150)->nullable();
            $table->boolean('is_alive')->default(true);
            $table->enum('marital_status', ['never_married', 'married', 'divorced', 'widowed'])->nullable();
            $table->string('note', 255)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Admin-defined lifestyle / religious questions (same idea as category attributes on PetMart).
        Schema::create('mat_questions', function (Blueprint $table) {
            $table->id();
            $table->string('section', 30)->default('lifestyle');
            $table->string('key', 60)->unique();
            $table->string('label', 200);
            $table->string('label_bn', 200)->nullable();
            $table->enum('type', ['text', 'textarea', 'select', 'multiselect', 'boolean', 'number']);
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('mat_profile_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('mat_questions')->cascadeOnDelete();
            $table->text('value');
            $table->timestamps();

            $table->unique(['profile_id', 'question_id']);
        });

        Schema::create('mat_partner_preferences', function (Blueprint $table) {
            $table->foreignId('profile_id')->primary()->constrained('mat_profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('age_min')->nullable();
            $table->unsignedTinyInteger('age_max')->nullable();
            $table->unsignedSmallInteger('height_min_cm')->nullable();
            $table->unsignedSmallInteger('height_max_cm')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('mat_pref_religions', function (Blueprint $table) {
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('religion_id')->constrained('mat_religions')->cascadeOnDelete();
            $table->primary(['profile_id', 'religion_id']);
        });

        Schema::create('mat_pref_marital_statuses', function (Blueprint $table) {
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->enum('marital_status', ['never_married', 'divorced', 'widowed', 'separated', 'annulled']);
            $table->primary(['profile_id', 'marital_status']);
        });

        Schema::create('mat_pref_education_levels', function (Blueprint $table) {
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('education_level_id')->constrained('mat_education_levels')->cascadeOnDelete();
            $table->primary(['profile_id', 'education_level_id']);
        });

        Schema::create('mat_pref_locations', function (Blueprint $table) {
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->primary(['profile_id', 'location_id']);
        });

        Schema::create('mat_profile_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('rejection_reason', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['profile_id', 'status']);
            $table->index('status');
        });

        // Identity check: NID front/back + selfie (private media), reviewed by staff.
        Schema::create('mat_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->enum('type', ['identity'])->default('identity');
            $table->text('nid_number')->nullable()->comment('encrypted');
            $table->foreignId('nid_front_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('nid_back_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('selfie_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'status']);
            $table->index('status');
        });

        // Edits to an approved profile wait here; the live profile stays visible meanwhile.
        Schema::create('mat_profile_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->json('changes');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        foreach ([
            'mat_profile_revisions', 'mat_verifications', 'mat_profile_photos', 'mat_pref_locations', 'mat_pref_education_levels',
            'mat_pref_marital_statuses', 'mat_pref_religions', 'mat_partner_preferences', 'mat_profile_answers', 'mat_questions',
            'mat_family_members', 'mat_profile_educations', 'mat_profile_addresses',
        ] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
