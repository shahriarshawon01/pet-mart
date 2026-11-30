<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Banners, settings and contact messages now belong to one site. Existing rows belong to PetMart (site 1). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['banners', 'contact_messages'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('site_id')->default(1)->after('id')->constrained('sites');
            });
        }

        Schema::table('general_settings', function (Blueprint $table) {
            $table->foreignId('site_id')->default(1)->after('id')->constrained('sites');
            $table->dropUnique(['key']);
            $table->unique(['site_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::table('general_settings', function (Blueprint $table) {
            $table->dropUnique(['site_id', 'key']);
            $table->dropConstrainedForeignId('site_id');
            $table->unique('key');
        });

        foreach (['banners', 'contact_messages'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('site_id');
            });
        }
    }
};
