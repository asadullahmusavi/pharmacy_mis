@extends('layout', ['title' => 'Purchases'])
@section('content')
<section><h2>Receive supplier invoice</h2>
<p>Enter every invoice line together. Stock, landed cost and the supplier balance post atomically. All amounts are whole AFN. Discounts are per line; freight is allocated by units.</p>
@if($products->isEmpty() || $suppliers->isEmpty())
<p>Add a product and supplier before receiving stock.</p>
@else
<form method="post" action="/purchases" id="purchase-form">@csrf
<input type="hidden" name="token" value="{{ old('token', (string) Illuminate\Support\Str::uuid()) }}">
<div class="fields">
<label>Supplier<select name="supplier_id" required>@foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></label>
<label>Invoice reference<input name="invoice" value="{{ old('invoice') }}" required maxlength="60"></label>
<label>Payment due<input type="date" name="due_date" value="{{ old('due_date', today()->addDays(30)->toDateString()) }}" required></label>
<label>Freight / acquisition costs<input name="freight" type="number" min="0" max="1000000000" step="1" value="{{ old('freight', 0) }}" required></label>
<label>Cash paid now<input name="paid" type="number" min="0" max="1000000000000" step="1" value="{{ old('paid', 0) }}" required></label>
</div>
<div class="table"><table><thead><tr><th>Product</th><th>Lot</th><th>Expiry</th><th>Unit cost</th><th>Quantity</th><th>Line discount</th><th>Action</th></tr></thead><tbody id="purchase-lines">
@foreach(old('lines', [['product_id'=>'','lot'=>'','expiry'=>'','cost'=>0,'qty'=>1,'discount'=>0]]) as $i => $line)
<tr data-purchase-line>
<td><select name="lines[{{ $i }}][product_id]" required aria-label="Product"><option value="">Select product</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(($line['product_id'] ?? '') == $p->id)>{{ $p->sku }} · {{ $p->name }} · {{ $p->unit }}</option>@endforeach</select></td>
<td><input name="lines[{{ $i }}][lot]" value="{{ $line['lot'] ?? '' }}" maxlength="60" required aria-label="Lot"></td>
<td><input name="lines[{{ $i }}][expiry]" value="{{ $line['expiry'] ?? '' }}" type="date" min="{{ today()->addDay()->toDateString() }}" required aria-label="Expiry"></td>
<td><input name="lines[{{ $i }}][cost]" value="{{ $line['cost'] ?? 0 }}" type="number" min="0" max="1000000" step="1" required aria-label="Unit cost"></td>
<td><input name="lines[{{ $i }}][qty]" value="{{ $line['qty'] ?? 1 }}" type="number" min="1" max="1000000" step="1" required aria-label="Quantity"></td>
<td><input name="lines[{{ $i }}][discount]" value="{{ $line['discount'] ?? 0 }}" type="number" min="0" max="1000000000000" step="1" required aria-label="Line discount"></td>
<td><button type="button" data-remove-line class="quiet">Remove</button></td>
</tr>
@endforeach
</tbody></table></div>
<div class="actions"><button type="button" id="add-purchase-line" class="quiet">Add line</button><strong id="purchase-preview" role="status" aria-live="polite"></strong><button type="submit">Post purchase</button></div>
</form>
<script defer src="/erp.js?v=1"></script>
@endif
</section>
<section><h2>Posted invoices</h2><p>Posted stock and invoices cannot be edited or deleted. Amounts paid below are cumulative. Corrections and returns require a reviewed follow-up workflow, not database edits.</p>
<div class="table"><table><thead><tr><th>Purchase / supplier</th><th>Invoice / date</th><th>Total</th><th>Paid</th><th>Balance / due</th><th>Payment</th></tr></thead><tbody>
@forelse($purchases as $p)
<tr><td>#{{ $p->id }} · {{ $p->supplier }}</td><td>{{ $p->invoice }}<small>{{ $p->posted_at }}</small></td><td>{{ number_format($p->total) }}</td><td>{{ number_format($p->paid) }}</td><td>{{ number_format($p->total - $p->paid) }} AFN<small>{{ $p->due_date }}</small></td>
<td>@if($p->total > $p->paid)
<form action="/purchases/pay" method="post">@csrf<input type="hidden" name="token" value="{{ (string) Illuminate\Support\Str::uuid() }}"><input type="hidden" name="purchase_id" value="{{ $p->id }}"><label>Cash payment<input name="amount" type="number" min="1" max="{{ $p->total - $p->paid }}" step="1" required></label><button>Record payment</button></form>
@else<span class="tag">Settled</span>@endif</td></tr>
@empty<tr><td colspan="6">No ERP purchases posted.</td></tr>@endforelse
</tbody></table></div>@include('pages', ['list' => $purchases])</section>
@endsection
