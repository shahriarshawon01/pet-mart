<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform billing, shared by every site:
 *   plan (price, duration) has features with quotas  →  order  →  payment (manual or gateway)
 *   →  subscription (snapshot of the plan) with per-feature quotas  →  entitlement usages
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('key', 30);
            $table->enum('type', ['manual', 'gateway']);
            $table->string('display_name', 60);
            $table->string('account_number', 40)->nullable();
            $table->string('account_type', 30)->nullable()->comment('personal, agent, merchant, bank');
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['site_id', 'key']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->unsignedSmallInteger('duration_days')->nullable()->comment('NULL = never expires');
            $table->boolean('is_recurring')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true)->comment('false = hidden from the plans page (free plan, custom quotes)');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['site_id', 'code']);
        });

        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('key', 50);
            $table->string('name', 100);
            $table->enum('type', ['quota', 'boolean']);
            $table->string('description', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['site_id', 'key']);
        });

        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quota')->nullable()->comment('quota features: NULL = unlimited');
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['plan_id', 'feature_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('invoice_no', 40)->nullable()->unique();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->enum('status', ['pending', 'paid', 'cancelled', 'refunded'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->string('sender_number', 20)->nullable();
            $table->string('transaction_id', 60);
            $table->foreignId('proof_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();

            // The same TrxID can never be used twice with the same method (blocks reused receipts).
            $table->unique(['payment_method_id', 'transaction_id']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->json('plan_snapshot')->comment('plan name, price and features at purchase time');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->enum('source', ['payment', 'admin_grant', 'free']);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'site_id', 'status']);
            $table->index(['status', 'ends_at']);
        });

        Schema::create('subscription_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quota')->nullable()->comment('NULL = unlimited');
            $table->unsignedInteger('used')->default(0);
            $table->timestamps();

            $table->unique(['subscription_id', 'feature_id']);
        });

        Schema::create('entitlement_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->restrictOnDelete();
            $table->morphs('subject');
            $table->timestamp('created_at')->useCurrent();

            // Using a feature on the same subject twice (e.g. viewing the same contact) costs one credit.
            $table->unique(['subscription_id', 'feature_id', 'subject_type', 'subject_id'], 'entitlement_usages_unique_subject');
        });
    }

    public function down(): void
    {
        foreach (['entitlement_usages', 'subscription_quotas', 'subscriptions', 'payments', 'orders', 'plan_features', 'features', 'plans', 'payment_methods'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
