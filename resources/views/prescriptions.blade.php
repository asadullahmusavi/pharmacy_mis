@extends('layout',['title'=>'Prescriptions'])
@section('actions')
@if(auth()->user()->allows('settings.manage'))<a class="btn secondary" href="/prescription-templates">Prescription template studio</a>@endif
@endsection
@section('content')
<section><h2>Dispensing copy register</h2><p class="helper">Copies are linked to recorded sales. Choose a saved print design while transcribing, then verify against the original. Verified copies cannot be edited.</p>
<div class="table"><table><thead><tr><th>Original reference</th><th>Sale / date</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($records as $record)<tr><td>{{ $record->reference }}</td><td>#{{ $record->sale_id }}<small>{{ $record->sold }}</small></td><td><span class="tag {{ $record->verified_at?'':'warn' }}">{{ $record->verified_at?'Verified':'Awaiting transcription' }}</span></td><td><a href="/prescriptions/{{ $record->id }}">{{ $record->verified_at?'Open copy':'Prepare copy' }}</a></td></tr>@empty<tr><td colspan="4" class="empty-state"><h3>No prescription references yet</h3><p>At checkout, an authorized pharmacist or manager can attach the original prescription reference. Then prepare its dispensing copy here.</p></td></tr>@endforelse
</tbody></table></div>@include('pages',['list'=>$records])</section>
@endsection
