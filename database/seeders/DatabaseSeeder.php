<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Catalog;
use App\Services\Checkout;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('products')->exists() || DB::table('suppliers')->exists()) {
            throw new \RuntimeException('Demo requires an empty catalog.');
        }
        $user = User::where('role', 'manager')->firstOrFail();
        DB::transaction(function () use ($user) {
            $sources = [];
            foreach (['Kabul', 'Herat', 'Mazar-i-Sharif', 'Kandahar', 'Jalalabad'] as $city) {
                $sources[] = DB::table('suppliers')->insertGetId(['city' => $city, 'name' => "Demo • $city Medical Supply"]);
            }
            foreach ([
                ['Paracetamol 500 mg', 'Strip of 10', 25, 260, 360],
                ['Oral rehydration salts', 'Sachet', 15, 240, 50],
                ['Sterile gauze 10 cm', 'Pack', 40, 175, 400],
                ['Digital thermometer', 'Piece', 260, 82, 680],
                ['Saline 0.9% 100 ml', 'Bottle', 55, 14, 19],
                ['Amoxicillin 500 mg', 'Strip of 10', 95, 31, 220, true],
                ['Vitamin C 500 mg', 'Tube', 140, 8, 170],
                ['Adhesive bandages', 'Box', 75, 93, 38],
                ['Examination gloves', 'Pair', 10, 190, 560],
                ['Hand sanitiser 100 ml', 'Bottle', 65, 12, -2],
            ] as $i => $row) {
                [$name,$unit,$price,$qty,$days] = $row;
                $id = DB::table('products')->insertGetId(compact('name', 'price') + [
                    'unit_id' => Catalog::unitId($unit),
                    'sku' => 'AF-'.(1001 + $i), 'minimum' => 15, 'restricted' => $row[5] ?? false,
                ]);
                $ids[] = $id;
                DB::table('batches')->insert([
                    'product_id' => $id, 'supplier_id' => $sources[$i % 5], 'user_id' => $user->id,
                    'lot' => "DEMO-$i", 'invoice' => "PO-10$i", 'cost' => (int) ($price * .7),
                    'received' => $qty, 'stock' => $qty, 'arrived' => now()->subDays(20),
                    'expiry' => today()->addDays($days),
                ]);
            }
            foreach ([2, 5, 3, 7, 4, 6, 5] as $day => $count) {
                for ($n = 0; $n < $count; $n++) {
                    $i = ($day + $n) % 4;
                    $qty = ($n % 3) + 1;
                    $paid = [25, 15, 40, 260][$i] * $qty;
                    $sale = app(Checkout::class)->sell($user, [
                        'token' => Str::uuid()->toString(), 'items' => [['id' => $ids[$i], 'qty' => $qty]],
                        'expected' => $paid, 'paid' => $paid,
                    ]);
                    DB::table('sales')->where('id', $sale)->update(['sold' => now()->subDays(6 - $day)->startOfDay()->addSeconds($n)]);
                }
            }
        });
    }
}
