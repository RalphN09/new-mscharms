<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cash-on-delivery checkout inside Lebanon: who to call, where to deliver, and the
     * delivery fee. Email becomes optional because shoppers are reached by phone.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone', 20)->default('')->after('customer_name')->index()->comment('E.164, e.g. +96170123456');
            $table->string('governorate', 30)->nullable()->after('phone')->comment('App\Enums\Governorate value');
            $table->string('district', 60)->nullable()->after('governorate');
            $table->string('city', 100)->default('')->after('district');
            $table->string('street')->default('')->after('city');
            $table->string('building', 100)->default('')->after('street');
            $table->string('floor', 20)->nullable()->after('building');
            $table->string('apartment', 20)->nullable()->after('floor');
            $table->string('landmark')->nullable()->after('apartment');
            $table->text('delivery_notes')->nullable()->after('landmark');
            $table->unsignedInteger('delivery_fee')->default(0)->after('discount')->comment('In cents');
            $table->string('payment_method', 30)->default('cash_on_delivery')->after('total');
            $table->timestamp('confirmed_at')->nullable()->after('placed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn([
                'phone', 'governorate', 'district', 'city', 'street', 'building', 'floor', 'apartment',
                'landmark', 'delivery_notes', 'delivery_fee', 'payment_method', 'confirmed_at',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
