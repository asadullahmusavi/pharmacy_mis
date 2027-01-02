@extends('layout',['title'=>'My workspace'])
@section('content')
<section><h2>Welcome, {{ auth()->user()->name }}</h2><p>Your role is <b>{{ App\Services\Access::ROLES[auth()->user()->profile()] ?? 'Restricted' }}</b>. Choose an available task below. Sales records are limited to your own transactions unless your role permits all-sales access.</p>
<div class="permission-grid">
@foreach(['/pos'=>['sales.create','Start a sale'],'/inventory'=>['inventory.view','Browse inventory'],'/purchases'=>['purchases.view','Supplier invoices'],'/stock'=>['stock.view','Batches & expiry'],'/finance'=>['finance.view','Finance reports'],'/sales'=>['sales.view','My sales'],'/prescriptions'=>['prescriptions.manage','Prescription copies']] as $url=>[$permission,$label])
@if(auth()->user()->allows($permission))<a class="task-card" href="{{ $url }}"><x-icon name="circle-check"/><b>{{ $label }}</b><span>Open →</span></a>@endif
@endforeach
<a class="task-card" href="/notifications"><x-icon name="bell"/><b>My notifications</b><span>Open →</span></a>
</div></section>
@endsection
