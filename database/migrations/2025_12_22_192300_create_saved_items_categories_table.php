<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_items_categories', function (Blueprint $table) {
            $table->foreignId('saved_item_id')->constrained('saved_items')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();

            $table->primary(['saved_item_id', 'category_id']);
            $table->index(['category_id', 'saved_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_items_categories');
    }
};
