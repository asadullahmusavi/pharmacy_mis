@extends('print.layout',['documentTitle'=>'Verified dispensing copy #'.$rx->id,'documentType'=>'DISPENSING COPY','reference'=>'RX-'.str_pad($rx->id,6,'0',STR_PAD_LEFT),'backUrl'=>'/prescriptions/'.$rx->id])
@section('document')
<div class="document-meta"><div><small>Original prescription reference</small><b>{{ $rx->reference }}</b><p>Issued {{ $rx->issued }}</p></div><div><small>Patient code</small><b>{{ $rx->patient_code }}</b></div><div><small>Prescriber as written</small><b>{{ $rx->prescriber }}</b></div></div>
@foreach($items as $item)<article class="prescription-line"><h2>{{ $loop->iteration }}. {{ $item->name }}</h2><p>Dispensed: {{ $item->qty }} × {{ $item->unit }}</p><div class="verbatim">{{ $item->directions }}</div></article>@endforeach
<p class="document-note">Transcribed and verified by {{ $rx->staff }} · {{ $rx->verified_at }} Kabul time · Sale #{{ $rx->sale_id }}.</p><p><b>For patient records only. This copy does not issue a new prescription or authorize a refill.</b></p>
<div class="signature-grid"><div>{{ $rx->staff }}<span>Verifier signature / date</span></div><div>Pharmacy<span>Stamp, where applicable</span></div></div>
@endsection
