<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;

/** Single-location, whole-AFN perpetual inventory and double-entry ledger. */
class Erp
{
    public const MONEY_LIMIT = 1000000000000;
    public const QTY_LIMIT = 1000000000;

    /** Proportional half-up allocation, without floating point or overflow. */
    public static function allocate(int $value, int $qty, int $total): int
    {
        if (PHP_INT_SIZE < 8 || $value < 0 || $value > self::MONEY_LIMIT || $qty < 0 || $total < 1 || $qty > $total || $total > self::QTY_LIMIT) {
            throw new InvalidArgumentException('Invalid bounded allocation.');
        }
        return intdiv($value, $total) * $qty + intdiv(($value % $total) * $qty + intdiv($total, 2), $total);
    }

    public static function reject(string $message): never
    {
        throw ValidationException::withMessages(['erp' => $message]);
    }

    public static function manager(User $user): void
    {
        abort_unless($user->manager(), 403);
    }

    /** All stock and financial writers acquire this row first (one lock order). */
    public static function transaction(User $user, Closure $action): mixed
    {
        return DB::transaction(function () use ($user, $action) {
            $settings = DB::table('erp_settings')->where('id', 1)->lockForUpdate()->first();
            if (! $settings) {
                throw new LogicException('Run the ERP migration first.');
            }
            if ($settings->closed_through && today()->toDateString() <= $settings->closed_through) {
                self::reject('The current accounting date is closed. Check the server date.');
            }
            if (! $settings->started_at) {
                self::open($user);
            }
            return $action();
        }, 3);
    }

    private static function open(User $user): void
    {
        // Snapshot CURRENT stock only. Never fabricate historical cash or debt.
        $opening = 0;
        $stocks = DB::table('batches')->selectRaw('product_id, SUM(stock) AS qty, SUM(stock * cost) AS value')->groupBy('product_id')->get();
        foreach ($stocks as $stock) {
            self::bounds((int) $stock->qty, (int) $stock->value);
            DB::table('stock_balances')->insert(['product_id' => $stock->product_id, 'qty' => $stock->qty, 'value' => $stock->value]);
            self::movement($user, (int) $stock->product_id, null, 'opening:'.$stock->product_id, (int) $stock->qty, (int) $stock->value, 'Opening stock snapshot; review cost and expiry');
            $opening += (int) $stock->value;
        }
        self::post($user, 'opening', 'stock', 'Opening stock against unverified opening clearing', [1200 => $opening, 3900 => -$opening]);
        DB::table('erp_settings')->where('id', 1)->update(['started_at' => now()]);
    }

    private static function bounds(int $qty, int $value): void
    {
        if ($qty < 0 || $qty > self::QTY_LIMIT || $value < 0 || $value > self::MONEY_LIMIT) {
            self::reject('Stock quantity or value is outside the supported limit.');
        }
    }

    public static function pool(int $product): object
    {
        self::requireTransaction();
        if (! DB::table('products')->lockForUpdate()->find($product)) {
            self::reject('Unknown product.');
        }
        DB::table('stock_balances')->insertOrIgnore(['product_id' => $product, 'qty' => 0, 'value' => 0]);
        $pool = DB::table('stock_balances')->where('product_id', $product)->lockForUpdate()->first();
        if ((int) DB::table('batches')->where('product_id', $product)->sum('stock') !== (int) $pool->qty) {
            self::reject('Stock does not reconcile. Stop posting and investigate direct database edits.');
        }
        return $pool;
    }

    public static function issue(int $product, int $qty): int
    {
        $pool = self::pool($product);
        if ($qty < 1 || $qty > $pool->qty) {
            self::reject('Insufficient physical stock.');
        }
        $cost = self::allocate((int) $pool->value, $qty, (int) $pool->qty);
        DB::table('stock_balances')->where('product_id', $product)->update(['qty' => $pool->qty - $qty, 'value' => $pool->value - $cost]);
        return $cost;
    }

