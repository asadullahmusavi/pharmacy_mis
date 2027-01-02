@extends('layout', ['title' => 'Purchases'])
@section('content')
@php
    $pagePurchases = collect($purchases->items());
    $retryPurchase = old('_form') === 'purchase';
    $blankLine = ['product_id'=>'','lot'=>'','expiry'=>'','cost'=>0,'qty'=>1,'discount'=>0];
    $entryLines = $retryPurchase ? old('lines', [$blankLine]) : [$blankLine];
@endphp
<div class="kpi-grid">
<x-kpi label="Invoices on this page" :value="number_format($pagePurchases->count())" hint="Current page, not the full register" icon="clipboard-list"/>
<x-kpi label="Invoice value" :value="number_format($pagePurchases->sum('total'))" hint="Invoices on this page" icon="truck" :currency="true"/>
<x-kpi label="Outstanding" :value="number_format($pagePurchases->sum(fn($p)=>$p->total-$p->paid))" hint="Balance on this page" icon="clock-3" :currency="true" tone="warn"/>
<x-kpi label="Overdue invoices" :value="number_format($pagePurchases->filter(fn($p)=>$p->total>$p->paid && $p->due_date<today()->toDateString())->count())" hint="Unpaid and past due on this page" icon="bell" tone="bad"/>
</div>
<div class="quick-links"><a href="#receive-invoice">Receive an invoice</a><a href="#purchase-register">Invoice register & payments</a><a href="/stock">Batch register</a><a href="/finance">Supplier ageing & finance</a></div>
<section id="receive-invoice">
<div class="section-heading"><div><h2><span class="step-label">1</span>Receive supplier invoice</h2><p class="helper">Enter every invoice line together. Stock, landed cost and supplier debt are posted together.</p></div><span class="tag neutral">Whole AFN</span></div>
@if($products->isEmpty() || $suppliers->isEmpty())
<div class="empty-state"><x-icon name="truck"/><h3>Prepare your catalog first</h3><p>A supplier and at least one product are needed before receiving an invoice.</p><div class="actions"><a class="btn secondary" href="/suppliers">Add supplier</a><a class="btn secondary" href="/inventory">Add product</a></div></div>
@else
<form method="post" action="/purchases" id="purchase-form">@csrf
<input type="hidden" name="_form" value="purchase"><input type="hidden" name="token" value="{{ $retryPurchase ? old('token', (string) Illuminate\Support\Str::uuid()) : (string) Illuminate\Support\Str::uuid() }}">
<div class="fields form-grid-3">
<label>Supplier<select name="supplier_id" required><option value="">Choose supplier</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected($retryPurchase && old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></label>
<label>Invoice reference<input name="invoice" value="{{ $retryPurchase ? old('invoice') : '' }}" placeholder="Supplier's invoice number" required maxlength="60"></label>
<label>Payment due date<input type="date" name="due_date" value="{{ $retryPurchase ? old('due_date') : today()->addDays(30)->toDateString() }}" required></label>
</div>
<div class="form-block"><div class="section-heading"><div><h2><span class="step-label">2</span>Products & batches</h2><p class="helper">Cost and quantity must use the same sale unit. Discounts apply to the entire line.</p></div><span class="tag neutral" id="purchase-line-count">{{ count($entryLines) }} lines</span></div>
<div class="table purchase-editor"><table><thead><tr><th scope="col">Product / sale unit</th><th scope="col">Lot number</th><th scope="col">Expiry</th><th scope="col">Unit cost AFN</th><th scope="col">Quantity</th><th scope="col">Discount AFN</th><th scope="col">Action</th></tr></thead><tbody id="purchase-lines">
@foreach($entryLines as $i => $line)
<tr data-purchase-line>
<td data-label="Product / sale unit"><select name="lines[{{ $i }}][product_id]" required aria-label="Product"><option value="">Choose product</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(($line['product_id'] ?? '') == $p->id)>{{ $p->sku }} · {{ $p->name }} · {{ $p->unit }}</option>@endforeach</select></td>
<td data-label="Lot number"><input name="lines[{{ $i }}][lot]" value="{{ $line['lot'] ?? '' }}" placeholder="Batch / lot" maxlength="60" required aria-label="Lot"></td>
<td data-label="Expiry date"><input name="lines[{{ $i }}][expiry]" value="{{ $line['expiry'] ?? '' }}" type="date" min="{{ today()->addDay()->toDateString() }}" required aria-label="Expiry"></td>
<td data-label="Unit cost AFN"><input name="lines[{{ $i }}][cost]" value="{{ $line['cost'] ?? 0 }}" type="number" inputmode="numeric" min="0" max="1000000" step="1" required aria-label="Unit cost"></td>
<td data-label="Quantity"><input name="lines[{{ $i }}][qty]" value="{{ $line['qty'] ?? 1 }}" type="number" inputmode="numeric" min="1" max="1000000" step="1" required aria-label="Quantity"></td>
<td data-label="Line discount AFN"><input name="lines[{{ $i }}][discount]" value="{{ $line['discount'] ?? 0 }}" type="number" inputmode="numeric" min="0" max="1000000000000" step="1" required aria-label="Line discount"></td>
<td data-label="Action"><button type="button" data-remove-line class="quiet danger-link">Remove</button></td>
</tr>
@endforeach
</tbody></table></div><button type="button" id="add-purchase-line" class="secondary"><x-icon name="plus"/> Add invoice line</button>
</div>
<div class="form-block"><h2><span class="step-label">3</span>Costs & payment</h2>
<div class="fields form-grid-2">
<label>Freight / acquisition costs (AFN)<input name="freight" type="number" inputmode="numeric" min="0" max="1000000000" step="1" value="{{ $retryPurchase ? old('freight', 0) : 0 }}" required><small class="helper">Allocated across the received units.</small></label>
<label>Cash paid now (AFN)<input name="paid" type="number" inputmode="numeric" min="0" max="1000000000000" step="1" value="{{ $retryPurchase ? old('paid', 0) : 0 }}" required><small class="helper">Enter 0 for supplier credit. Cash must be recorded in Finance first.</small></label>
</div></div>
<div class="purchase-footer"><div><strong id="purchase-preview" role="status" aria-live="polite"></strong><small>Review all lines and payment before the invoice is posted.</small></div><button type="submit"><x-icon name="circle-check"/> Review purchase</button></div>
</form><script defer src="/erp.js?v=2"></script>
@endif
</section>
<section id="purchase-register">
<div class="section-heading"><div><h2>Supplier invoice register</h2><p class="helper">Paid amounts are cumulative. Posted invoices cannot be edited or deleted.</p></div><span class="tag neutral">{{ number_format($purchases->total()) }} total invoices</span></div>
<div class="toolbar"><div class="search-control"><x-icon name="search"/><input type="search" data-table-search="purchase-table" aria-label="Search invoices on this page" placeholder="Search this page: supplier or invoice"></div><span class="helper" data-count-for="purchase-table" role="status"></span></div>
<div class="table"><table id="purchase-table"><thead><tr><th scope="col">Purchase / supplier</th><th scope="col">Invoice / date</th><th scope="col" class="num">Total AFN</th><th scope="col" class="num">Paid AFN</th><th scope="col" class="num">Balance AFN</th><th scope="col">Due / status</th><th scope="col">Action</th></tr></thead><tbody>
@forelse($purchases as $p)
<tr data-search-row><td><b>#{{ $p->id }} · {{ $p->supplier }}</b></td><td>{{ $p->invoice }}<small>{{ substr($p->posted_at,0,10) }}</small></td><td class="num">{{ number_format($p->total) }}</td><td class="num">{{ number_format($p->paid) }}</td><td class="num"><b>{{ number_format($p->total - $p->paid) }}</b></td>
<td>{{ $p->due_date }}<small><span class="tag {{ $p->total <= $p->paid ? '' : ($p->due_date < today()->toDateString() ? 'bad' : 'warn') }}">{{ $p->total <= $p->paid ? 'Settled' : ($p->due_date < today()->toDateString() ? 'Overdue' : 'Outstanding') }}</span></small></td>
<td>@if($p->total > $p->paid)
<x-modal id="pay-{{ $p->id }}" action="Pay supplier" heading="Payment · {{ $p->invoice }}">
<p>{{ $p->supplier }} · Outstanding <strong>{{ number_format($p->total-$p->paid) }} AFN</strong></p>
<form action="/purchases/pay" method="post" data-reference="Purchase #{{ $p->id }} · {{ $p->supplier }} · {{ $p->invoice }}">@csrf
<input type="hidden" name="_dialog" value="pay-{{ $p->id }}"><input type="hidden" name="token" value="{{ old('_dialog') === 'pay-'.$p->id ? old('token', (string) Illuminate\Support\Str::uuid()) : (string) Illuminate\Support\Str::uuid() }}"><input type="hidden" name="purchase_id" value="{{ $p->id }}">
<label>Cash payment (AFN)<input name="amount" type="number" inputmode="numeric" min="1" max="{{ $p->total - $p->paid }}" step="1" required></label><p class="helper">This reduces both cash and supplier debt. It is not another purchase expense.</p><button>Review payment</button>
</form></x-modal>
@else<span class="helper">No payment due</span>@endif</td></tr>
@empty<tr><td colspan="7" class="empty-state"><x-icon name="truck"/><h3>No invoices posted yet</h3><p>Use the receipt form above to record your first supplier invoice.</p></td></tr>@endforelse
</tbody></table></div><p class="notice" data-empty-for="purchase-table" hidden>No matching invoices on this page. Clear the search or change page.</p>
@include('pages', ['list' => $purchases])
</section>
@endsection
