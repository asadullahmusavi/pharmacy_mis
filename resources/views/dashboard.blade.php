@extends('layout',['title'=>'Overview'])
@section('content')
@php
    $today=$daily[today()->toDateString()] ?? null;
    $out=$products->where('stock',0)->count();
    $counts=[$products->count()-$low->count(),$low->count()-$out,$out];
    $pointValues=$days->map(fn($day)=>(int)($daily[$day->toDateString()]->revenue ?? 0));
    $top=max(100,ceil($pointValues->max()/100)*100);
    $series=$pointValues->map(fn($amount,$index)=>round(600*$index/($period-1),2).','.round(158-148*$amount/$top,2))->implode(' ');
    $salesLink='sales?from='.today()->toDateString().'&to='.today()->toDateString();
@endphp
<div class="metrics">
@foreach([['Sales today',number_format($today->revenue ?? 0).' AFN','banknote',$salesLink],['Bills today',$today->orders ?? 0,'receipt-text',$salesLink],['Low or empty',$low->count(),'triangle-alert','inventory?filter=low'],['Expiry alerts',$alerts->count(),'calendar-clock','#expiry']] as [$name,$value,$icon,$link])
<a href="{{ $link==='#expiry'?$link:'/'.$link }}"><span><i><x-icon :name="$icon"/></i>{{ $name }}<x-icon name="arrow-up-right"/></span><strong>{{ $value }}</strong></a>
@endforeach
</div>
<div class="analytics">
<section>
<div class="row"><h2>Sales trend</h2>
<div class="tabs">@foreach([7,14,30] as $len)<a href="/?period={{ $len }}" @if($len===$period) aria-current="true" @endif>{{ $len }}D</a>@endforeach</div></div>
<div class="row"><strong>{{ number_format($pointValues->sum()) }} AFN</strong><small id="readout">Last {{ $period }} days</small></div>
<div class="plot">
<div class="ticks">@foreach([1,.75,.5,.25,0] as $tick)<small>{{ number_format($top*$tick) }}</small>@endforeach</div>
<div class="curve">
<svg viewBox="0 0 600 168" preserveAspectRatio="none" role="img" aria-label="Daily sales in AFN">
<defs><linearGradient id="wash" x2="0" y2="1"><stop stop-color="#0bb799" stop-opacity=".32"/><stop offset="1" stop-color="#0bb799" stop-opacity=".02"/></linearGradient></defs>
@foreach([10,47,84,121,158] as $y)<path d="M0 {{ $y }} H600" stroke="#dbe8ea" stroke-dasharray="4 4"/>@endforeach
<polygon fill="url(#wash)" points="0,158 {{ $series }} 600,158"/>
<polyline points="{{ $series }}" pathLength="1" vector-effect="non-scaling-stroke" fill="none" stroke="#008976" stroke-width="3" stroke-linejoin="round"/>
</svg>
@foreach($days as $idx=>$day)
@php($hint=$day->format('M j').' · '.number_format($pointValues[$idx]).' AFN')
<button type="button" class="point" data-hint="{{ $hint }}" aria-label="{{ $hint }}" style="left:{{ 100*$idx/($period-1) }}%;top:{{ 100*(158-148*$pointValues[$idx]/$top)/168 }}%"></button>
@endforeach
<div class="dates">@foreach(range(0,4) as $n)<small>{{ $days[round($n*($period-1)/4)]->format('M j') }}</small>@endforeach</div>
</div>
</div></section>
<section><div class="row"><h2>Stock health</h2><a href="/inventory" aria-label="Open inventory"><x-icon name="arrow-up-right"/></a></div>
<div class="ring"><svg viewBox="0 0 120 120" aria-hidden="true">
<circle cx="60" cy="60" r="48" stroke="#edf3f5"/>
@php($offset=0)
@foreach($counts as $n=>$count)
@php($portion=100*$count/max(1,$products->count()))
<circle cx="60" cy="60" r="48" pathLength="100" stroke="{{ ['#008b78','#efad38','#e96e72'][$n] }}" stroke-dasharray="{{ $portion }} 100" stroke-dashoffset="{{ -$offset }}"/>
@php($offset+=$portion)
@endforeach
</svg><div><strong>{{ $products->count() }}</strong><small>Products</small></div></div>
@foreach(['In stock','Low stock','Out of stock'] as $n=>$label)<div class="legend"><i></i>{{ $label }}<b>{{ $counts[$n] }}</b></div>@endforeach
</section>
</div>
<div class="analytics lower">
<section><div class="row"><h2>Recent sales</h2><a href="/sales">View all</a></div>@include('sales')</section>
<section id="expiry"><div class="row"><h2>Expiry watch</h2><small>Within 60 days</small></div>
<div class="scroll">
@forelse($alerts as $batch)
<div class="item"><i><x-icon name="pill"/></i><div><b>{{ $batch->name }}</b><small>{{ $batch->lot }} · {{ $batch->stock }} left</small></div>
<span class="tag {{ $batch->expiry<=today()->toDateString()?'bad':'warn' }}">{{ $batch->expiry<=today()->toDateString()?'Blocked':$batch->expiry }}</span></div>
@empty<p>No batches need attention.</p>@endforelse
</div></section>
</div>
<section><div class="row"><h2>Reorder suggestions</h2><a href="/inventory">Inventory</a></div>
<p>Targets the higher of your reorder point and 14 days of demand based on the last 30 complete days. Review before ordering.</p>
@forelse($plan as $p)
<div class="item"><div><b>{{ $p->name }}</b><small>{{ $p->unit }} · {{ $p->stock }} left · {{ $p->coverage===null?'No recent sales':$p->coverage.' days of cover' }}</small></div>
<meter min="0" max="{{ $p->stock+$p->suggested }}" value="{{ $p->stock }}" aria-label="Stock against target"></meter><span class="tag warn">Order {{ $p->suggested }}</span></div>
@empty<p>No replenishment suggested.</p>@endforelse</section>
@endsection
