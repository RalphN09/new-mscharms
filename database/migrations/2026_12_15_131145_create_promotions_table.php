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
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 40)->nullable()->unique()->comment('Uppercase. Null for automatic offers; the prefix of personal codes for welcome offers');
            $table->string('trigger', 20)->comment('code | automatic | welcome');
            $table->string('discount_type', 20)->comment('percentage | fixed');
            $table->unsignedInteger('discount_value')->comment('Percent (1-100) or cents');
            $table->string('scope', 20)->default('order')->comment('order | products | categories');
            $table->string('display', 20)->default('checkout')->comment('checkout | popup');
            $table->string('popup_title')->nullable();
            $table->text('popup_message')->nullable();
            $table->unsignedInteger('minimum_subtotal')->nullable()->comment('In cents');
            $table->boolean('exclude_sale_items')->default(false);
            $table->boolean('show_on_product_pages')->default(false);
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_limit_per_user')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('times_applied')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
