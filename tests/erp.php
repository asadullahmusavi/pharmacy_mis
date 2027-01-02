<?php

// This bootstrap creates an isolated in-memory database, or an explicitly empty
// pharmacy_mis_test with --mysql. It also runs all existing checkout regressions.
require __DIR__.'/checkout.php';

use App\Http\Controllers\ErpController;
use App\Services\Erp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpKernel\Exception\HttpException;

function denied(Closure $action, string $name): void
{
    try {
        $action();
    } catch (HttpException $e) {
        verify($e->getStatusCode() === 403, $name);
        return;
    }
    throw new RuntimeException($name);
}
function accountBalance(int $code): int
{
    return (int) DB::table('journal_lines')->where('account_code', $code)->sum(DB::raw('debit-credit'));
}
$pid = DB::table('products')->insertGetId(['sku' => 'ERP-TEST', 'name' => 'ERP test product',
    'unit_id' => \App\Services\Catalog::unitId('ERP unit'), 'price' => 50, 'minimum' => 5, 'restricted' => false]);
$supplier = (int) DB::table('suppliers')->value('id');
$input = ['token' => (string) Str::uuid(), 'supplier_id' => $supplier, 'invoice' => 'ERP-001',
    'due_date' => today()->addDays(30)->toDateString(), 'paid' => 0, 'freight' => 10,
    'lines' => [['product_id' => $pid, 'lot' => 'LATER', 'expiry' => today()->addDays(90)->toDateString(), 'cost' => 10, 'qty' => 10, 'discount' => 10]]];
