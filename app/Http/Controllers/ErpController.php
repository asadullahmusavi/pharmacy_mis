<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use App\Services\Erp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ErpController
{
    private function manager(): void
    {
        Erp::manager(auth()->user());
    }

    public function purchases()
    {
        $this->manager();
        $purchases = DB::table('purchases as p')->join('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->select('p.*', 's.name as supplier')->latest('p.id')->paginate(30);
        return view('erp.purchases', ['purchases' => $purchases, 'products' => Catalog::products(),
            'suppliers' => DB::table('suppliers')->orderBy('name')->get()]);
    }

    public function receive(Request $request)
    {
        $id = Erp::purchase($request->user(), $request->all());
        return redirect('/purchases')->with('status', 'Purchase #'.$id.' posted to stock and the ledger.');
    }

    public function pay(Request $request)
    {
        Erp::pay($request->user(), $request->all());
        return back()->with('status', 'Supplier payment posted.');
    }

    public function finance(Request $request)
    {
        $this->manager();
        return DB::transaction(function () use ($request) {
        DB::table('erp_settings')->where('id', 1)->sharedLock()->first();
        $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|before_or_equal:today']);
        $from = $request->input('from') ?: today()->startOfMonth()->toDateString();
        $to = $request->input('to') ?: today()->toDateString();
        if ($from > $to) {
            Erp::reject('The start date must not follow the end date.');
        }
        $end = $to.' 23:59:59';
        $ledger = DB::table('journal_lines as l')->join('journals as j', 'j.id', '=', 'l.journal_id');
        $balances = (clone $ledger)->where('j.posted_at', '<=', $end)->groupBy('l.account_code')
            ->selectRaw('l.account_code, SUM(l.debit) AS debit, SUM(l.credit) AS credit')->get()->keyBy('account_code');
        $period = (clone $ledger)->whereBetween('j.posted_at', [$from.' 00:00:00', $end])->groupBy('l.account_code')
            ->selectRaw('l.account_code, SUM(l.debit - l.credit) AS balance')->pluck('balance', 'account_code');
        $accounts = DB::table('accounts')->orderBy('code')->get()->map(function ($account) use ($balances) {
            $row = $balances[$account->code] ?? null;
            $account->debit = (int) ($row->debit ?? 0);
            $account->credit = (int) ($row->credit ?? 0);
            $account->balance = $account->debit - $account->credit;
            return $account;
        });
        $byCode = $accounts->keyBy('code');
        $revenue = -(int) ($period[4000] ?? 0);
        $gross = $revenue - (int) ($period[5000] ?? 0);
        $expenses = $accounts->where('type', 'expense')->sum(fn ($a) => (int) ($period[$a->code] ?? 0));
        $profit = $revenue - $expenses;
        $assets = $accounts->where('type', 'asset')->sum('balance');
        $liabilities = -$accounts->where('type', 'liability')->sum('balance');
        $equity = -$accounts->where('type', 'equity')->sum('balance');
        $retained = -$accounts->whereIn('type', ['revenue', 'expense'])->sum('balance');
        $cashbook = (clone $ledger)->where('l.account_code', 1000)->whereBetween('j.posted_at', [$from.' 00:00:00', $end])
            ->select('j.*', 'l.debit', 'l.credit')->latest('j.id')->paginate(30)->withQueryString();
        // Ageing is explicitly CURRENT, not silently mixed with the report's as-of date.
        $payables = DB::table('purchases as p')->join('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->whereColumn('p.total', '>', 'p.paid')->select('p.*', 's.name as supplier')->orderBy('due_date')->get();
        $ageing = ['Not overdue' => 0, '1-30 days' => 0, '31-60 days' => 0, '61-90 days' => 0, '90+ days' => 0];
        foreach ($payables as $p) {
            $days = (int) floor((today()->getTimestamp() - \Carbon\Carbon::parse($p->due_date)->startOfDay()->getTimestamp()) / 86400);
            $bucket = $days <= 0 ? 'Not overdue' : ($days <= 30 ? '1-30 days' : ($days <= 60 ? '31-60 days' : ($days <= 90 ? '61-90 days' : '90+ days')));
            $ageing[$bucket] += (int) $p->total - (int) $p->paid;
        }
        $currentInventory = (int) DB::table('journal_lines')->where('account_code', 1200)->sum(DB::raw('debit-credit'));
        $currentPayable = (int) DB::table('journal_lines')->where('account_code', 2000)->sum(DB::raw('credit-debit'));
        $reconciled = $currentInventory === (int) DB::table('stock_balances')->sum('value') && $currentPayable === array_sum($ageing);
        $journalEntries = (clone $ledger)->join('accounts as a', 'a.code', '=', 'l.account_code')
            ->whereBetween('j.posted_at', [$from.' 00:00:00', $end])
            ->select('j.id', 'j.posted_at', 'j.source', 'j.reference', 'j.memo', 'j.user_id', 'a.name', 'l.account_code', 'l.debit', 'l.credit')
            ->latest('j.id')->orderBy('l.id')->limit(100)->get();
        $settings = DB::table('erp_settings')->where('id', 1)->first();
        return view('erp.finance', compact('from', 'to', 'accounts', 'byCode', 'revenue', 'gross', 'profit', 'assets',
            'liabilities', 'equity', 'retained', 'cashbook', 'ageing', 'reconciled', 'settings', 'journalEntries'));
        });
    }

    public function inventory()
    {
        $this->manager();
        $physical = DB::table('batches')->selectRaw('product_id, SUM(stock) AS physical,
            SUM(CASE WHEN expiry > ? THEN stock ELSE 0 END) AS usable', [today()->toDateString()])->groupBy('product_id');
        $balances = DB::table('products as p')->leftJoin('stock_balances as s', 's.product_id', '=', 'p.id')
            ->leftJoinSub($physical, 'b', 'b.product_id', '=', 'p.id')
            ->selectRaw('p.id, p.name, p.sku, COALESCE(s.qty,0) AS qty, COALESCE(s.value,0) AS value,
                COALESCE(b.physical,0) AS physical, COALESCE(b.usable,0) AS usable')->orderBy('p.name')->get();
        $movements = DB::table('stock_movements as m')->join('products as p', 'p.id', '=', 'm.product_id')
            ->join('users as u', 'u.id', '=', 'm.user_id')->leftJoin('batches as b', 'b.id', '=', 'm.batch_id')
            ->select('m.*', 'p.name', 'u.name as staff', 'b.lot')->latest('m.id')->paginate(50);
        return view('erp.inventory', compact('balances', 'movements'));
    }

    public function open(Request $request)
    {
        $this->manager();
        Erp::transaction($request->user(), fn () => null);
        return back()->with('status', 'Opening stock snapshot initialized. Review opening clearing and record counted opening cash.');
    }

    public function cash(Request $request)
    {
        Erp::cash($request->user(), $request->all());
        return back()->with('status', 'Cash entry posted.');
    }

    public function writeDown(Request $request)
    {
        Erp::writeDown($request->user(), $request->all());
        return back()->with('status', 'Inventory write-down posted; physical quantities are unchanged.');
    }

    public function close(Request $request)
    {
        Erp::close($request->user(), $request->all());
        return back()->with('status', 'Period closed and closure recorded.');
    }
}
