<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traffic_minute_metrics', function (Blueprint $table) {
            $table->id();
            $table->dateTime('bucket_at')->unique();
            $table->unsignedBigInteger('requests')->default(0);
            $table->unsignedBigInteger('page_views')->default(0);
            $table->unsignedInteger('unique_visitors')->default(0);
            $table->timestamps();
        });

        Schema::create('traffic_minute_visitors', function (Blueprint $table) {
            $table->dateTime('bucket_at');
            $table->char('visitor_hash', 64);
            $table->unique(['bucket_at', 'visitor_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traffic_minute_visitors');
        Schema::dropIfExists('traffic_minute_metrics');
    }
};
