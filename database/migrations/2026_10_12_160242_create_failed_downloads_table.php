<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('failed_downloads', function (Blueprint $table) {
            $table->id();

            $table->text('url');
            $table->string('video_id', 64)->nullable()->index();
            $table->string('error_code', 64)->index();
            $table->text('error_message');

            // Non-sensitive debugging context (never include cookies/tokens)
            $table->json('context')->nullable();

            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_downloads');
    }
};