@extends('layout',['title'=>'Overview'])
@section('content')
@php
    $today=$daily->get(today()->toDateString());
    $yesterday=$daily->get(today()->subDay()->toDateString());
    $out=$products->where('stock',0)->count();
    $counts=[$products->count()-$low->count(),$low->count()-$out,$out];
    $blocked=$alerts->where('expiry','<=',today()->toDateString())->count();
    $salesLink='/sales?from='.today()->toDateString().'&to='.today()->toDateString();
    $cards=[
        ['Sales today','banknote',$today->revenue??0,$yesterday->revenue??0,$salesLink,'revenue'],
        ['Bills today','receipt-text',$today->orders??0,$yesterday->orders??0,$salesLink,'volume'],
        ['Low or empty','package',$low->count(),null,'/inventory?filter=low',null],
        ['Expiry alerts','calendar-clock',$alerts->count(),null,'#expiry',null],
    ];
@endphp
<div class="metrics">
@foreach($cards as $index=>[$label,$icon,$value,$past,$href,$trend])
<a href="{{ $href }}">
<div class="stat-label"><i><x-icon :name="$icon"/></i>{{ $label }}</div>
<div class="stat-value"><strong>{{ number_format($value) }}@if(!$index) <em>AFN</em>@endif</strong>
@if($trend)
<svg class="spark" viewBox="0 0 600 168" preserveAspectRatio="none" role="img" aria-label="{{ $label }} over seven days">
<path d="{{ $chart[$trend] }}" stroke="currentColor" vector-effect="non-scaling-stroke" stroke-width="2" fill="none"/>
</svg>
@endif
</div>
<small>
@if($trend)
@if($past>0)
<b class="{{ $value>=$past?'up':'down' }}">{{ $value>$past?'+':'' }}{{ round(($value-$past)*100/$past,1) }}%</b> vs yesterday
@else
No {{ $index?'bills':'sales' }} yesterday
@endif
@elseif($index===2)
<b>{{ $out }}</b> out of stock
@else
<b>{{ $blocked }}</b> blocked · {{ $alerts->count()-$blocked }} due soon
@endif
</small>
</a>
@endforeach
</div>
<div class="analytics">
<section class="trend">
<div class="row"><h2>Sales overview</h2>
<div class="tabs">@foreach([7,14,30] as $len)<a href="/?period={{ $len }}" @if($len===$period) aria-current="true" @endif>{{ $len }}D</a>@endforeach</div></div>
<strong>{{ number_format($chart['now']->sum()) }} <em>AFN</em></strong>
<div class="comparison"><span>Last {{ $period }} days</span><span>Previous {{ $period }} days</span></div>
<div class="plot">
<div class="ticks">@foreach([1,.75,.5,.25,0] as $tick)<small>{{ number_format($chart['top']*$tick) }}</small>@endforeach</div>
<div class="curve">
<svg viewBox="0 0 600 168" preserveAspectRatio="none" role="img" aria-label="Daily sales in AFN compared with the previous {{ $period }} days">
<defs><linearGradient id="wash" x2="0" y2="1"><stop stop-color="#6754f5" stop-opacity=".21"/><stop offset="1" stop-color="#6754f5" stop-opacity=".01"/></linearGradient></defs>
@foreach([10,47,84,121,158] as $y)<path d="M0 {{ $y }} H600" stroke="#e2e5ee" stroke-dasharray="4 4"/>@endforeach
<path fill="url(#wash)" d="{{ $chart['currentPath'] }} L600 158 H0 Z"/>
<path d="{{ $chart['previousPath'] }}" vector-effect="non-scaling-stroke" stroke="#a7afc2" stroke-width="1.8" stroke-dasharray="5 4" fill="none"/>
<path d="{{ $chart['currentPath'] }}" class="trace" pathLength="1" vector-effect="non-scaling-stroke" fill="none" stroke="#6051e9" stroke-width="2.8"/>
</svg>
@foreach($days as $idx=>$day)
@php($hint=$day->format('M j').' · '.number_format($chart['now'][$idx]).' AFN / '.$day->copy()->subDays($period)->format('M j').' · '.number_format($chart['before'][$idx]).' AFN')
<button type="button" class="point" data-hint="{{ $hint }}" aria-label="{{ $hint }}" style="left:{{ 100*$idx/($period-1) }}%;top:{{ 100*(158-148*$chart['now'][$idx]/$chart['top'])/168 }}%"></button>
@endforeach
<output id="readout"></output>
<div class="dates">
@foreach(range(0,$period===7?3:4) as $n)
@php($tickIndex=round($n*($period-1)/($period===7?3:4)))
<small style="left:{{ 100*$tickIndex/($period-1) }}%">{{ $days[$tickIndex]->format('M j') }}</small>
@endforeach
</div>
</div>
</div></section>
<section class="health"><div class="row"><h2>Stock health</h2><a href="/inventory" aria-label="Open inventory"><x-icon name="arrow-up-right"/></a></div>
<div class="ring"><svg viewBox="0 0 120 120" aria-hidden="true">
<circle cx="60" cy="60" r="48" stroke="#f2f3f8"/>
@php($offset=0)
@foreach($counts as $n=>$count)
@php($portion=100*$count/max(1,$products->count()))
<circle cx="60" cy="60" r="48" pathLength="100" stroke="{{ ['#6254e9','#f5b443','#f27882'][$n] }}" stroke-dasharray="{{ $portion-min($portion/4,$portion==100?0:1) }} 100" stroke-dashoffset="{{ -$offset }}"/>
@php($offset+=$portion)
@endforeach
</svg><div><strong>{{ $products->count() }}</strong><small>Products</small></div></div>
@foreach(['In stock','Low stock','Out of stock'] as $n=>$label)
<div class="legend"><i></i>{{ $label }}<b>{{ $counts[$n] }}</b><small>{{ round(100*$counts[$n]/max(1,$products->count())) }}%</small></div>
@endforeach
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
