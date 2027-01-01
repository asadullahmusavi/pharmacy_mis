@extends('layout',['title'=>'Receipt #'.$sale->id])
@section('content')
<section><div class="row"><h2>{{ config('app.name') }} · #{{ $sale->id }}</h2><button onclick="print()"><x-icon name="printer"/> Print receipt</button></div>
<p>{{ $sale->sold }} · Kabul time · {{ $sale->name }}</p>
<div class="table"><table><thead><tr><th>Product</th><th>Lot / expiry</th><th>Qty</th><th>Unit price</th><th>AFN</th></tr></thead><tbody>
@foreach($lines as $line)
<tr><td>{{ $line->name }}<small>{{ $line->unit }}</small></td><td>{{ $line->lot }}<small>{{ $line->expiry }}</small></td><td>{{ $line->qty }}</td><td>{{ $line->price }}</td><td>{{ number_format($line->qty*$line->price) }}</td></tr>
@endforeach
</tbody></table></div>
<div class="row"><h2>Total</h2><strong>{{ number_format($sale->total) }} AFN</strong></div>
<p>Cash {{ number_format($sale->paid) }} AFN · Change {{ number_format($sale->paid-$sale->total) }} AFN</p>
</section>
@endsection
