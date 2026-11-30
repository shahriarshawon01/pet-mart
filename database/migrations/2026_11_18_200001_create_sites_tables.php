<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Platform core: one row per website (vertical) and per-site membership of users.
 * The two current sites are inserted here because other tables default to the pet site (id 1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();
            $table->string('name', 100);
            $table->string('domain', 150)->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        DB::table('sites')->insert([
            ['id' => 1, 'key' => 'pet', 'name' => 'PetMart', 'domain' => null, 'status' => true, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'key' => 'matrimony', 'name' => 'Matrimony', 'domain' => null, 'status' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('site_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['active', 'banned'])->default('active');
            $table->string('banned_reason', 500)->nullable();
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'site_id']);
            $table->index(['site_id', 'status']);
        });

        // Every existing customer is a PetMart member.
        DB::statement("INSERT INTO site_user (user_id, site_id, status, joined_at, created_at, updated_at)
            SELECT id, 1, IF(status = 1, 'active', 'banned'), created_at, NOW(), NOW() FROM users WHERE type <> 1");
    }

    public function down(): void
    {
        Schema::dropIfExists('site_user');
        Schema::dropIfExists('sites');
    }
};
