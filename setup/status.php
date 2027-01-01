<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'pharmacy mis') {
    throw new RuntimeException('Expected local MySQL database "pharmacy mis".');
}
if (in_array('--manager', $argv, true)) {
    echo User::where('role', 'manager')->exists() ? 'ready' : 'missing';
} else {
    echo config('app.key') ? 'ready' : 'missing';
}
