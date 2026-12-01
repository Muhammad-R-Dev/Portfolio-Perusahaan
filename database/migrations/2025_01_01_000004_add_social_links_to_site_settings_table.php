<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('site_settings', 'social_links')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->longText('social_links')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'social_links')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->dropColumn('social_links');
            });
        }
    }
};
