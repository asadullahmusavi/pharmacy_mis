@extends('layout',['title'=>'Bill #'.$sale->id])
@section('content')
<div class="row tools">
<a href="/sales">Sales reports</a>
@if($rx)<a class="btn secondary" href="/prescriptions/{{ $rx->id }}"><x-icon name="clipboard-list"/> {{ $rx->verified_at?'View prescription':'Prepare prescription copy' }}</a>@endif
<button onclick="window.print()"><x-icon name="printer"/> Print bill</button>
</div>
<section class="paper">
<div class="row"><h2>{{ config('app.name') }}</h2><span class="tag">Paid · Cash</span></div>
<h1>Sales bill #{{ str_pad($sale->id,5,'0',STR_PAD_LEFT) }}</h1>
<p>{{ $sale->sold }} · Kabul time · Served by {{ $sale->name }}</p>
<div class="table"><table><thead><tr><th>Product</th><th>Lot / expiry</th><th>Qty</th><th>Unit price</th><th>AFN</th></tr></thead><tbody>
@foreach($lines as $line)
<tr><td>{{ $line->name }}<small>{{ $line->unit }}</small></td><td>{{ $line->lot }}<small>{{ $line->expiry }}</small></td><td>{{ $line->qty }}</td><td>{{ number_format($line->price) }}</td><td>{{ number_format($line->qty*$line->price) }}</td></tr>
@endforeach
</tbody></table></div>
<div class="row"><h2>Total due</h2><strong>{{ number_format($sale->total) }} AFN</strong></div>
<p>Cash received {{ number_format($sale->paid) }} AFN · Change {{ number_format($sale->paid-$sale->total) }} AFN</p>
</section>
@endsection
