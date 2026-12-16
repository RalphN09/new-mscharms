<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store-wide values the admin edits, one row per key (see App\Models\Setting).
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Gift wrapping starts offered and free; the admin sets a price on the Delivery page.
        $now = now();
        DB::table('settings')->insert([
            ['key' => 'gift_wrap_enabled', 'value' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'gift_wrap_fee', 'value' => '0', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
