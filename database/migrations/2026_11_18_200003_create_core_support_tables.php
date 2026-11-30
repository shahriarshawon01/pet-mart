<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Platform core: countries, file store, audit trail, consents, notification preferences, deletion requests, SMS templates. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('iso2', 2)->unique();
            $table->string('name', 100);
            $table->string('bn_name', 100)->nullable();
            $table->string('dial_code', 8)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        // One row per stored file. Private files (NID, payment proofs) are only reachable through signed links.
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('owner');
            $table->string('purpose', 40);
            $table->string('disk', 20);
            $table->string('path', 500);
            $table->enum('visibility', ['public', 'private']);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->char('sha256', 64)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->nullableMorphs('subject');
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['site_id', 'action']);
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('document', 30);
            $table->string('version', 20);
            $table->string('ip', 45)->nullable();
            $table->timestamp('accepted_at')->useCurrent();

            $table->unique(['user_id', 'site_id', 'document', 'version']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('event', 50);
            $table->enum('channel', ['sms', 'email', 'push', 'in_app']);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'site_id', 'event', 'channel']);
        });

        Schema::create('account_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 500)->nullable();
            $table->enum('status', ['pending', 'processed', 'cancelled'])->default('pending')->index();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('name', 120);
            $table->text('body_bn');
            $table->text('body_en')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->unique(['site_id', 'key']);
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->string('template', 60)->nullable();
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $table->string('provider_ref', 100)->nullable();
            $table->decimal('cost', 8, 4)->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();

            $table->index(['site_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['sms_logs', 'sms_templates', 'account_deletion_requests', 'notification_preferences', 'consents', 'audit_logs', 'media', 'countries'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
