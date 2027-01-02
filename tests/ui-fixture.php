<?php

// Disposable browser-test database only; never seed the user's local register.
if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== '/tmp/pharmacy-ui.sqlite') {
    throw new RuntimeException('UI fixtures require the isolated /tmp/pharmacy-ui.sqlite testing database.');
}
if (file_exists('/tmp/pharmacy-ui.sqlite') && filesize('/tmp/pharmacy-ui.sqlite') > 0) {
    throw new RuntimeException('UI fixture database must be empty.');
}
touch('/tmp/pharmacy-ui.sqlite');
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if ($app->configurationIsCached() || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== '/tmp/pharmacy-ui.sqlite') {
    throw new RuntimeException('Unsafe browser-test database configuration.');
}
if (Illuminate\Support\Facades\Artisan::call('migrate', ['--force'=>true])) {
    throw new RuntimeException(Illuminate\Support\Facades\Artisan::output());
}
foreach (['manager','cashier'] as $role) {
    App\Models\User::create(['name'=>'UI '.ucfirst($role), 'email'=>'ui.'.$role.'@example.test', 'role'=>$role, 'password'=>'UI-test-only-2027!']);
}
(new Database\Seeders\DatabaseSeeder)->run();
$manager=App\Models\User::where('role','manager')->firstOrFail();
App\Services\Erp::purchase($manager, [
    'token'=>(string) Illuminate\Support\Str::uuid(), 'supplier_id'=>1, 'invoice'=>'UI-DEMO-1001',
    'due_date'=>today()->subDays(5)->toDateString(), 'paid'=>0, 'freight'=>10,
    'lines'=>[['product_id'=>1,'lot'=>'UI-DEMO-A','expiry'=>today()->addDays(90)->toDateString(),'cost'=>17,'qty'=>10,'discount'=>0]],
]);
echo "PASS isolated browser fixtures ready\n";
