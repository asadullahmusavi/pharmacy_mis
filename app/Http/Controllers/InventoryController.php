<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use App\Services\Erp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        abort_unless(DB::table('products')->where('id', $id)->exists(), 404);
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
            'token' => 'required|uuid', 'supplier_id' => 'required|integer|exists:suppliers,id',
            'product_id' => 'required|integer|exists:products,id', 'invoice' => 'required|string|max:60',
            'lot' => 'required|string|max:60', 'expiry' => 'required|date_format:Y-m-d|after:today',
            'cost' => 'required|integer|between:0,1000000', 'received' => 'required|integer|between:1,1000000',
        ]);
        Erp::purchase($request->user(), [
            'token' => $data['token'], 'supplier_id' => $data['supplier_id'], 'invoice' => $data['invoice'],
            'due_date' => today()->addDays(30)->toDateString(), 'paid' => 0, 'freight' => 0,
            'lines' => [['product_id' => $data['product_id'], 'lot' => $data['lot'], 'expiry' => $data['expiry'],
                'cost' => $data['cost'], 'qty' => $data['received'], 'discount' => 0]],
        ]);
        return back()->with('status', 'Stock and supplier payable posted. Record payment in Purchases.');
    }

    public function withdraw(Request $request)
    {
        Erp::withdraw($request->user(), $request->all());
        return back()->with('status', 'Withdrawal and inventory loss posted.');
    }
}
