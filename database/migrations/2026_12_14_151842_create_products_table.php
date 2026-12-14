<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku', 32)->unique();
            $table->string('collection', 100)->nullable()->index();
            $table->string('summary');
            $table->text('description');
            $table->json('details')->nullable();
            $table->json('sizes')->nullable()->comment('Display-only size options, not variants');
            $table->json('images')->comment('Ordered Unsplash photo IDs; first is primary');
            $table->unsignedInteger('price')->comment('In cents');
            $table->unsignedInteger('compare_at_price')->nullable()->comment('In cents');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
