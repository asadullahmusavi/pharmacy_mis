@extends('layout', ['title' => 'Stock ledger'])
@section('content')
<div class="kpi-grid">
<x-kpi label="Inventory carrying value" :value="number_format($balances->sum('value'))" hint="Book value, including unwithdrawn expired stock" icon="boxes" :currency="true" tone="accent"/>
<x-kpi label="Products available" :value="number_format($balances->where('usable','>',0)->count())" hint="Products with usable stock" icon="circle-check"/>
<x-kpi label="Products with expired stock" :value="number_format($balances->filter(fn($b)=>$b->physical>$b->usable)->count())" hint="Review batches and document withdrawals" icon="bell" tone="warn"/>
<x-kpi label="Quantity differences" :value="number_format($balances->filter(fn($b)=>$b->qty!=$b->physical)->count())" hint="Products needing reconciliation or initialization" icon="clipboard-list" :tone="$balances->contains(fn($b)=>$b->qty!=$b->physical)?'bad':''"/>
</div>
<div class="quick-links"><a href="/stock">Batch register & withdrawals</a><a href="/purchases">Receive a supplier invoice</a><a href="#stock-movements">Movement history</a><a href="#stock-write-down">Inventory write-down</a></div>
<section><div class="section-heading"><div><h2>Quantity & valuation reconciliation</h2><p class="helper">Book value includes unsold expired stock until a documented withdrawal or write-down. Expired batches cannot be sold.</p></div></div>
<div class="toolbar"><div class="search-control"><x-icon name="search"/><input type="search" data-table-search="valuation-table" placeholder="Search product or SKU" aria-label="Search stock valuation"></div><span class="helper" data-count-for="valuation-table" role="status"></span></div>
<div class="table table-scroll"><table id="valuation-table"><thead><tr><th scope="col">Product / SKU</th><th scope="col" class="num">Book quantity</th><th scope="col" class="num">Physical</th><th scope="col" class="num">Usable</th><th scope="col" class="num">Expired</th><th scope="col" class="num">Book value AFN</th><th scope="col" class="num">Average AFN/unit</th><th scope="col">Status</th></tr></thead><tbody>
@forelse($balances as $b)<tr data-search-row><td><b>{{ $b->name }}</b><small>{{ $b->sku }}</small></td><td class="num">{{ number_format($b->qty) }}</td><td class="num">{{ number_format($b->physical) }}</td><td class="num">{{ number_format($b->usable) }}</td><td class="num">{{ number_format($b->physical-$b->usable) }}</td><td class="num"><b>{{ number_format($b->value) }}</b></td><td class="num">{{ $b->qty ? number_format($b->value/$b->qty,2) : '—' }}</td><td><span class="tag {{ $b->qty==$b->physical?'':'bad' }}">{{ $b->qty==$b->physical?'Matched':'Review / initialize' }}</span></td></tr>
@empty<tr><td colspan="8" class="empty-state"><h3>No stock to review yet</h3><p>Add products and receive stock, then initialize the ledger in Finance.</p></td></tr>@endforelse
</tbody></table></div><p class="notice" data-empty-for="valuation-table" hidden>No matching products. Try a different name or SKU.</p><p class="table-help">Average unit cost is informational. Monetary postings use whole AFN with exact final depletion.</p></section>
<section id="stock-movements"><div class="section-heading"><div><h2>Stock movement history</h2><p class="helper">Every receipt, sale, withdrawal and value adjustment keeps its reference, time and staff member.</p></div><span class="tag neutral">{{ number_format($movements->total()) }} movements</span></div>
<div class="table"><table><thead><tr><th scope="col">Date</th><th scope="col">Product / lot</th><th scope="col">Reference</th><th scope="col" class="num">Quantity +/−</th><th scope="col" class="num">Value +/− AFN</th><th scope="col">Reason / staff</th></tr></thead><tbody>
@forelse($movements as $m)<tr><td>{{ $m->posted_at }}</td><td><b>{{ $m->name }}</b><small>{{ $m->lot ?: 'Product valuation' }}</small></td><td>{{ $m->reference }}</td><td class="num">{{ $m->qty>0?'+':'' }}{{ number_format($m->qty) }}</td><td class="num">{{ $m->value>0?'+':'' }}{{ number_format($m->value) }}</td><td>{{ $m->description }}<small>{{ $m->staff }}</small></td></tr>
@empty<tr><td colspan="6" class="empty-state"><h3>No movements recorded</h3><p>Initialize the ledger in Finance to create the opening stock snapshot.</p><a href="/finance">Open Finance →</a></td></tr>@endforelse
</tbody></table></div>@include('pages', ['list' => $movements])</section>
<details class="panel" id="stock-write-down" @if(old('_form')==='write-down') open @endif><summary>Inventory write-down · reduce value without changing quantities</summary>
<p class="notice warn">Enter the estimated total recoverable selling value after necessary selling costs, not a unit price. Upward reversals are not implemented. Use Batch register → Withdraw to remove expired, damaged or recalled quantities.</p>
<form method="post" action="/stock-ledger/write-down">@csrf<input type="hidden" name="_form" value="write-down"><input type="hidden" name="token" value="{{ old('_form')==='write-down' ? old('token', (string) Illuminate\Support\Str::uuid()) : (string) Illuminate\Support\Str::uuid() }}">
<div class="fields form-grid-2"><label>Product<select name="product_id" required><option value="">Select a product</option>
@foreach($balances as $b)
@if($b->qty>0)
<option value="{{ $b->id }}" @selected(old('_form')==='write-down' && old('product_id')==$b->id)>{{ $b->name }} · Current value {{ number_format($b->value) }} AFN</option>
@endif
@endforeach
</select></label>
<label>Total net realisable value (AFN)<input name="nrv" type="number" inputmode="numeric" min="0" max="1000000000000" step="1" value="{{ old('_form')==='write-down' ? old('nrv') : '' }}" required></label>
<label class="span-all">Evidence / reason<input name="reason" value="{{ old('_form')==='write-down' ? old('reason') : '' }}" minlength="3" maxlength="150" required></label></div>
<div class="form-actions"><p>Physical units remain unchanged.</p><button class="secondary">Review write-down</button></div>
</form></details>
@endsection
