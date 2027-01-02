<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('staff:add {role=manager}', function () {
    $data = [
        'name' => $this->ask('Full name'),
        'email' => $this->ask('Login email'),
        'role' => $this->argument('role'),
        'password' => $this->secret('Choose a password (12 or more characters)'),
    ];
    $v = validator($data, [
        'name' => 'required|string|max:100', 'email' => 'required|email|max:150|unique:users',
        'role' => 'required|in:manager,cashier', 'password' => 'required|string|min:12|max:72',
    ]);
    if ($v->fails()) { $this->error($v->errors()->first()); return 1; }
    User::create($data);
    $this->info('Account created.');
});

require __DIR__.'/rx-console.php';
