<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'pharmacy mis') {
    throw new RuntimeException('Expected local MySQL database "pharmacy mis".');
}
if (in_array('--create-manager', $argv, true)) {
    if (User::where('role', 'manager')->exists()) {
        exit(0);
    }
    if (User::exists() || ! $app->environment('local') ||
        config('database.connections.mysql.host') !== '127.0.0.1' ||
        config('database.connections.mysql.url')) {
        throw new RuntimeException('Automatic manager creation requires a fresh local installation.');
    }
    $password = bin2hex(random_bytes(12));
    $manager = User::create([
        'name' => 'Pharmacy Manager',
        'email' => 'manager@pharmacy.test',
        'role' => 'manager',
        'password' => $password,
    ]);
    echo "\nSave this first login now. The password is displayed once.\n";
    echo "Email: {$manager->email}\nPassword: {$password}\n\n";
} elseif (in_array('--manager', $argv, true)) {
    echo User::where('role', 'manager')->exists() ? 'ready' : 'missing';
} else {
    echo config('app.key') ? 'ready' : 'missing';
}
