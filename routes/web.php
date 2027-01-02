<?php

use App\Http\Controllers\ErpController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\SalesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/login', 'login')->name('login');
Route::post('/login', function (Request $request) {
    $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
    if (! Auth::attempt($credentials)) {
        return back()->withErrors(['email' => 'Check your email and password.']);
    }
    $request->session()->regenerate();
    return redirect('/');
})->middleware('throttle:8,1');

Route::middleware('auth')->group(function () {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    });
    Route::get('/', [SalesController::class, 'dashboard']);
    Route::get('/pos', [SalesController::class, 'pos']);
    Route::post('/sales', [SalesController::class, 'sell']);
    Route::get('/sales', [SalesController::class, 'history']);
    Route::get('/sales/{id}', [SalesController::class, 'receipt'])->whereNumber('id');
    Route::get('/prescriptions', [PrescriptionController::class, 'index']);
    Route::get('/prescriptions/{id}', [PrescriptionController::class, 'show'])->whereNumber('id');
    Route::post('/prescriptions/{id}', [PrescriptionController::class, 'verify'])->whereNumber('id');
    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::post('/inventory', [InventoryController::class, 'create']);
    Route::post('/inventory/{id}', [InventoryController::class, 'price'])->whereNumber('id');
    Route::get('/suppliers', [InventoryController::class, 'suppliers']);
    Route::post('/suppliers', [InventoryController::class, 'addSupplier']);
    Route::get('/stock', [InventoryController::class, 'stock']);
    Route::post('/stock', [InventoryController::class, 'receive']);
    Route::post('/withdraw', [InventoryController::class, 'withdraw']);
    Route::get('/purchases', [ErpController::class, 'purchases']);
    Route::post('/purchases', [ErpController::class, 'receive']);
    Route::post('/purchases/pay', [ErpController::class, 'pay']);
    Route::get('/finance', [ErpController::class, 'finance']);
    Route::post('/finance/open', [ErpController::class, 'open']);
    Route::post('/finance/cash', [ErpController::class, 'cash']);
    Route::post('/finance/close', [ErpController::class, 'close']);
    Route::get('/stock-ledger', [ErpController::class, 'inventory']);
    Route::post('/stock-ledger/write-down', [ErpController::class, 'writeDown']);
});
