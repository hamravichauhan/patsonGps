<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to synchronize prices and active variants strictly matching the official price list.
     */
    public function up(): void
    {
        // 1. Ensure columns exist first
        if (Schema::hasTable('product_catalog')) {
            Schema::table('product_catalog', function ($table) {
                if (!Schema::hasColumn('product_catalog', 'mrp')) {
                    $table->decimal('mrp', 10, 2)->nullable()->after('price');
                }
                if (!Schema::hasColumn('product_catalog', 'min_order_qty')) {
                    $table->integer('min_order_qty')->default(1)->after('units_per_box');
                }
            });
        }

        // 2. Set all products to inactive first, then activate strictly the items on the price sheet
        // Or update only the price-sheet items and deactivate anything that is not on the price sheet
        $officialVariants = [
            // SR 1: Kokam Juice With Whole Fruit 1 Ltr | MRP 250 | UPB 12
            ['name' => 'Kokum Juice with Whole Fruits', 'size' => '1 Litre Bottle', 'mrp' => 250, 'upb' => 12],
            // SR 2: Kokam Juice With Whole Fruit 500ml | MRP 150 | UPB 12
            ['name' => 'Kokum Juice with Whole Fruits', 'size' => '500ml Bottle', 'mrp' => 150, 'upb' => 12],

            // SR 3: Kokam Squash 1Ltr | MRP 200 | UPB 12
            ['name' => 'Kokum Squash', 'size' => '1 Litre Bottle', 'mrp' => 200, 'upb' => 12],
            // SR 4: Kokam Squash 500ml | MRP 150 | UPB 12
            ['name' => 'Kokum Squash', 'size' => '500ml Bottle', 'mrp' => 150, 'upb' => 12],

            // SR 5: Kokam Agal 1Ltr | MRP 150 | UPB 12
            ['name' => 'Kokum Agal (Pure Extract)', 'size' => '1 Litre Bottle', 'mrp' => 150, 'upb' => 12],
            // SR 6: Kokam Agal 500ml | MRP 120 | UPB 15
            ['name' => 'Kokum Agal (Pure Extract)', 'size' => '500ml Bottle', 'mrp' => 120, 'upb' => 15],

            // SR 7: All 500gm Jam | MRP 200 | UPB 12
            ['name' => 'Cashew Mango Jam', 'size' => '500g Jar', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Cashew Strawberry Jam', 'size' => '500g Jar', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Cashew Pineapple Jam', 'size' => '500g Jar', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Cashew Litchi Jam', 'size' => '500g Jar', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Cashew Chocolate Jam', 'size' => '500g Jar', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Cashew Vanilla Jam', 'size' => '500g Jar', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Mango + Pineapple Jam', 'size' => '500g Jar', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Orange Marmalade', 'size' => '500g Jar', 'mrp' => 200, 'upb' => 12],

            // SR 8: All 1 Kg Jam | MRP 280 | UPB 12
            ['name' => 'Cashew Mango Jam', 'size' => '1kg Jar', 'mrp' => 280, 'upb' => 12],
            ['name' => 'Cashew Strawberry Jam', 'size' => '1kg Jar', 'mrp' => 280, 'upb' => 12],
            ['name' => 'Mango + Strawberry Jam', 'size' => '1kg Jar', 'mrp' => 280, 'upb' => 12],
            ['name' => 'Pineapple + Strawberry Jam', 'size' => '1kg Jar', 'mrp' => 280, 'upb' => 12],

            // SR 9: Mix Dry Fruit Honey 500gm | MRP 400 | UPB 12
            ['name' => 'Mix Dry Fruits with Honey', 'size' => '500g Jar', 'mrp' => 400, 'upb' => 12],

            // SR 10: All Mix 700ml Squashs | MRP 200 | UPB 12
            ['name' => 'Alphonso Mango Squash', 'size' => '700ml Bottle', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Orange Squash', 'size' => '700ml Bottle', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Raw Mango Squash', 'size' => '700ml Bottle', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Pineapple Squash', 'size' => '700ml Bottle', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Mixed Fruit Squash', 'size' => '700ml Bottle', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Amala Squash', 'size' => '700ml Bottle', 'mrp' => 200, 'upb' => 12],
            ['name' => 'Lime Ginger Squash', 'size' => '700ml Bottle', 'mrp' => 200, 'upb' => 12],

            // SR 11: Sweet Kokam 100gm | MRP 120 | UPB 25 (min)
            ['name' => 'Sweet Kokam', 'size' => '100g Pack', 'mrp' => 120, 'upb' => 25],

            // SR 12: Kokam Soal (Dry Kokam) | MRP 500 | 250gm min
            ['name' => 'Kokum Sol (Raw / Regular)', 'size' => '250g Pack', 'mrp' => 500, 'upb' => 1],

            // SR 13: Kesar Elaichi Syrup 700ml | MRP 250 | UPB 12
            ['name' => 'Kesar Elaichi Syrup', 'size' => '700ml Bottle', 'mrp' => 250, 'upb' => 12],

            // SR 14: Appetizer (Pachak) 500ml | MRP 150 | UPB 15
            ['name' => 'Appetizer (Pachak) Crush', 'size' => '500ml Bottle', 'mrp' => 150, 'upb' => 15],

            // SR 15: Jelly Chocolate 100gm | MRP 75 | min 10
            ['name' => 'Novelty Jellies (Bat / Spider / Bucket / Tiffin)', 'size' => '100g Pack', 'mrp' => 75, 'upb' => 10],
            // SR 16: Jelly Chocolate 200gm | MRP 125 | UPB 11
            ['name' => 'Purse Pack Jelly', 'size' => '200g Pack', 'mrp' => 125, 'upb' => 11],
            // SR 17: Jelly Chocolate 400gm | MRP 175 | UPB 11
            ['name' => 'Assorted Box Jelly', 'size' => '400g Box', 'mrp' => 175, 'upb' => 11],

            // SR 18: Jelly Cube 100gm | MRP 75 | UPB 11
            ['name' => 'Cub Jelly', 'size' => '100g Cup', 'mrp' => 75, 'upb' => 11],
            // SR 19: Jelly Cube 200gm | MRP 125 | UPB 11
            ['name' => 'Cub Jelly', 'size' => '200g Cup', 'mrp' => 125, 'upb' => 11],
            // SR 20: Jelly Cube 300gm | MRP 175 | UPB 11
            ['name' => 'Cub Jelly', 'size' => '300g Cup', 'mrp' => 175, 'upb' => 11],

            // SR 21: Jamun Crush 700ml | MRP 300 | UPB 12
            ['name' => 'Jamun Crush', 'size' => '700ml Bottle', 'mrp' => 300, 'upb' => 12],

            // SR 22: Fruit Syrup Mojito 700ml | MRP 250 | UPB 12
            ['name' => 'Mojito Mint Syrup', 'size' => '700ml Bottle', 'mrp' => 250, 'upb' => 12],

            // SR 23: Passion Fruit Squash 700ml | MRP 250 | UPB 12
            ['name' => 'Passion Fruit Squash', 'size' => '700ml Bottle', 'mrp' => 250, 'upb' => 12],

            // SR 24: Blue Caracao Syrup 700ml | MRP 250 | UPB 12
            ['name' => 'Blue Curacao Syrup', 'size' => '700ml Bottle', 'mrp' => 250, 'upb' => 12],
        ];

        // First, deactivate any non-official variants like 5L, 35L, 200ml, 500ml Cans etc.
        DB::table('product_catalog')
            ->where(function ($q) {
                $q->where('size', 'like', '%Can%')
                  ->orWhere('size', 'like', '%Drum%')
                  ->orWhere('size', 'like', '%200ml%')
                  ->orWhere('product_name', 'like', '%Sauce%')
                  ->orWhere('product_name', 'like', '%Ketchup%')
                  ->orWhere('product_name', 'like', '%Vinegar%')
                  ->orWhere('product_name', 'like', '%Almonds%')
                  ->orWhere('product_name', 'like', '%Karela%')
                  ->orWhere('product_name', 'like', '%Kulfi%')
                  ->orWhere('product_name', 'like', '%Kiwi%')
                  ->orWhere('product_name', 'like', '%Litchi Crush%')
                  ->orWhere('product_name', 'like', '%Dry Fruits Pack%')
                  ->orWhere('product_name', 'like', '%Strawberry Whole Fruit Crush%')
                  ->orWhere('size', 'like', '%700ml Bottle%')->whereIn('product_name', ['Kokum Squash', 'Kokum Agal (Pure Extract)']);
            })
            ->update(['is_active' => false]);

        // Second, update and explicitly activate the 24 official items
        foreach ($officialVariants as $item) {
            DB::table('product_catalog')
                ->where('product_name', $item['name'])
                ->where('size', $item['size'])
                ->update([
                    'mrp' => $item['mrp'],
                    'units_per_box' => $item['upb'],
                    'min_order_qty' => $item['upb'],
                    'is_active' => true,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
