<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Matrimony assisted service: consultants, their schedules, appointments, dedicated executives and sales leads. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mat_consultants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete()->comment('staff account (type 1)');
            $table->string('branch', 60)->nullable();
            $table->text('bio')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mat_consultant_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultant_id')->constrained('mat_consultants')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday')->comment('0 = Sunday … 6 = Saturday');
            $table->time('start_time');
            $table->time('end_time');

            $table->index(['consultant_id', 'weekday']);
        });

        Schema::create('mat_consultant_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultant_id')->constrained('mat_consultants')->cascadeOnDelete();
            $table->date('date');
            $table->string('note', 200)->nullable();

            $table->unique(['consultant_id', 'date']);
        });

        Schema::create('mat_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_id')->nullable()->constrained('mat_profiles')->nullOnDelete();
            $table->foreignId('consultant_id')->constrained('mat_consultants');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->enum('mode', ['online', 'offline']);
            $table->string('branch', 60)->nullable();
            $table->enum('status', ['requested', 'confirmed', 'completed', 'cancelled', 'no_show'])->default('requested');
            $table->text('notes')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['consultant_id', 'start_at']);
            $table->index(['status', 'start_at']);
        });

        Schema::create('mat_client_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('mat_profiles')->cascadeOnDelete();
            $table->foreignId('consultant_id')->constrained('mat_consultants')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['consultant_id', 'is_active']);
            $table->index(['profile_id', 'is_active']);
        });

        Schema::create('mat_leads', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('email', 150)->nullable();
            $table->string('source', 60)->nullable()->comment('utm source, walk-in, phone …');
            $table->string('interest', 100)->nullable()->comment('plan code or service asked about');
            $table->enum('status', ['new', 'contacted', 'converted', 'lost'])->default('new');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('set once converted');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'assigned_to']);
        });
    }

    public function down(): void
    {
        foreach (['mat_leads', 'mat_client_assignments', 'mat_appointments', 'mat_consultant_leaves', 'mat_consultant_schedules', 'mat_consultants'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
