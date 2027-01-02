@extends('layout', ['title' => 'Stock ledger'])
@section('content')
<section><h2>Quantity and valuation reconciliation</h2><p>Book value includes unsold expired stock until a documented withdrawal or write-down. Expired stock is never usable for sale. Average costs are informational; postings use integer allocation with exact final depletion.</p>
<div class="table"><table><thead><tr><th>Product</th><th>Book quantity</th><th>Physical</th><th>Usable</th><th>Expired</th><th>Book value AFN</th><th>Average AFN/unit</th><th>Status</th></tr></thead><tbody>
@forelse($balances as $b)<tr><td>{{ $b->name }}<small>{{ $b->sku }}</small></td><td>{{ $b->qty }}</td><td>{{ $b->physical }}</td><td>{{ $b->usable }}</td><td>{{ $b->physical - $b->usable }}</td><td>{{ number_format($b->value) }}</td><td>{{ $b->qty ? number_format($b->value/$b->qty, 2) : '—' }}</td><td><span class="tag {{ $b->qty == $b->physical ? '' : 'bad' }}">{{ $b->qty == $b->physical ? 'Matched' : 'Review / initialize' }}</span></td></tr>@empty<tr><td colspan="8">No products yet.</td></tr>@endforelse
</tbody></table></div></section>
<section><h2>Audited stock movements</h2><div class="table"><table><thead><tr><th>Date</th><th>Product / lot</th><th>Reference</th><th>Quantity +/−</th><th>Value +/− AFN</th><th>Reason / staff</th></tr></thead><tbody>
@forelse($movements as $m)<tr><td>{{ $m->posted_at }}</td><td>{{ $m->name }}<small>{{ $m->lot ?: 'Product valuation' }}</small></td><td>{{ $m->reference }}</td><td>{{ number_format($m->qty) }}</td><td>{{ number_format($m->value) }}</td><td>{{ $m->description }}<small>{{ $m->staff }}</small></td></tr>@empty<tr><td colspan="6">No movements. Initialize the ledger in Finance.</td></tr>@endforelse
</tbody></table></div>@include('pages', ['list' => $movements])</section>
<section><h2>Inventory write-down</h2><p>Enter the estimated TOTAL recoverable selling value after necessary selling costs, not a unit price. This lowers carrying value without changing units. Use Stock entries → Withdraw to remove expired, damaged or recalled quantities. Upward reversals require accountant review and are not implemented here.</p>
<form method="post" action="/stock-ledger/write-down" class="fields">@csrf<input type="hidden" name="token" value="{{ (string) Illuminate\Support\Str::uuid() }}">
<label>Product<select name="product_id" required>@foreach($balances as $b)@if($b->qty > 0)<option value="{{ $b->id }}">{{ $b->name }} · current value {{ $b->value }} AFN</option>@endif
@endforeach</select></label>
<label>Total net realisable value AFN<input name="nrv" type="number" min="0" max="1000000000000" step="1" required></label><label>Evidence / reason<input name="reason" minlength="3" maxlength="150" required></label><button>Post write-down</button>
</form></section>
@endsection