denied(fn () => Erp::purchase($cashier, $input), 'cashier cannot receive purchases');
$purchase = Erp::purchase($manager, $input);
verify((int) DB::table('purchases')->find($purchase)->total === 100, 'discount plus capitalized freight');
verify((int) DB::table('stock_balances')->where('product_id', $pid)->value('value') === 100, 'purchase stock carrying value');
rejects(fn () => Erp::purchase($manager, $input), 'duplicate invoice and token rejected');
$input['token'] = (string) Str::uuid();
rejects(fn () => Erp::purchase($manager, $input), 'duplicate invoice with new token rejected');
$input['invoice'] = 'ERP-002';
$input['freight'] = 0;
$input['lines'][0] = ['product_id' => $pid, 'lot' => 'EARLY', 'expiry' => today()->addDays(10)->toDateString(), 'cost' => 30, 'qty' => 10, 'discount' => 0];
Erp::purchase($manager, $input);
$cashBefore = accountBalance(1000);
$sale = $service->sell($cashier, ['token' => (string) Str::uuid(), 'items' => [['id' => $pid, 'qty' => 5]], 'expected' => 250, 'paid' => 1000]);
$line = DB::table('lines')->where('sale_id', $sale)->first();
verify((int) $line->cogs === 100, 'moving-average COGS differs from selected physical batch cost');
verify(DB::table('batches')->find($line->batch_id)->lot === 'EARLY', 'physical FEFO independent of financial average');
verify(accountBalance(1000) - $cashBefore === 250, 'cash posting excludes change');
$pool = DB::table('stock_balances')->where('product_id', $pid)->first();
verify((int) $pool->qty === 15 && (int) $pool->value === 300, 'remaining weighted-average valuation');
$payment = ['token' => (string) Str::uuid(), 'purchase_id' => $purchase, 'amount' => 101];
rejects(fn () => Erp::pay($manager, $payment), 'supplier overpayment rejected');
$payment['amount'] = 40;
Erp::pay($manager, $payment);
verify((int) DB::table('purchases')->find($purchase)->paid === 40, 'partial supplier settlement');
rejects(fn () => Erp::pay($manager, $payment), 'duplicate supplier payment rejected');
$withdraw = ['token' => (string) Str::uuid(), 'batch_id' => $line->batch_id, 'qty' => 2, 'reason' => 'Test damaged stock'];
Erp::withdraw($manager, $withdraw);
verify(accountBalance(5100) === 40, 'stock loss posted at carrying value');
rejects(fn () => Erp::withdraw($manager, $withdraw), 'duplicate withdrawal rejected');
$down = ['token' => (string) Str::uuid(), 'product_id' => $pid, 'nrv' => 200, 'reason' => 'Documented test NRV'];
Erp::writeDown($manager, $down);
verify(accountBalance(5200) === 60, 'NRV reduction recognized as expense');
$pool = DB::table('stock_balances')->where('product_id', $pid)->first();
verify((int) $pool->qty === 13 && (int) $pool->value === 200, 'write-down leaves physical quantities unchanged');
rejects(fn () => Erp::writeDown($manager, $down), 'duplicate or non-decreasing write-down rejected');
$bad = $input;
$bad['token'] = (string) Str::uuid();
$bad['invoice'] = 'ERP-INVALID';
$bad['lines'][0]['discount'] = 999999;
$before = DB::table('purchases')->count();
rejects(fn () => Erp::purchase($manager, $bad), 'discount above line value rejected');
verify(DB::table('purchases')->count() === $before, 'failed purchase leaves no header');
$bad['lines'][0]['discount'] = 0;
$bad['lines'][0]['expiry'] = today()->toDateString();
rejects(fn () => Erp::purchase($manager, $bad), 'expiry-day receipt blocked');
$bad['lines'][0]['expiry'] = today()->addDays(20)->toDateString();
$bad['lines'][] = $bad['lines'][0];
rejects(fn () => Erp::purchase($manager, $bad), 'duplicate product lot within invoice blocked');
rejects(fn () => Erp::cash($manager, ['token' => (string) Str::uuid(), 'kind' => 'expense', 'amount' => 1000000000000, 'memo' => 'Too much cash']), 'unfunded cash expense blocked');
$capital = ['token' => (string) Str::uuid(), 'kind' => 'capital', 'amount' => 1000, 'memo' => 'Test owner contribution'];
Erp::cash($manager, $capital);
rejects(fn () => Erp::cash($manager, $capital), 'duplicate cash posting blocked');
verify(accountBalance(3000) === -1000, 'owner contribution is equity not revenue');
$before = DB::table('journals')->count();
rejects(fn () => Erp::transaction($manager, fn () => Erp::post($manager, 'test', 'bad', 'Unbalanced', [1000 => 1, 4000 => -2])), 'unbalanced journal rejected');
verify(DB::table('journals')->count() === $before, 'unbalanced posting is atomic');
verify((int) DB::table('journal_lines')->sum('debit') === (int) DB::table('journal_lines')->sum('credit'), 'global trial balance');
foreach (DB::table('journals')->get() as $journal) {
    verify((int) DB::table('journal_lines')->where('journal_id', $journal->id)->sum(DB::raw('debit-credit')) === 0, 'balanced journal #'.$journal->id);
}
verify(accountBalance(1200) === (int) DB::table('stock_balances')->sum('value'), 'inventory subledger reconciles to general ledger');
verify(-accountBalance(2000) === (int) DB::table('purchases')->sum(DB::raw('total-paid')), 'supplier subledger reconciles to general ledger');
foreach (DB::table('stock_balances')->get() as $balance) {
    verify((int) $balance->qty === (int) DB::table('batches')->where('product_id', $balance->product_id)->sum('stock'), 'physical and book quantity #'.$balance->product_id);
    verify((int) $balance->value === (int) DB::table('stock_movements')->where('product_id', $balance->product_id)->sum('value'), 'movement value trail #'.$balance->product_id);
}
Erp::close($manager, ['through' => today()->subDay()->toDateString()]);
rejects(fn () => Erp::close($manager, ['through' => today()->subDays(2)->toDateString()]), 'closed period cannot regress');
DB::table('erp_settings')->where('id', 1)->update(['closed_through' => today()->toDateString()]);
rejects(fn () => Erp::cash($manager, array_replace($capital, ['token' => (string) Str::uuid()])), 'closed current accounting date rejects posting');
DB::table('erp_settings')->where('id', 1)->update(['closed_through' => today()->subDay()->toDateString()]);
auth()->setUser($manager);
view()->share('errors', new ViewErrorBag());
$controller = app(ErpController::class);
foreach (['purchases' => fn () => $controller->purchases(), 'inventory' => fn () => $controller->inventory(),
    'finance' => fn () => $controller->finance(Request::create('/finance'))] as $name => $render) {
    verify(strlen($render()->render()) > 1000, 'render '.$name.' ERP screen');
}
auth()->setUser($cashier);
denied(fn () => $controller->finance(Request::create('/finance')), 'cashier cannot read finance');
echo "PASS ERP integration suite complete\n";
