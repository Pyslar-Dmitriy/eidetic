<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_items', function (Blueprint $table) {
            $table->longText('user_description')->nullable()->after('summary_original');
            $table->json('user_keywords')->nullable()->after('user_description');
        });
    }

    public function down(): void
    {
        Schema::table('saved_items', function (Blueprint $table) {
            $table->dropColumn(['user_description', 'user_keywords']);
        });
    }
};