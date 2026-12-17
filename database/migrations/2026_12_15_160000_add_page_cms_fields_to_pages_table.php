<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('meta_keywords')->nullable()->after('meta_description');
            $table->string('banner_description')->nullable()->after('hero_image');
            $table->longText('custom_css')->nullable()->after('content');
            $table->longText('custom_js')->nullable()->after('custom_css');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['meta_keywords', 'banner_description', 'custom_css', 'custom_js']);
        });
    }
};
