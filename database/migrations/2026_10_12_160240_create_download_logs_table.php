<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('download_logs', function (Blueprint $table) {
            $table->id();

            // Privacy: store a SHA-256 hash of the IP, never the raw IP.
            $table->char('ip_hash', 64)->nullable()->index();

            $table->text('url');
            $table->string('platform', 32)->default('douyin');

            // Video identity
            $table->string('video_id', 64)->nullable()->index();
            $table->string('title', 512)->nullable();
            $table->string('author', 255)->nullable();

            // Outcome
            $table->string('status', 32)->index();       // DownloadStatus enum value
            $table->string('media_type', 16)->nullable(); // video | image | audio
            $table->string('quality', 32)->nullable();    // original | full_hd | hd | sd
            $table->unsignedBigInteger('file_size')->nullable();

            // Diagnostics (useful for admin dashboard, no PII)
            $table->string('error_code', 64)->nullable()->index();
            $table->unsignedInteger('resolution_ms')->nullable();

            $table->timestamps();

            // Composite indexes for common admin queries
            $table->index(['status', 'created_at']);
            $table->index(['platform', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('download_logs');
    }
};