    public static function movement(User $user, int $product, ?int $batch, string $reference, int $qty, int $value, string $description): void
    {
        self::requireTransaction();
        DB::table('stock_movements')->insert(['product_id' => $product, 'batch_id' => $batch,
            'user_id' => $user->id, 'reference' => $reference, 'qty' => $qty, 'value' => $value,
            'description' => $description, 'posted_at' => now()]);
    }

    /** Positive signed amounts are debits; negative amounts are credits. */
    public static function post(User $user, string $source, string $reference, string $memo, array $amounts): ?int
    {
        self::requireTransaction();
        $amounts = array_filter($amounts, fn ($value) => $value !== 0);
        if (! $amounts) {
            return null; // Free stock still has an audited quantity movement.
        }
        $sum = 0;
        foreach ($amounts as $code => $amount) {
            if (! is_int($amount) || abs($amount) > self::MONEY_LIMIT || ! DB::table('accounts')->where('code', $code)->exists()) {
                self::reject('Invalid journal amount or account.');
            }
            $sum += $amount;
        }
        if ($sum !== 0 || count($amounts) < 2) {
            self::reject('Journal debits and credits must balance.');
        }
        if (DB::table('journals')->where('source', $source)->where('reference', $reference)->exists()) {
            self::reject('This transaction has already been posted.');
        }
        $id = DB::table('journals')->insertGetId(['source' => $source, 'reference' => $reference,
            'memo' => $memo, 'user_id' => $user->id, 'posted_at' => now()]);
        foreach ($amounts as $code => $amount) {
            DB::table('journal_lines')->insert(['journal_id' => $id, 'account_code' => $code,
                'debit' => max(0, $amount), 'credit' => max(0, -$amount)]);
        }
        return $id;
    }

