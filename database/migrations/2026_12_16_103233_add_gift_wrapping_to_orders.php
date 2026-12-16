<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gift wrapping is chosen per piece in the bag, with an optional card note; the
     * order keeps the total wrapping fee, which counts in its total.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->boolean('gift_wrap')->default(false)->after('line_total');
            $table->string('gift_note', 200)->nullable()->after('gift_wrap');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('gift_wrap_fee')->default(0)->after('delivery_fee')->comment('In cents, for all wrapped pieces');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('gift_wrap_fee');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['gift_wrap', 'gift_note']);
        });
    }
};
