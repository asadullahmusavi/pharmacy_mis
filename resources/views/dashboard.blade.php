@extends('layout',['title'=>'Overview'])
@section('content')
@php($today=$daily[today()->toDateString()] ?? null)
<div class="metrics">
@foreach([['Sales today',number_format($today->revenue ?? 0).' AFN','banknote','sales'],['Receipts today',$today->orders ?? 0,'receipt-text','sales'],['Low stock',$low->count(),'triangle-alert','inventory'],['Expiry alerts',$alerts->count(),'calendar-clock',auth()->user()->manager()?'stock':'inventory']] as [$name,$value,$icon,$link])
<a href="/{{ $link }}"><span><i><x-icon :name="$icon"/></i>{{ $name }}</span><strong>{{ $value }}</strong></a>
@endforeach
</div>
<div class="split">
<section><div class="row"><h2>Sales trend</h2><small>Last 7 days</small></div>
<strong>{{ number_format($daily->sum('revenue')) }} AFN</strong>
<div class="chart">
@foreach($days as $date)
@php($v=$daily[$date->toDateString()]->revenue ?? 0)
<div><small>{{ number_format($v) }}</small><div style="height:{{ 125*$v/max(1,$daily->max('revenue')) }}px"></div><small>{{ $date->format('D') }}</small></div>
@endforeach
</div></section>
<section><div class="row"><h2>Expiry watch</h2><small>Within 60 days</small></div>
<div class="scroll">
@forelse($alerts as $batch)
<div class="item"><i><x-icon name="pill"/></i><div><b>{{ $batch->name }}</b><small>{{ $batch->lot }} · {{ $batch->stock }} in stock</small></div>
<span class="tag {{ $batch->expiry<=today()->toDateString()?'bad':'warn' }}">{{ $batch->expiry<=today()->toDateString()?'Blocked':$batch->expiry }}</span></div>
@empty <p>No batches need attention.</p> @endforelse
</div></section></div>
<section><div class="row"><h2>Recent sales</h2><a href="/sales">View all</a></div>@include('sales')</section>
<section><div class="row"><h2>Reorder list</h2><a href="/inventory">Inventory</a></div>
@forelse($low as $p)
<div class="item"><b>{{ $p->name }} · {{ $p->unit }}</b><span class="tag warn">{{ $p->stock }} left · Minimum {{ $p->minimum }}</span></div>
@empty <p>No products below the reorder point.</p> @endforelse</section>
@endsection
