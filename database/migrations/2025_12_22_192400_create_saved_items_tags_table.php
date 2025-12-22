<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_items_tags', function (Blueprint $table) {
            $table->foreignId('saved_item_id')->constrained('saved_items')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();

            $table->primary(['saved_item_id', 'tag_id']);
            $table->index(['tag_id', 'saved_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_items_tags');
    }
};
