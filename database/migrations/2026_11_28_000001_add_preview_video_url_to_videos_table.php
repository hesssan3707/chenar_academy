<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('videos') && ! Schema::hasColumn('videos', 'preview_video_url')) {
            Schema::table('videos', function (Blueprint $table) {
                $table->string('preview_video_url', 2048)->nullable()->after('preview_media_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('videos') && Schema::hasColumn('videos', 'preview_video_url')) {
            Schema::table('videos', fn (Blueprint $table) => $table->dropColumn('preview_video_url'));
        }
    }
};
