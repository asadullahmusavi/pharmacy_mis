<?php

use App\Models\User;
use App\Services\Catalog;
use App\Services\Checkout;
use App\Services\Erp;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if ($app->configurationIsCached()) {
    throw new RuntimeException('Clear configuration cache first.');
}
if (in_array('--mysql', $argv, true)) {
    config(['database.default' => 'mysql', 'database.connections.mysql.database' => 'pharmacy_mis_test', 'database.connections.mysql.url' => null]);
    DB::purge('mysql');
    if (DB::selectOne('SELECT DATABASE() AS db')->db !== 'pharmacy_mis_test' || DB::select('SHOW TABLES')) {
        throw new RuntimeException('Use an empty pharmacy_mis_test database.');
    }
} else {
    config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
    DB::purge('sqlite');
}
if (Artisan::call('migrate', ['--force' => true])) {
    throw new RuntimeException(Artisan::output());
}

function verify(bool $condition, string $label): void
{
    if (! $condition) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}
function rejects(Closure $action, string $label): void
{
    try {
        $action();
    } catch (ValidationException $e) {
        verify(true, $label);
        return;
    }
    throw new RuntimeException($label);
}

foreach (['manager', 'cashier'] as $role) {
    $users[$role] = User::create(['role' => $role, 'name' => $role, 'email' => "$role@example.test", 'password' => Str::random(24)]);
}
(new DatabaseSeeder)->run();
$service = app(Checkout::class);
$manager = $users['manager'];
$cashier = $users['cashier'];
$batch = DB::table('batches')->where('product_id', 1)->first();
// Fixtures must use the same atomic receipt path after the ERP has started.
$receipt = Erp::purchase($manager, [
    'token' => (string) Str::uuid(), 'supplier_id' => $batch->supplier_id, 'invoice' => 'TEST-EARLY-LOT',
    'due_date' => today()->addDays(30)->toDateString(), 'paid' => 0, 'freight' => 0,
    'lines' => [['product_id' => 1, 'lot' => 'First', 'expiry' => today()->addDay()->toDateString(),
        'cost' => $batch->cost, 'qty' => 1, 'discount' => 0]],
]);
$first = DB::table('batches')->where('purchase_id', $receipt)->value('id');
$start = DB::table('batches')->sum('stock');
$cart = ['token' => Str::uuid()->toString(), 'items' => [['id' => 1, 'qty' => 2]], 'expected' => 50, 'paid' => 50];
rejects(fn () => $service->sell($cashier, array_replace($cart, ['paid' => 49])), 'underpayment');
rejects(fn () => $service->sell($cashier, array_replace($cart, ['expected' => 25])), 'stale price');
rejects(fn () => $service->sell($manager, array_replace($cart, ['items' => [['id' => 1, 'qty' => 2], ['id' => 2, 'qty' => 9999]]])), 'overselling');
verify(DB::table('batches')->sum('stock') == $start, 'rollback of all lines');
$sale = $service->sell($cashier, $cart);
verify(DB::table('lines')->where('sale_id', $sale)->count() === 2 && DB::table('batches')->find($first)->stock == 0, 'earliest expiry and split batch');
rejects(fn () => $service->sell($cashier, $cart), 'duplicate submission');
verify(DB::table('batches')->sum('stock') == $start - 2, 'duplicate leaves stock intact');
$cart = ['token' => Str::uuid()->toString(), 'items' => [['id' => 10, 'qty' => 1]], 'expected' => 65, 'paid' => 65];
rejects(fn () => $service->sell($manager, $cart), 'expired stock');
$cart = ['token' => Str::uuid()->toString(), 'items' => [['id' => 6, 'qty' => 1]], 'expected' => 95, 'paid' => 95];
rejects(fn () => $service->sell($manager, $cart), 'missing prescription reference');
$cart['rx'] = 'TEST';
rejects(fn () => $service->sell($cashier, $cart), 'cashier restriction');
verify($service->sell($manager, $cart) > 0, 'manager with reference');

verify(DB::table('prescriptions')->where('reference', 'TEST')->count() === 1, 'prescription reference linked once');
verify(Catalog::dispensed($sale)->first()->qty == 2, 'dispensed items consolidated across lots');
$unit = Catalog::unitId('Box');
verify($unit === Catalog::unitId('Box'), 'shared units');
$forecast = Catalog::replenishment(collect([(object) ['id' => 999, 'stock' => 2, 'minimum' => 10]]));
verify($forecast->first()->suggested === 8 && $forecast->first()->coverage === null, 'reorder floor without sales');
