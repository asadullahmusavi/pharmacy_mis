<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController
{
    private function manager(): void
    {
        abort_unless(auth()->user()->manager(), 403);
    }

    public function index()
    {
        return view('inventory', ['products' => Catalog::products()]);
    }

    private function prices(): array
    {
        return ['price' => 'required|integer|between:1,1000000', 'minimum' => 'required|integer|between:0,1000000',
            'restricted' => 'required|boolean'];
    }

    public function create(Request $request)
    {
        $this->manager();
        $data = $request->validate($this->prices() + [
            'sku' => 'required|string|max:60|unique:products', 'name' => 'required|string|max:150',
            'unit' => 'required|string|max:50',
        ]);
        DB::transaction(function () use ($data) {
            $data['unit_id'] = Catalog::unitId($data['unit']);
            unset($data['unit']);
            DB::table('products')->insert($data);
        });

        return back()->with('status', 'Product added. Receive a batch to make it available.');
    }

    public function price(Request $request, int $id)
    {
        $this->manager();
        DB::table('products')->where('id', $id)->update($request->validate($this->prices()));

        return back()->with('status', 'Product updated.');
    }

    public function suppliers()
    {
        $this->manager();

        return view('suppliers', ['suppliers' => DB::table('suppliers')->orderBy('name')->get()]);
    }

    public function addSupplier(Request $request)
    {
        $this->manager();
        DB::table('suppliers')->insert($request->validate([
            'name' => 'required|string|max:100|unique:suppliers', 'city' => 'required|string|max:80',
            'phone' => ['nullable', 'regex:/^(?:\+93|0)[2-7][0-9]{8}$/'],
        ]));

        return back()->with('status', 'Supplier added.');
    }

    public function stock()
    {
        $this->manager();

        return view('stock', [
            'products' => Catalog::products(), 'suppliers' => DB::table('suppliers')->orderBy('name')->get(),
            'batches' => Catalog::batches()->paginate(50),
            'removed' => DB::table('withdrawals as w')->join('batches as b', 'b.id', '=', 'w.batch_id')
                ->join('products as p', 'p.id', '=', 'b.product_id')->join('users as u', 'u.id', '=', 'w.user_id')
                ->select('w.*', 'b.lot', 'p.name', 'u.name as staff')->latest('w.id')->limit(25)->get(),
        ]);
    }

    public function receive(Request $request)
    {
        $this->manager();
        $data = $request->validate([
            'supplier_id' => 'required|integer|exists:suppliers,id', 'product_id' => 'required|integer|exists:products,id',
            'invoice' => 'required|string|max:60', 'lot' => 'required|string|max:60',
            'expiry' => 'required|date_format:Y-m-d|after:today', 'cost' => 'required|integer|between:0,1000000',
            'received' => 'required|integer|between:1,1000000',
        ]);
        try {
            DB::table('batches')->insert($data + [
                'stock' => $data['received'], 'arrived' => now(), 'user_id' => auth()->id(),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return back()->withInput()->withErrors(['invoice' => 'This invoice line was already received.']);
        }

        return back()->with('status', 'Stock received.');
    }

    public function withdraw(Request $request)
    {
        $this->manager();
        $data = $request->validate(['batch_id' => 'required|integer', 'qty' => 'required|integer|min:1',
            'reason' => 'required|string|min:3|max:150']);
        DB::transaction(function () use ($data) {
            $batch = DB::table('batches')->where('id', $data['batch_id'])->where('stock', '>=', $data['qty']);
            if (! $batch->decrement('stock', $data['qty'])) {
                throw ValidationException::withMessages(['qty' => 'Check the remaining quantity.']);
            }
            DB::table('withdrawals')->insert($data + ['user_id' => auth()->id(), 'removed' => now()]);
        });

        return back()->with('status', 'Withdrawal recorded.');
    }
}
