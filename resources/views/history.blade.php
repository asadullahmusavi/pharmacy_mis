@extends('layout',['title'=>'Sales reports'])
@section('content')
<section><form class="fields"><label>From<input type="date" name="from" value="{{ $from }}" required></label><label>Through<input type="date" name="to" value="{{ $to }}" required></label><button>Apply dates</button></form>
<p>{{ $sales->total() }} receipts · Revenue <b>{{ number_format($total) }} AFN</b>
@if(auth()->user()->manager()) · Cost sold <b>{{ number_format($cost) }} AFN</b> · Gross profit <b>{{ number_format($total-$cost) }} AFN</b>@endif</p>
@include('sales')
@include('pages',['list'=>$sales])</section>
@endsection
