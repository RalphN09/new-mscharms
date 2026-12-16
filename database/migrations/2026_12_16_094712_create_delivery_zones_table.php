<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->string('governorate', 30)->unique()->comment('App\Enums\Governorate value');
            $table->unsignedInteger('fee')->default(0)->comment('In cents');
            $table->unsignedInteger('free_over')->nullable()->comment('In cents; delivery is free from this order total (after discount)');
            $table->string('estimate', 60)->nullable()->comment('Shown to shoppers, e.g. 1–2 business days');
            $table->boolean('is_active')->default(true)->comment('Whether the store delivers there');
            $table->timestamps();
        });

        // Every governorate starts with a fee so checkout works right away; the admin edits them.
        $now = now();
        $defaults = [
            'beirut' => [300, 'Same or next business day'],
            'mount-lebanon' => [500, '1–3 business days'],
            'keserwan-jbeil' => [500, '1–3 business days'],
            'north' => [500, '2–4 business days'],
            'akkar' => [500, '2–5 business days'],
            'beqaa' => [500, '2–4 business days'],
            'baalbek-hermel' => [500, '2–5 business days'],
            'south' => [500, '2–4 business days'],
            'nabatieh' => [500, '2–5 business days'],
        ];

        DB::table('delivery_zones')->insert(collect($defaults)->map(fn (array $zone, string $governorate): array => [
            'governorate' => $governorate,
            'fee' => $zone[0],
            'free_over' => null,
            'estimate' => $zone[1],
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_zones');
    }
};
