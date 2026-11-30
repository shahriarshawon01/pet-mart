<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Matrimony: member-to-member interactions, messaging, saved searches, success stories. */
return new class extends Migration
{
    public function up(): void
    {
        $pair = function (string $name, string $from, string $to, callable $extra) {
            Schema::create($name, function (Blueprint $table) use ($name, $from, $to, $extra) {
                $table->id();
                $table->foreignId($from)->constrained('mat_profiles')->cascadeOnDelete();
                $table->foreignId($to)->constrained('mat_profiles')->cascadeOnDelete();
                $extra($table);
                $table->unique([$from, $to], $name.'_pair_unique');
            });
        };

        $pair('mat_interests', 'sender_profile_id', 'receiver_profile_id', function (Blueprint $table) {
            $table->string('message', 300)->nullable();
            $table->enum('status', ['pending', 'accepted', 'declined', 'withdrawn'])->default('pending');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['receiver_profile_id', 'status']);
        });

        // Contact details are shown only after the owner (or an admin for them) approves.
        $pair('mat_contact_requests', 'requester_profile_id', 'target_profile_id', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'declined', 'expired', 'cancelled'])->default('pending');
            $table->enum('decided_by_type', ['owner', 'admin'])->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('admin_note', 500)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['target_profile_id', 'status']);
            $table->index('status');
        });

        $pair('mat_shortlists', 'profile_id', 'target_profile_id', function (Blueprint $table) {
            $table->timestamp('created_at')->useCurrent();
        });

        $pair('mat_blocks', 'profile_id', 'target_profile_id', function (Blueprint $table) {
            $table->timestamp('created_at')->useCurrent();
            $table->index('target_profile_id');
        });

        Schema::create('mat_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('target_profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('reason_id')->constrained('mat_report_reasons');
            $table->text('note')->nullable();
            $table->enum('status', ['pending', 'actioned', 'dismissed'])->default('pending');
            $table->string('admin_note', 500)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('target_profile_id');
        });

        Schema::create('mat_profile_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viewer_profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('viewed_profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->date('viewed_on');

            $table->unique(['viewer_profile_id', 'viewed_profile_id', 'viewed_on'], 'mat_profile_views_daily_unique');
            $table->index(['viewed_profile_id', 'viewed_on']);
        });

        // One conversation per pair; the lower profile id is always stored first.
        Schema::create('mat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_low_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('profile_high_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(['profile_low_id', 'profile_high_id']);
            $table->index('profile_high_id');
        });

        Schema::create('mat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('mat_conversations')->cascadeOnDelete();
            $table->foreignId('sender_profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['conversation_id', 'id']);
        });

        Schema::create('mat_saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->string('name', 60);
            $table->json('filters');
            $table->boolean('alert_enabled')->default(false);
            $table->timestamp('last_alerted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mat_success_stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->nullable()->constrained('mat_profiles')->nullOnDelete();
            $table->foreignId('partner_profile_id')->nullable()->constrained('mat_profiles')->nullOnDelete();
            $table->string('title', 150);
            $table->text('story');
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('consent_given')->default(false);
            $table->enum('status', ['pending', 'published', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        foreach ([
            'mat_success_stories', 'mat_saved_searches', 'mat_messages', 'mat_conversations', 'mat_profile_views',
            'mat_reports', 'mat_blocks', 'mat_shortlists', 'mat_contact_requests', 'mat_interests',
        ] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
