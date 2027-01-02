@extends('layout',['title'=>'Edit staff access'])
@section('content')
<div class="quick-links"><a href="/staff">← Staff accounts</a><a href="/access-audit">Audit log</a></div>
<section><h2>{{ $staff->name }}</h2><p class="helper">Role, restrictions, status and password updates revoke previous sessions. Leave the new password empty to keep the current one.</p>@include('staff.form')</section>
<section><h2>Effective permissions now</h2><p class="helper">Built-in role ∩ active template − individual restrictions. Dependent permissions are denied if their prerequisite is missing.</p><div class="ops-permission-summary">@foreach($permissions as $key=>$label)<span class="tag {{ $staff->allows($key)?'':'neutral' }}">{{ $staff->allows($key)?'Allowed':'Denied' }} · {{ $label }}</span>@endforeach</div></section>
@endsection
