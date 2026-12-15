<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Orders are filled by checkout (not built yet). Money is in cents; the status is
     * derived from the *_at timestamps (App\Models\Order::status()), never stored.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email');
            $table->string('customer_name');
            $table->unsignedInteger('subtotal')->comment('In cents');
            $table->unsignedInteger('discount')->default(0)->comment('In cents');
            $table->unsignedInteger('total')->comment('In cents');
            $table->foreignId('promotion_id')->nullable()->constrained()->nullOnDelete();
            $table->string('promo_code', 60)->nullable();
            $table->timestamp('placed_at')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