    private static function requireTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('ERP posting requires a transaction.');
        }
    }

    private static function cashAvailable(int $amount): void
    {
        $cash = (int) DB::table('journal_lines')->where('account_code', 1000)->sum(DB::raw('debit - credit'));
        if ($amount > $cash) {
            self::reject('Insufficient recorded cash. Record and reconcile opening cash or funding first.');
        }
    }

    public static function purchase(User $user, array $input): int
    {
        self::manager($user);
        $data = Validator::make($input, [
            'token' => 'required|uuid', 'supplier_id' => 'required|integer|exists:suppliers,id',
            'invoice' => 'required|string|max:60', 'due_date' => 'required|date_format:Y-m-d',
            'paid' => 'required|integer|between:0,1000000000000', 'freight' => 'required|integer|between:0,1000000000',
            'lines' => 'required|array|min:1|max:100', 'lines.*.product_id' => 'required|integer|exists:products,id',
            'lines.*.lot' => 'required|string|max:60', 'lines.*.expiry' => 'required|date_format:Y-m-d|after:today',
            'lines.*.cost' => 'required|integer|between:0,1000000', 'lines.*.qty' => 'required|integer|between:1,1000000',
            'lines.*.discount' => 'required|integer|between:0,1000000000000',
        ])->validate();
        $data['invoice'] = trim($data['invoice']);
        if ($data['invoice'] === '') {
            self::reject('An invoice reference is required.');
        }
        return self::transaction($user, function () use ($user, $data) {
            if (DB::table('purchases')->where('token', $data['token'])->exists() ||
                DB::table('purchases')->where('supplier_id', $data['supplier_id'])->where('invoice', $data['invoice'])->exists() ||
                DB::table('batches')->where('supplier_id', $data['supplier_id'])->where('invoice', $data['invoice'])->exists()) {
                self::reject('This supplier invoice has already been received. Enter all its lines together.');
            }
            $net = 0;
            $units = 0;
            $keys = [];
            foreach ($data['lines'] as $line) {
                $key = $line['product_id'].'|'.strtolower(trim($line['lot']));
                if (isset($keys[$key]) || trim($line['lot']) === '') {
                    self::reject('Each product/lot must appear only once and have a lot reference.');
                }
                $keys[$key] = true;
                $base = (int) $line['cost'] * (int) $line['qty'] - (int) $line['discount'];
                if ($base < 0) {
                    self::reject('A line discount cannot exceed its gross value.');
                }
                $net += $base;
                $units += (int) $line['qty'];
            }
            $total = $net + (int) $data['freight'];
            if ($total > self::MONEY_LIMIT || (int) $data['paid'] > $total) {
                self::reject('Check the invoice total and payment.');
            }
            self::cashAvailable((int) $data['paid']);
            $id = DB::table('purchases')->insertGetId(['token' => $data['token'], 'supplier_id' => $data['supplier_id'],
                'invoice' => $data['invoice'], 'due_date' => $data['due_date'], 'paid' => $data['paid'],
                'freight' => $data['freight'], 'total' => $total, 'user_id' => $user->id, 'posted_at' => now()]);
            // Allocate freight by units, with the final line receiving the exact remainder.
            $freight = (int) $data['freight'];
            foreach (collect($data['lines'])->sortBy('product_id', SORT_NUMERIC) as $line) {
                $qty = (int) $line['qty'];
                $share = self::allocate($freight, $qty, $units);
                $freight -= $share;
                $units -= $qty;
                $value = (int) $line['cost'] * $qty - (int) $line['discount'] + $share;
                $pool = self::pool((int) $line['product_id']);
                self::bounds((int) $pool->qty + $qty, (int) $pool->value + $value);
                $batch = DB::table('batches')->insertGetId(['product_id' => $line['product_id'], 'supplier_id' => $data['supplier_id'],
                    'user_id' => $user->id, 'invoice' => $data['invoice'], 'lot' => trim($line['lot']), 'expiry' => $line['expiry'],
                    'cost' => $line['cost'], 'received' => $qty, 'stock' => $qty, 'arrived' => now(), 'purchase_id' => $id, 'receipt_value' => $value]);
                DB::table('stock_balances')->where('product_id', $line['product_id'])->update(['qty' => $pool->qty + $qty, 'value' => $pool->value + $value]);
                self::movement($user, (int) $line['product_id'], $batch, 'purchase:'.$batch, $qty, $value, 'Purchase #'.$id.' / '.$data['invoice']);
            }
            self::post($user, 'purchase', (string) $id, 'Supplier invoice '.$data['invoice'],
                [1200 => $total, 1000 => -(int) $data['paid'], 2000 => -($total - (int) $data['paid'])]);
            return $id;
        });
    }

    public static function pay(User $user, array $input): void
    {
        self::manager($user);
        $data = Validator::make($input, ['token' => 'required|uuid', 'purchase_id' => 'required|integer|exists:purchases,id',
            'amount' => 'required|integer|between:1,1000000000000'])->validate();
        self::transaction($user, function () use ($user, $data) {
            $purchase = DB::table('purchases')->lockForUpdate()->find($data['purchase_id']);
            if (DB::table('supplier_payments')->where('token', $data['token'])->exists()) {
                self::reject('This payment has already been recorded.');
            }
            $amount = (int) $data['amount'];
            if ($amount > $purchase->total - $purchase->paid) {
                self::reject('Payment exceeds the outstanding invoice balance.');
            }
            self::cashAvailable($amount);
            DB::table('supplier_payments')->insert($data + ['user_id' => $user->id, 'posted_at' => now()]);
            DB::table('purchases')->where('id', $purchase->id)->increment('paid', $amount);
            self::post($user, 'supplier-payment', $data['token'], 'Payment for purchase #'.$purchase->id, [2000 => $amount, 1000 => -$amount]);
        });
    }

    public static function withdraw(User $user, array $input): void
    {
        self::manager($user);
        $data = Validator::make($input, ['token' => 'required|uuid', 'batch_id' => 'required|integer|exists:batches,id',
            'qty' => 'required|integer|between:1,1000000000', 'reason' => 'required|string|min:3|max:150'])->validate();
        self::transaction($user, function () use ($user, $data) {
            if (DB::table('stock_movements')->where('reference', 'withdraw:'.$data['token'])->exists()) {
                self::reject('This withdrawal has already been posted.');
            }
            $batch = DB::table('batches')->lockForUpdate()->find($data['batch_id']);
            $qty = (int) $data['qty'];
            if ($qty > $batch->stock) {
                self::reject('Withdrawal exceeds the batch quantity.');
            }
            $cost = self::issue((int) $batch->product_id, $qty);
            DB::table('batches')->where('id', $batch->id)->decrement('stock', $qty);
            DB::table('withdrawals')->insert(['batch_id' => $batch->id, 'qty' => $qty, 'reason' => $data['reason'], 'user_id' => $user->id, 'removed' => now()]);
            self::movement($user, (int) $batch->product_id, (int) $batch->id, 'withdraw:'.$data['token'], -$qty, -$cost, $data['reason']);
            self::post($user, 'withdrawal', $data['token'], $data['reason'], [5100 => $cost, 1200 => -$cost]);
        });
    }

    public static function cash(User $user, array $input): void
    {
        self::manager($user);
        $data = Validator::make($input, ['token' => 'required|uuid', 'kind' => 'required|in:opening-cash,capital,drawings,expense',
            'amount' => 'required|integer|between:1,1000000000000', 'memo' => 'required|string|min:3|max:255'])->validate();
        self::transaction($user, function () use ($user, $data) {
            $amount = (int) $data['amount'];
            $out = in_array($data['kind'], ['drawings', 'expense'], true);
            if ($out) {
                self::cashAvailable($amount);
            }
            if ($data['kind'] === 'opening-cash' && DB::table('journals')->where('source', 'opening-cash')->exists()) {
                self::reject('Opening cash can be entered only once.');
            }
            $account = ['opening-cash' => 3900, 'capital' => 3000, 'drawings' => 3100, 'expense' => 6000][$data['kind']];
            self::post($user, $data['kind'], $data['token'], $data['memo'], [1000 => $out ? -$amount : $amount, $account => $out ? $amount : -$amount]);
        });
    }

    public static function writeDown(User $user, array $input): void
    {
        self::manager($user);
        $data = Validator::make($input, ['token' => 'required|uuid', 'product_id' => 'required|integer|exists:products,id',
            'nrv' => 'required|integer|between:0,1000000000000', 'reason' => 'required|string|min:3|max:150'])->validate();
        self::transaction($user, function () use ($user, $data) {
            $pool = self::pool((int) $data['product_id']);
            $loss = (int) $pool->value - (int) $data['nrv'];
            if ($pool->qty < 1 || $loss <= 0) {
                self::reject('Enter an estimated TOTAL net realisable value below the current carrying value.');
            }
            self::post($user, 'write-down', $data['token'], $data['reason'], [5200 => $loss, 1200 => -$loss]);
            DB::table('stock_balances')->where('product_id', $data['product_id'])->update(['value' => $data['nrv']]);
            self::movement($user, (int) $data['product_id'], null, 'write-down:'.$data['token'], 0, -$loss, $data['reason']);
        });
    }

    public static function close(User $user, array $input): void
    {
        self::manager($user);
        $data = Validator::make($input, ['through' => 'required|date_format:Y-m-d|before:today'])->validate();
        self::transaction($user, function () use ($user, $data) {
            $current = DB::table('erp_settings')->where('id', 1)->value('closed_through');
            if ($current && $data['through'] <= $current) {
                self::reject('The close date must advance. Closed periods cannot be reopened here.');
            }
            DB::table('erp_settings')->where('id', 1)->update(['closed_through' => $data['through']]);
            DB::table('period_closures')->insert(['closed_through' => $data['through'], 'user_id' => $user->id, 'posted_at' => now()]);
        });
    }
}
