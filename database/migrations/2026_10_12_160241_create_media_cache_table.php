<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_cache', function (Blueprint $table) {
            $table->id();

            $table->string('video_id', 64)->unique();

            $table->text('source_url');                 // canonical Douyin page URL
            $table->string('title', 512)->nullable();
            $table->string('author', 255)->nullable();
            $table->text('thumbnail_url')->nullable();

            $table->string('media_type', 16)->default('video');
            $table->string('quality', 32)->nullable();

            // The resolved sources array (list of MediaSource DTOs as JSON)
            $table->json('sources')->nullable();

            $table->unsignedInteger('duration')->nullable();

            // Expiration — the cache middleware checks this
            $table->timestamp('expires_at')->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_cache');
    }
};