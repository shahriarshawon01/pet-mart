<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A plan is either a membership plan (`plan`: has a duration, replaces or extends the current plan)
 * or a top-up pack (`pack`: no duration, adds its credits to the member's current paid plan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->enum('kind', ['plan', 'pack'])->default('plan')->after('code');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }
};
