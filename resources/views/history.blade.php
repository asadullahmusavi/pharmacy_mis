@extends('layout',['title'=>'Sales reports'])
@section('content')
<section>
<form class="fields report"><label>From<input type="date" name="from" value="{{ $from }}" required></label><label>Through<input type="date" name="to" value="{{ $to }}" required></label><button>Apply dates</button></form>
<div class="summary">
<div><small>Bills</small><strong>{{ $sales->total() }}</strong></div>
<div><small>Revenue</small><strong>{{ number_format($total) }} <em>AFN</em></strong></div>
@if(auth()->user()->manager())
<div><small>Cost of goods sold</small><strong>{{ number_format($cost) }} <em>AFN</em></strong></div>
<div><small>Gross profit</small><strong>{{ number_format($total-$cost) }} <em>AFN</em></strong></div>
@endif
</div>
@include('sales')
@include('pages',['list'=>$sales])</section>
@endsection
