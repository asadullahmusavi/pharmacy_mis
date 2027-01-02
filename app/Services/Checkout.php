<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class Checkout
{
    public function sell(User $user, array $input): int
    {
        $data = Validator::make($input, [
            'token' => 'required|uuid', 'expected' => 'required|integer|between:1,1000000000000',
            'paid' => 'required|integer|between:1,1000000000000', 'rx' => 'nullable|string|max:80',
            'items' => 'required|array|min:1|max:100', 'items.*.id' => 'required|integer|distinct|min:1',
            'items.*.qty' => 'required|integer|between:1,10000',
        ])->validate();
        return Erp::transaction($user, function () use ($user, $data) {
            if (DB::table('sales')->where('token', $data['token'])->exists()) {
                Erp::reject('Sale already recorded. Check sales history.');
            }
            $total = 0;
            $cogs = 0;
            $lines = [];
            foreach (collect($data['items'])->sortBy('id', SORT_NUMERIC) as $item) {
                $product = DB::table('products')->lockForUpdate()->find($item['id']);
                if (! $product) {
                    Erp::reject('Unknown product.');
                }
                if ($product->restricted && (! $user->manager() || trim($data['rx'] ?? '') === '')) {
                    Erp::reject('A manager must verify the prescription and enter its reference.');
                }
                $remaining = (int) $item['qty'];
                $batches = DB::table('batches')->where('product_id', $product->id)->where('stock', '>', 0)
                    ->where('expiry', '>', today()->toDateString())->orderBy('expiry')->orderBy('id')->lockForUpdate()->get();
                if ((int) $batches->sum('stock') < $remaining) {
                    Erp::reject("Insufficient usable stock for $product->name.");
                }
                // Physical dispensing is FEFO; financial valuation is moving average.
                $costRemaining = Erp::issue((int) $product->id, $remaining);
                $cogs += $costRemaining;
                $total += $remaining * (int) $product->price;
                foreach ($batches as $batch) {
                    $qty = min($remaining, (int) $batch->stock);
                    $cost = Erp::allocate($costRemaining, $qty, $remaining);
                    if (! DB::table('batches')->where('id', $batch->id)->where('stock', '>=', $qty)->decrement('stock', $qty)) {
                        Erp::reject('Stock changed. Review the sale.');
                    }
                    $lines[] = ['batch_id' => $batch->id, 'product_id' => $product->id, 'qty' => $qty,
                        'price' => (int) $product->price, 'cogs' => $cost];
                    $remaining -= $qty;
                    $costRemaining -= $cost;
                    if ($remaining === 0) {
                        break;
                    }
                }
            }
            if ($total > Erp::MONEY_LIMIT || $cogs > Erp::MONEY_LIMIT || $total !== (int) $data['expected']) {
                Erp::reject('Prices changed or the limit was exceeded. Review the cart.');
            }
            if ($total > (int) $data['paid']) {
                Erp::reject('Cash received is below the total.');
            }
            $id = DB::table('sales')->insertGetId(['user_id' => $user->id, 'token' => $data['token'],
                'sold' => now(), 'total' => $total, 'paid' => $data['paid']]);
            if (trim($data['rx'] ?? '') !== '' && $user->manager()) {
                DB::table('prescriptions')->insert(['sale_id' => $id, 'reference' => trim($data['rx'])]);
            }
            foreach ($lines as $line) {
                $product = (int) $line['product_id'];
                unset($line['product_id']);
                $lineId = DB::table('lines')->insertGetId($line + ['sale_id' => $id]);
                Erp::movement($user, $product, (int) $line['batch_id'], 'sale:'.$lineId,
                    -$line['qty'], -$line['cogs'], 'Sale #'.$id);
            }
            // Tender less change equals revenue. Never book the customer's excess cash.
            Erp::post($user, 'sale', (string) $id, 'Cash sale #'.$id,
                [1000 => $total, 4000 => -$total, 5000 => $cogs, 1200 => -$cogs]);
            return $id;
        });
    }
}
