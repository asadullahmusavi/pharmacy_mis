@extends('layout',['title'=>'Stock entries'])
@section('content')
<section><h2>Receive a batch</h2>
@if($products->isEmpty() || $suppliers->isEmpty())
<p>First add a <a href="/inventory">product</a> and a <a href="/suppliers">supplier</a>.</p>
@else
<form method="post" class="fields">@csrf
<label>Product<select name="product_id" required><option value="">Select product</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} · {{ $p->name }} · {{ $p->unit }}</option>@endforeach</select></label>
<label>Supplier<select name="supplier_id" required><option value="">Select supplier</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
<label>Invoice no.<input name="invoice" required></label><label>Lot no.<input name="lot" required></label>
<label>Expiry date<input type="date" name="expiry" required min="{{ today()->addDay()->toDateString() }}"></label>
<label>Unit cost (AFN)<input type="number" name="cost" required min="0"></label>
<label>Units received<input type="number" min="1" name="received" required></label>
<button>Receive stock</button></form>
@endif</section>
<section><h2>Batch register</h2><p>Stock is blocked from the start of the expiry date in Kabul.</p>
<div class="table"><table><thead><tr><th>Product / lot</th><th>Supplier / invoice</th><th>Expiry</th><th>Cost</th><th>Left / received</th><th>Action</th></tr></thead><tbody>
@foreach($batches as $b)
<tr><td>{{ $b->name }}<small>{{ $b->lot }} · {{ $b->unit }}</small></td><td>{{ $b->supplier }}<small>{{ $b->invoice }} · {{ substr($b->arrived,0,10) }}</small></td>
<td><span class="tag {{ $b->expiry<=today()->toDateString()?'bad':($b->expiry<=today()->addDays(60)->toDateString()?'warn':'') }}">{{ $b->expiry }}</span></td>
<td>{{ $b->cost }} AFN</td><td>{{ $b->stock }} / {{ $b->received }}</td>
<td>@if($b->stock)<details><summary>Withdraw</summary>
<form action="/withdraw" method="post" onsubmit="return confirm('Remove these units from saleable inventory?')">@csrf
<input type="hidden" name="batch_id" value="{{ $b->id }}">
<label>Units<input name="qty" type="number" min="1" max="{{ $b->stock }}" required></label><label>Reason<input name="reason" required minlength="3"></label><button>Remove units</button>
</form></details>@endif</td></tr>
@endforeach</tbody></table></div>
@include('pages',['list'=>$batches])</section>
<section><h2>Latest withdrawals</h2>
@forelse($removed as $w)<div class="item"><div>{{ $w->name }} · {{ $w->lot }} · −{{ $w->qty }}<small>{{ $w->staff }} · {{ $w->removed }}</small></div><span>{{ $w->reason }}</span></div>
@empty<p>No withdrawals recorded.</p>@endforelse</section>
@endsection
