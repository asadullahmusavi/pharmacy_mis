@extends('layout',['title'=>'Prescriptions'])
@section('content')
<section>
<div class="row"><h2>Prescription register</h2><span class="tag">{{ $records->total() }} records</span></div>
<p>Attach a reference at checkout. Open the record here to transcribe the original or reprint a verified copy.</p>
<div class="table"><table><thead><tr><th>Reference</th><th>Sale date</th><th>Bill</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($records as $rx)
<tr><td><b>{{ $rx->reference }}</b></td><td>{{ $rx->sold }}</td><td><a href="/sales/{{ $rx->sale_id }}">#{{ $rx->sale_id }}</a></td>
<td><span class="tag {{ $rx->verified_at?'':'warn' }}">{{ $rx->verified_at?'Verified copy':'Reference only' }}</span></td>
<td><a href="/prescriptions/{{ $rx->id }}">{{ $rx->verified_at?'View & print':'Prepare copy' }}</a></td></tr>
@empty<tr><td colspan="5">No prescriptions attached yet.</td></tr>@endforelse
</tbody></table></div>
@include('pages',['list'=>$records])</section>
@endsection
