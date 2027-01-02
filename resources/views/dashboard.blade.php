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
    $shortcuts=[
        ['/inventory','Inventory','Browse medicines','boxes','inventory.view'],
        ['/purchases','Purchases','Supplier invoices','truck','purchases.view'],
        ['/stock','Batch register','Review lots & expiry','package-plus','stock.view'],
        ['/sales','Sales reports','Review your bills','receipt-text','sales.view'],
    ];
@endphp
<div class="bento-dashboard">
<div class="bento-intro">
<section class="bento-welcome" aria-labelledby="workspace-intro-title">
    <div class="eyebrow">YOUR DAILY WORKSPACE</div>
    <h2 id="workspace-intro-title">Your pharmacy, at a glance.</h2>
    <p>Keep sales moving, review your stock, and give upcoming expiries the attention they need.</p>
    <div class="actions">
        @if(auth()->user()->allows('sales.create'))
        <a class="btn" href="/pos"><x-icon name="plus"/>Open point of sale</a>
        @endif
        @if(auth()->user()->allows('inventory.view'))
        <a class="bento-text-link" href="/inventory?filter=low">Review low stock<x-icon name="arrow-up-right"/></a>
        @endif
    </div>
</section>
<section class="bento-launchpad" aria-labelledby="quick-actions-title">
    <div class="row"><h2 id="quick-actions-title">Quick access</h2><small>Everyday essentials</small></div>
    <div class="bento-shortcuts">
    @foreach($shortcuts as [$url,$label,$description,$icon,$permission])
        @if(auth()->user()->allows($permission))
        <a href="{{ $url }}"><i><x-icon :name="$icon"/></i><span><b>{{ $label }}</b><small>{{ $description }}</small></span></a>
        @endif
    @endforeach
    </div>
</section>
</div>
<div class="metrics" role="group" aria-label="Today's pharmacy summary">
@foreach($cards as $index=>[$label,$icon,$value,$past,$href,$trend])
<a href="{{ $href }}">
<div class="stat-label"><i><x-icon :name="$icon"/></i>{{ $label }}<x-icon name="arrow-up-right"/></div>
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
<section class="trend" aria-labelledby="sales-overview-title">
<div class="row"><h2 id="sales-overview-title">Sales overview</h2>
<div class="tabs" role="group" aria-label="Sales chart period">@foreach([7,14,30] as $len)<a href="/?period={{ $len }}" @if($len===$period) aria-current="true" @endif aria-label="Last {{ $len }} days">{{ $len }}D</a>@endforeach</div></div>
<strong>{{ number_format($chart['now']->sum()) }} <em>AFN</em></strong>
<div class="comparison"><span>Last {{ $period }} days</span><span>Previous {{ $period }} days</span></div>
<div class="plot">
<div class="ticks">@foreach([1,.75,.5,.25,0] as $tick)<small>{{ number_format($chart['top']*$tick) }}</small>@endforeach</div>
<div class="curve">
<svg viewBox="0 0 600 168" preserveAspectRatio="none" role="img" aria-label="Daily sales in AFN compared with the previous {{ $period }} days">
<defs><linearGradient id="wash" x2="0" y2="1"><stop stop-color="#60854e" stop-opacity=".21"/><stop offset="1" stop-color="#60854e" stop-opacity=".01"/></linearGradient></defs>
@foreach([10,47,84,121,158] as $y)<path d="M0 {{ $y }} H600" stroke="#e2e8dc" stroke-dasharray="4 4"/>@endforeach
<path fill="url(#wash)" d="{{ $chart['currentPath'] }} L600 158 H0 Z"/>
<path d="{{ $chart['previousPath'] }}" vector-effect="non-scaling-stroke" stroke="#a9b5aa" stroke-width="1.8" stroke-dasharray="5 4" fill="none"/>
<path d="{{ $chart['currentPath'] }}" class="trace" pathLength="1" vector-effect="non-scaling-stroke" fill="none" stroke="#42764e" stroke-width="2.8"/>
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
<section class="health" aria-labelledby="stock-health-title"><div class="row"><h2 id="stock-health-title">Stock health</h2><a href="/inventory" aria-label="Open inventory"><x-icon name="arrow-up-right"/></a></div>
<div class="ring"><svg viewBox="0 0 120 120" aria-hidden="true">
<circle cx="60" cy="60" r="48" stroke="#e9eee3"/>
@php($offset=0)
@foreach($counts as $n=>$count)
@php($portion=100*$count/max(1,$products->count()))
<circle cx="60" cy="60" r="48" pathLength="100" stroke="{{ ['#60854e','#dca34a','#c96a68'][$n] }}" stroke-dasharray="{{ $portion-min($portion/4,$portion==100?0:1) }} 100" stroke-dashoffset="{{ -$offset }}"/>
@php($offset+=$portion)
@endforeach
</svg><div><strong>{{ $products->count() }}</strong><small>Products</small></div></div>
@foreach(['In stock','Low stock','Out of stock'] as $n=>$label)
<div class="legend"><i></i>{{ $label }}<b>{{ $counts[$n] }}</b><small>{{ round(100*$counts[$n]/max(1,$products->count())) }}%</small></div>
@endforeach
</section>
</div>
<div class="analytics lower">
<section aria-labelledby="recent-sales-title"><div class="row"><h2 id="recent-sales-title">Recent sales</h2><a href="/sales">View all sales →</a></div>@include('sales')</section>
<section id="expiry" aria-labelledby="expiry-title"><div class="row"><h2 id="expiry-title">Expiry watch</h2><span class="tag neutral">60-day watch</span></div>
<p class="bento-card-note">Blocked batches and upcoming expiries.</p>
<div class="scroll">
@forelse($alerts as $batch)
<div class="item"><i><x-icon name="pill"/></i><div><b>{{ $batch->name }}</b><small>{{ $batch->lot }} · {{ $batch->stock }} left</small></div>
<span class="tag {{ $batch->expiry<=today()->toDateString()?'bad':'warn' }}">{{ $batch->expiry<=today()->toDateString()?'Blocked':$batch->expiry }}</span></div>
@empty
<div class="bento-empty"><i><x-icon name="circle-check"/></i><b>No expiry alerts</b><p>No batches in the current watch list need attention.</p></div>
@endforelse
</div></section>
</div>
<section class="bento-reorder" aria-labelledby="reorder-title"><div class="row"><h2 id="reorder-title">Reorder suggestions</h2><a href="/inventory#stock-planning">Open stock planning →</a></div>
<p class="bento-card-note">Uses recent completed-day demand, a variability buffer and projected expiry losses. Your manual minimum remains a floor. Review supplier timing and shelf life before ordering.</p>
@forelse($plan as $p)
<div class="item"><div><b>{{ $p->name }}</b><small>{{ $p->unit }} · {{ $p->stock }} usable · {{ $p->coverage===null?'No demand estimate':$p->coverage.' estimated days of cover' }} @if($p->horizon_risk>0) · {{ $p->horizon_risk }} units at risk during the planning period @endif</small></div>
<meter min="0" max="{{ max(1,$p->target,$p->stock) }}" value="{{ $p->effective_stock }}" aria-label="Planning stock against target"></meter><span class="tag warn">Review {{ $p->suggested }}</span></div>
@empty
<div class="bento-empty"><i><x-icon name="boxes"/></i><b>No replenishment suggested</b><p>Suggestions will appear here when planning stock falls below its calculated target.</p></div>
@endforelse</section>
</div>
@endsection
