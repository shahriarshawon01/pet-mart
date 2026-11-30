<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Matrimony: admin-editable lookup lists and the main profile table.
 * Normalisation rules: lists admins edit are lookup tables; fixed values the code depends on are enums;
 * height in cm, birth_date instead of age; contact details live in their own encrypted table.
 */
return new class extends Migration
{
    private const LOOKUPS = ['mat_religions', 'mat_castes', 'mat_education_levels', 'mat_occupations', 'mat_income_ranges', 'mat_report_reasons'];

    public function up(): void
    {
        foreach (self::LOOKUPS as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('bn_name', 100)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::create('mat_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('profile_code', 12)->unique()->comment('public id shown to members, e.g. MB-104523');
            $table->enum('created_for', ['self', 'son', 'daughter', 'brother', 'sister', 'relative', 'friend'])->default('self');
            $table->enum('created_via', ['self', 'admin', 'agent'])->default('self');
            $table->foreignId('managed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('display_name', 100);
            $table->enum('gender', ['male', 'female']);
            $table->date('birth_date');
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->unsignedSmallInteger('weight_kg')->nullable();
            $table->enum('blood_group', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])->nullable();
            $table->foreignId('religion_id')->nullable()->constrained('mat_religions')->nullOnDelete();
            $table->foreignId('caste_id')->nullable()->constrained('mat_castes')->nullOnDelete();
            $table->enum('marital_status', ['never_married', 'divorced', 'widowed', 'separated', 'annulled'])->default('never_married');
            $table->unsignedTinyInteger('children_count')->default(0);
            $table->foreignId('occupation_id')->nullable()->constrained('mat_occupations')->nullOnDelete();
            $table->string('occupation_detail', 150)->nullable();
            $table->foreignId('income_range_id')->nullable()->constrained('mat_income_ranges')->nullOnDelete();
            $table->enum('family_type', ['nuclear', 'joint'])->nullable();
            $table->enum('family_economic_status', ['lower', 'lower_middle', 'middle', 'upper_middle', 'upper'])->nullable();
            $table->text('about')->nullable();

            $table->enum('photo_visibility', ['all', 'members', 'accepted'])->default('members');
            $table->enum('status', ['draft', 'pending', 'active', 'rejected', 'hidden', 'suspended'])->default('draft');
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedTinyInteger('completeness_percent')->default(0);
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'gender', 'birth_date']);
            $table->index('marital_status');
        });

        // Sensitive and encrypted: only read through ContactAccessPolicy; every read is audited.
        Schema::create('mat_profile_contacts', function (Blueprint $table) {
            $table->foreignId('profile_id')->primary()->constrained('mat_profiles')->cascadeOnDelete();
            $table->text('phone')->nullable();
            $table->text('email')->nullable();
            $table->string('guardian_name', 100)->nullable();
            $table->string('guardian_relation', 30)->nullable();
            $table->text('guardian_phone')->nullable();
            $table->boolean('show_guardian_instead')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mat_profile_contacts');
        Schema::dropIfExists('mat_profiles');
        foreach (array_reverse(self::LOOKUPS) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
