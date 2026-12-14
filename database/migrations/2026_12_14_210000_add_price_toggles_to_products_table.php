<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-product price visibility: each price has a toggle; the storefront only shows prices
 * that are switched on. Existing products are backfilled "on" for every price that has a value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('show_price')->default(true)->after('price_segment_3');
            $table->boolean('show_price_segment_1')->default(false)->after('show_price');
            $table->boolean('show_price_segment_2')->default(false)->after('show_price_segment_1');
            $table->boolean('show_price_segment_3')->default(false)->after('show_price_segment_2');
            $table->boolean('show_old_price')->default(false)->after('show_price_segment_3');
        });

        DB::table('products')->update([
            'show_price' => DB::raw('CASE WHEN price > 0 THEN 1 ELSE 0 END'),
            'show_price_segment_1' => DB::raw('CASE WHEN price_segment_1 > 0 THEN 1 ELSE 0 END'),
            'show_price_segment_2' => DB::raw('CASE WHEN price_segment_2 > 0 THEN 1 ELSE 0 END'),
            'show_price_segment_3' => DB::raw('CASE WHEN price_segment_3 > 0 THEN 1 ELSE 0 END'),
            'show_old_price' => DB::raw('CASE WHEN old_price > 0 THEN 1 ELSE 0 END'),
        ]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['show_price', 'show_price_segment_1', 'show_price_segment_2', 'show_price_segment_3', 'show_old_price']);
        });
    }
};
