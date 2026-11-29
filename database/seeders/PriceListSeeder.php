<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * PriceListSeeder
 *
 * Sets MRP and units_per_box from the official Patsons price list photo (Nov 2026).
 * Only updates the rows that appear in the printed price sheet.
 * min_order_qty is set equal to units_per_box for every row that has a fixed box qty.
 *
 * Run: php artisan db:seed --class=PriceListSeeder
 */
class PriceListSeeder extends Seeder
{
    public function run(): void
    {
        $updates = [
            // --- Kokum Juice with Whole Fruits ---
            // SR1: 1 Litre → MRP 250, UPB 12
            ['product_name' => 'Kokum Juice with Whole Fruits', 'size_match' => '1 Litre', 'mrp' => 250, 'units_per_box' => 12, 'min_order_qty' => 12],
            // SR2: 500ml → MRP 150, UPB 12
            ['product_name' => 'Kokum Juice with Whole Fruits', 'size_match' => '500ml', 'mrp' => 150, 'units_per_box' => 12, 'min_order_qty' => 12],

            // --- Kokum Squash ---
            // SR3: 1 Litre → MRP 200, UPB 12
            ['product_name' => 'Kokum Squash', 'size_match' => '1 Litre', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            // SR4: 500ml → MRP 150, UPB 12
            ['product_name' => 'Kokum Squash', 'size_match' => '500ml', 'mrp' => 150, 'units_per_box' => 12, 'min_order_qty' => 12],

            // --- Kokum Agal ---
            // SR5: 1 Litre → MRP 150, UPB 12
            ['product_name' => 'Kokum Agal (Pure Extract)', 'size_match' => '1 Litre', 'mrp' => 150, 'units_per_box' => 12, 'min_order_qty' => 12],
            // SR6: 500ml → MRP 120, UPB 15
            ['product_name' => 'Kokum Agal (Pure Extract)', 'size_match' => '500ml Bottle', 'mrp' => 120, 'units_per_box' => 15, 'min_order_qty' => 15],

            // --- Jams (500g) ---
            // SR7: All 500gm Jam → MRP 200, UPB 12
            // Covers: Cashew Mango, Cashew Strawberry, Cashew Pineapple, Cashew Litchi, Cashew Chocolate, Cashew Vanilla, Mango+Pineapple, Orange Marmalade
            ['product_name' => 'Cashew Mango Jam',       'size_match' => '500g', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Cashew Strawberry Jam',  'size_match' => '500g', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Cashew Pineapple Jam',   'size_match' => '500g', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Cashew Litchi Jam',      'size_match' => '500g', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Cashew Chocolate Jam',   'size_match' => '500g', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Cashew Vanilla Jam',     'size_match' => '500g', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Mango + Pineapple Jam',  'size_match' => '500g', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Orange Marmalade',        'size_match' => '500g', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],

            // SR8: All 1 Kg Jam → MRP 280, UPB 12
            ['product_name' => 'Cashew Mango Jam',           'size_match' => '1kg', 'mrp' => 280, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Cashew Strawberry Jam',      'size_match' => '1kg', 'mrp' => 280, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Mango + Strawberry Jam',     'size_match' => '1kg', 'mrp' => 280, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Pineapple + Strawberry Jam', 'size_match' => '1kg', 'mrp' => 280, 'units_per_box' => 12, 'min_order_qty' => 12],

            // SR9: Mix Dry Fruit Honey 500gm → MRP 400, UPB 12
            ['product_name' => 'Mix Dry Fruits with Honey', 'size_match' => '500g', 'mrp' => 400, 'units_per_box' => 12, 'min_order_qty' => 12],

            // SR10: All Mix 700ml Squashs → MRP 200, UPB 12
            // Covers all 700ml squash/syrup variants
            ['product_name' => 'Kokum Squash',          'size_match' => '700ml', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Alphonso Mango Squash', 'size_match' => '700ml', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Orange Squash',         'size_match' => '700ml', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Raw Mango Squash',      'size_match' => '700ml', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Pineapple Squash',      'size_match' => '700ml', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Mixed Fruit Squash',    'size_match' => '700ml', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Amala Squash',          'size_match' => '700ml', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],
            ['product_name' => 'Lime Ginger Squash',    'size_match' => '700ml', 'mrp' => 200, 'units_per_box' => 12, 'min_order_qty' => 12],

            // SR11: Sweet Kokam 100gm → MRP 120, UPB 25 (customizable, 25 min)
            ['product_name' => 'Sweet Kokam', 'size_match' => '100g', 'mrp' => 120, 'units_per_box' => 25, 'min_order_qty' => 25],

            // SR12: Kokam Soal (Dry Kokam) → MRP 500, min 250gm
            ['product_name' => 'Kokum Sol (First Quality)', 'size_match' => 'Standard', 'mrp' => 500, 'units_per_box' => 1, 'min_order_qty' => 1],
            ['product_name' => 'Kokum Sol (Raw / Regular)', 'size_match' => '250g', 'mrp' => 500, 'units_per_box' => 1, 'min_order_qty' => 1],

            // SR13: Kesar Elaichi Syrup 700ml → MRP 250, UPB 12
            ['product_name' => 'Kesar Elaichi Syrup', 'size_match' => '700ml', 'mrp' => 250, 'units_per_box' => 12, 'min_order_qty' => 12],

            // SR14: Appetizer (Pachak) 500ml → MRP 150, UPB 15
            ['product_name' => 'Appetizer (Pachak) Crush', 'size_match' => '500ml', 'mrp' => 150, 'units_per_box' => 15, 'min_order_qty' => 15],

            // SR15: Jelly Chocolate 100gm → MRP 75, UPB 10
            ['product_name' => 'Novelty Jellies (Bat / Spider / Bucket / Tiffin)', 'size_match' => '100g', 'mrp' => 75, 'units_per_box' => 10, 'min_order_qty' => 10],

            // SR16: Jelly Chocolate 200gm → MRP 125, UPB 11
            ['product_name' => 'Purse Pack Jelly', 'size_match' => '200g', 'mrp' => 125, 'units_per_box' => 11, 'min_order_qty' => 11],

            // SR17: Jelly Chocolate 400gm → MRP 175, UPB 11
            ['product_name' => 'Assorted Box Jelly', 'size_match' => '400g', 'mrp' => 175, 'units_per_box' => 11, 'min_order_qty' => 11],

            // SR18: Jelly Cube 100gm → MRP 75, UPB 11
            ['product_name' => 'Cub Jelly', 'size_match' => '100g', 'mrp' => 75, 'units_per_box' => 11, 'min_order_qty' => 11],

            // SR19: Jelly Cube 200gm → MRP 125, UPB 11
            ['product_name' => 'Cub Jelly', 'size_match' => '200g', 'mrp' => 125, 'units_per_box' => 11, 'min_order_qty' => 11],

            // SR20: Jelly Cube 300gm → MRP 175, UPB 11
            ['product_name' => 'Cub Jelly', 'size_match' => '300g', 'mrp' => 175, 'units_per_box' => 11, 'min_order_qty' => 11],

            // SR21: Jamun Crush 700ml → MRP 300, UPB 12
            ['product_name' => 'Jamun Crush', 'size_match' => '700ml', 'mrp' => 300, 'units_per_box' => 12, 'min_order_qty' => 12],

            // SR22: Fruit Syrup Mojito 700ml → MRP 250, UPB 12
            ['product_name' => 'Mojito Mint Syrup', 'size_match' => '700ml', 'mrp' => 250, 'units_per_box' => 12, 'min_order_qty' => 12],

            // SR23: Passion Fruit Squash 700ml → MRP 250, UPB 12
            ['product_name' => 'Passion Fruit Squash', 'size_match' => '700ml', 'mrp' => 250, 'units_per_box' => 12, 'min_order_qty' => 12],

            // SR24: Blue Caracao Syrup 700ml → MRP 250, UPB 12
            ['product_name' => 'Blue Curacao Syrup', 'size_match' => '700ml', 'mrp' => 250, 'units_per_box' => 12, 'min_order_qty' => 12],
        ];

        $updated = 0;
        $skipped = 0;

        foreach ($updates as $row) {
            $query = DB::table('product_catalog')
                ->where('product_name', $row['product_name'])
                ->where('size', 'like', '%' . $row['size_match'] . '%');

            $count = $query->count();

            if ($count === 0) {
                $this->command->warn("  SKIP (not found): {$row['product_name']} [{$row['size_match']}]");
                $skipped++;
                continue;
            }

            $query->update([
                'mrp'          => $row['mrp'],
                'units_per_box' => $row['units_per_box'],
                'min_order_qty' => $row['min_order_qty'],
            ]);

            $this->command->line("  <info>✓</info> Updated {$count} row(s): {$row['product_name']} [{$row['size_match']}] → MRP {$row['mrp']}, UPB {$row['units_per_box']}");
            $updated += $count;
        }

        $this->command->newLine();
        $this->command->info("Done. Updated: {$updated} rows | Skipped: {$skipped} rows");
    }
}
