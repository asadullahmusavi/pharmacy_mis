@extends('layout',['title'=>'Prescription #'.$rx->id])
@section('content')
<div class="row tools"><a href="/sales/{{ $rx->sale_id }}">View bill #{{ $rx->sale_id }}</a>
@if($rx->verified_at)<button onclick="window.print()"><x-icon name="printer"/> Print prescription</button>@endif</div>
@if(!$rx->verified_at)
<section class="draft">
<h2>Transcribe prescription · {{ $rx->reference }}</h2>
<p>Use the original signed prescription. Only include dispensed items listed on it. Leave other items blank.</p>
<form method="post" autocomplete="off">@csrf
<div class="fields">
<label>Patient code<input name="patient_code" required maxlength="60" placeholder="Use a code, not a name"></label>
<label>Prescriber as written<input name="prescriber" required maxlength="120"></label>
<label>Original issue date<input type="date" name="issued" required max="{{ substr($rx->sold,0,10) }}"></label>
</div>
@foreach($items as $item)
<label>{{ $item->name }} · {{ $item->qty }} × {{ $item->unit }}
<textarea name="directions[{{ $item->id }}]" maxlength="1000" rows="3" placeholder="Copy the original directions exactly"></textarea></label>
@endforeach
<label class="check"><input type="checkbox" name="confirmed" required>I checked these entries against the original. Saving locks this copy.</label>
<button>Save verified copy</button>
</form></section>
@else
<section class="paper">
<div class="row"><h2>{{ config('app.name') }}</h2><span class="tag">Dispensing copy</span></div>
<h1>Prescription copy</h1>
<p>Original reference <b>{{ $rx->reference }}</b> · Issued {{ $rx->issued }}</p>
<div class="pair"><div><small>Patient code</small><b>{{ $rx->patient_code }}</b></div><div><small>Prescriber</small><b>{{ $rx->prescriber }}</b></div></div>
@foreach($items as $item)
<article><h2>{{ $loop->iteration }}. {{ $item->name }}</h2><small>Dispensed {{ $item->qty }} × {{ $item->unit }}</small>
<div class="directions">{{ $item->directions }}</div></article>
@endforeach
<p>Transcribed by {{ $rx->staff }} · {{ $rx->verified_at }} Kabul time · Bill #{{ $rx->sale_id }}</p>
<b>For patient records only. No new prescription or refill authorization.</b>
</section>
@endif
@endsection
