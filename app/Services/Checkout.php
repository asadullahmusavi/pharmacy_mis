<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Checkout
{
    public function sell(User $user, array $data): int
    {
        return DB::transaction(function () use ($user, $data) {
            $total = 0;
            $lines = [];
            $items = collect($data['items'])->sortBy('id', SORT_NUMERIC);
            foreach ($items as $item) {
                $product = DB::table('products')->lockForUpdate()->find($item['id']);
                if (! $product) {
                    $this->reject('Unknown product.');
                }
                if ($product->restricted && (! $user->manager() || empty($data['rx']))) {
                    $this->reject('A manager must verify the prescription and enter its reference.');
                }
                $remaining = (int) $item['qty'];
                $batches = DB::table('batches')->where('product_id', $product->id)
                    ->where('stock', '>', 0)->where('expiry', '>', today()->toDateString())
                    ->orderBy('expiry')->orderBy('id')->lockForUpdate()->get();
                foreach ($batches as $batch) {
                    $qty = min($remaining, $batch->stock);
                    DB::table('batches')->where('id', $batch->id)->decrement('stock', $qty);
                    $lines[] = ['batch_id' => $batch->id, 'qty' => $qty, 'price' => $product->price];
                    $total += $qty * $product->price;
                    $remaining -= $qty;
                    if (! $remaining) {
                        break;
                    }
                }
                if ($remaining) {
                    $this->reject("Insufficient usable stock for $product->name.");
                }
            }
            if ($total !== (int) $data['expected']) {
                $this->reject('Prices changed. Review the cart again.');
            }
            if ($total > $data['paid']) {
                $this->reject('Cash received is below the total.');
            }
            if (DB::table('sales')->where('token', $data['token'])->lockForUpdate()->exists()) {
                $this->reject('Sale already recorded. Check sales history.');
            }
            $id = DB::table('sales')->insertGetId([
                'user_id' => $user->id, 'token' => $data['token'], 'sold' => now(),
                'total' => $total, 'paid' => $data['paid'],
            ]);
            if (! empty($data['rx']) && $user->manager()) {
                DB::table('prescriptions')->insert(['sale_id' => $id, 'reference' => $data['rx']]);
            }
            foreach ($lines as $line) {
                DB::table('lines')->insert($line + ['sale_id' => $id]);
            }

            return $id;
        }, 3);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['cart' => $message]);
    }
}
