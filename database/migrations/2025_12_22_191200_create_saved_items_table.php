<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('source_type', 32);
            $table->unsignedBigInteger('source_id');

            $table->string('title', 255)->nullable();
            $table->string('title_original', 255)->nullable();
            $table->text('summary')->nullable();
            $table->text('summary_original')->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('language_original', 2)->nullable()->comment('ISO 639-1');
            $table->string('content_hash', 64)->nullable();
            $table->string('analysis_status', 16)->default('pending')->index();
            $table->timestamp('analyzed_at')->nullable();
            $table->json('analysis_payload')->nullable();

            $table->string('index_status', 16)->default('pending')->index();
            $table->timestamp('indexed_at')->nullable();
            $table->text('index_error')->nullable();


            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'created_at']);
            $table->index(['source_type', 'source_id']);
            $table->unique(['user_id', 'source_type', 'source_id']);
            $table->unique(['user_id', 'content_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_items');
    }
};
