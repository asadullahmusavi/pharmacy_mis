<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class Checkout
{
    public function sell(User $user, array $input): int
    {
        $user->requirePermission('sales.create');
        abort_unless($user->is_active, 403);
        $data = Validator::make($input, [
            'token' => 'required|uuid', 'expected' => 'required|integer|between:1,1000000000000',
            'paid' => 'required|integer|between:1,1000000000000', 'rx' => 'nullable|string|max:80',
            'items' => 'required|array|min:1|max:100', 'items.*.id' => 'required|integer|distinct|min:1',
            'items.*.scan' => 'nullable|string|max:255',
            'items.*.qty' => 'required|integer|between:1,10000',
            // Older clients are supported; the current POS always submits each quoted price.
            'items.*.price' => 'sometimes|required|integer|between:1,1000000',
        ])->validate();
        // A lost response can be recovered without posting, even after period closure.
        if (($recorded = $this->recordedSale($user, $data)) !== null) return $recorded;

        return Erp::transaction($user, function () use ($user, $data) {
            // Recheck under the shared ERP writer lock: simultaneous retries serialize.
            if (($recorded = $this->recordedSale($user, $data)) !== null) return $recorded;
            $total = 0; $cogs = 0; $lines = []; $prepared = [];
            $saleDay = today()->toDateString();
            $usableFrom = (new \DateTimeImmutable($saleDay))->modify('+1 day')->format('Y-m-d');
            foreach (collect($data['items'])->sortBy('id', SORT_NUMERIC) as $item) {
                $product = DB::table('products')->lockForUpdate()->find($item['id']);
                if (!$product || $product->archived_at) Erp::reject('Unknown or archived product. Refresh the catalog.');
                if (isset($item['price']) && (int) $item['price'] !== (int) $product->price) Erp::reject("The price of $product->name changed. Review the cart.");
                if ($product->restricted && (!$user->allows('prescriptions.dispense') || trim($data['rx'] ?? '') === '')) Erp::reject('An authorized pharmacist or manager must verify the prescription and enter its reference.');
                $qty = (int) $item['qty'];
                $scan=trim($item['scan']??''," \t\r\n");
                $resolution=$scan!==''?DrugSearch::resolve($user,$scan):null;
                if ($resolution && (int)$resolution['product']->id!==(int)$product->id) Erp::reject('The scanned code does not match the selected drug.');
                $batches = DB::table('batches')->where('product_id', $product->id)->where('stock', '>', 0)
                    ->where('expiry', '>=', $usableFrom)
                    ->when($resolution && $resolution['lot'],fn($q)=>$q->where('lot',$resolution['lot']))
                    ->when($resolution && $resolution['expiry'],fn($q)=>$q->where('expiry','>=',$resolution['expiry'])->where('expiry','<',(new \DateTimeImmutable($resolution['expiry']))->modify('+1 day')->format('Y-m-d')))
                    ->orderBy('expiry')->orderBy('id')->lockForUpdate()->get()
                    ->filter(fn($b)=>!$resolution || !$resolution['lot'] || $b->lot===$resolution['lot'])->values();
                if ((int) $batches->sum('stock') < $qty) Erp::reject("Insufficient usable stock for $product->name. Review the quantity; no sale was posted.");
                $total += $qty * (int) $product->price;
                $prepared[] = [$product, $qty, $batches, $scan];
            }
            // Validate the complete basket/payment before making inventory movements.
            if ($total > Erp::MONEY_LIMIT || $total !== (int) $data['expected']) Erp::reject('Prices changed or the limit was exceeded. Review the cart.');
            if ($total > (int) $data['paid']) Erp::reject('Cash received is below the total.');
            if (today()->toDateString() !== $saleDay) Erp::reject('The pharmacy date changed during checkout. Review stock and retry.');
            foreach ($prepared as [$product, $remaining, $batches, $scan]) {
                $costRemaining = Erp::issue((int) $product->id, $remaining);
                $cogs += $costRemaining;
                foreach ($batches as $batch) {
                    $qty = min($remaining, (int) $batch->stock);
                    $cost = Erp::allocate($costRemaining, $qty, $remaining);
                    if (!DB::table('batches')->where('id', $batch->id)->where('stock', '>=', $qty)->decrement('stock', $qty)) Erp::reject('Stock changed. Review the sale.');
                    $lines[] = ['batch_id' => $batch->id, 'product_id' => $product->id, 'qty' => $qty, 'price' => (int) $product->price, 'cogs' => $cost, 'scan_code'=>$scan?:null];
                    $remaining -= $qty; $costRemaining -= $cost;
                    if ($remaining === 0) break;
                }
            }
            if ($cogs > Erp::MONEY_LIMIT || today()->toDateString() !== $saleDay) Erp::reject('The cost limit or pharmacy date changed. Review the sale.');
            $id = DB::table('sales')->insertGetId(['user_id' => $user->id, 'token' => $data['token'], 'sold' => now(),
                'total' => $total, 'paid' => $data['paid'], 'print_profile' => PrintProfile::snapshot()]);
            if (trim($data['rx'] ?? '') !== '' && $user->allows('prescriptions.manage')) DB::table('prescriptions')->insert(['sale_id' => $id, 'reference' => trim($data['rx'])]);
            foreach ($lines as $line) {
                $product = (int) $line['product_id']; unset($line['product_id']);
                $lineId = DB::table('lines')->insertGetId($line + ['sale_id' => $id]);
                Erp::movement($user, $product, (int) $line['batch_id'], 'sale:'.$lineId, -$line['qty'], -$line['cogs'], 'Sale #'.$id);
            }
            Erp::post($user, 'sale', (string) $id, 'Cash sale #'.$id, [1000 => $total, 4000 => -$total, 5000 => $cogs, 1200 => -$cogs]);
            return $id;
        });
    }

    /** Return only an identical receipt owned by this operator; token reuse is not a new sale. */
    private function recordedSale(User $user, array $data): ?int
    {
        $sale = DB::table('sales')->where('token', $data['token'])->first();
        if (!$sale) return null;
        $reject = fn() => Erp::reject('This sale reference was already used. Open sales history; do not retry it with a changed basket or payment.');
        if ((int) $sale->user_id !== (int) $user->id || !$user->allows('sales.view') || (int) $sale->total !== (int) $data['expected'] || (int) $sale->paid !== (int) $data['paid']) $reject();
        $stored = DB::table('lines as l')->join('batches as b', 'b.id', '=', 'l.batch_id')->where('l.sale_id', $sale->id)
            ->selectRaw('b.product_id, SUM(l.qty) as qty, MIN(l.price) as price, MAX(l.price) as max_price')->groupBy('b.product_id')->get()->keyBy('product_id');
        if ($stored->count() !== count($data['items'])) $reject();
        foreach ($data['items'] as $item) {
            $line = $stored->get((int) $item['id']);
            if (!$line || (int) $line->qty !== (int) $item['qty']) $reject();
            $scan=trim($item['scan']??''," \t\r\n");
            $storedScans=DB::table('lines as l')->join('batches as b','b.id','=','l.batch_id')->where('l.sale_id',$sale->id)->where('b.product_id',$item['id'])->pluck('l.scan_code');
            if ($storedScans->contains(fn($value)=>(string)$value!==$scan)) $reject();
            if (isset($item['price']) && ((int) $line->price !== (int) $item['price'] || (int) $line->max_price !== (int) $item['price'])) $reject();
        }
        $reference = (string) (DB::table('prescriptions')->where('sale_id', $sale->id)->value('reference') ?? '');
        if ($reference !== trim($data['rx'] ?? '')) $reject();
        return (int) $sale->id;
    }
}
