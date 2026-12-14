<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings the product table in line with the legacy admin:
 *  - "price" is now the CURRENT price; "old_price" is the optional strike-through price
 *    (replaces sale_price, where price was the higher "regular" price).
 *  - three customer-segment prices, specifications, buy/return policy, meta keywords,
 *    mood, views and the new-arrival / special-offer / stock-clearance flags.
 * Every new column is nullable or defaulted so existing rows stay valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('old_price', 12, 2)->nullable()->after('price');
            $table->decimal('price_segment_1', 12, 2)->nullable()->after('old_price');
            $table->decimal('price_segment_2', 12, 2)->nullable()->after('price_segment_1');
            $table->decimal('price_segment_3', 12, 2)->nullable()->after('price_segment_2');
            $table->json('specifications')->nullable()->after('description');
            $table->longText('policy')->nullable()->after('specifications');
            $table->text('meta_keywords')->nullable()->after('seo_description');
            $table->string('mood', 20)->nullable()->after('is_featured');
            $table->unsignedInteger('views')->default(0)->after('mood');
            $table->boolean('is_new_arrival')->default(false)->after('is_featured');
            $table->boolean('is_special_offer')->default(false)->after('is_new_arrival');
            $table->boolean('is_stock_clearance')->default(false)->after('is_special_offer');
        });

        // sale_price (current, lower) + price (regular, higher)  =>  price (current) + old_price (higher)
        DB::table('products')->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')
            ->update(['old_price' => DB::raw('price'), 'price' => DB::raw('sale_price')]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('sale_price');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('sale_price', 12, 2)->nullable()->after('price');
        });
        DB::table('products')->whereNotNull('old_price')->where('old_price', '>', 0)
            ->update(['sale_price' => DB::raw('price'), 'price' => DB::raw('old_price')]);
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['old_price', 'price_segment_1', 'price_segment_2', 'price_segment_3', 'specifications',
                'policy', 'meta_keywords', 'mood', 'views', 'is_new_arrival', 'is_special_offer', 'is_stock_clearance']);
        });
    }
};
