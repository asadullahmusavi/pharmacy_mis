@extends('layout',['title'=>'Prescription #'.$rx->id])
@section('content')
<div class="row tools"><a href="/prescriptions">Prescription register</a>@if(auth()->user()->allows('settings.manage'))<a class="btn secondary" href="/prescription-templates">Template studio</a>@endif
@if($rx->verified_at && auth()->user()->allows('documents.print'))<a class="btn" href="/prescriptions/{{ $rx->id }}?print=1">Print verified dispensing copy</a>@endif</div>
@if(!$rx->verified_at)
<section class="draft"><h2>Transcribe prescription · {{ $rx->reference }}</h2><p>Copy only dispensed items listed on the original signed prescription. No dosage, diagnosis or clinical interpretation is generated.</p>
<form method="post" autocomplete="off">@csrf
<label>Print design<select name="template_id"><option value="">Standard existing layout</option>@foreach($templates as $template)<option value="{{ $template->id }}" @selected($template->is_default)>{{ $template->name }} · v{{ $template->version }}{{ $template->is_default?' · Default':'' }}</option>@endforeach</select><small>The chosen design is saved permanently with this verified copy.</small></label>
<div class="fields"><label>Patient code<input name="patient_code" required maxlength="60" placeholder="Use a code where possible"></label><label>Prescriber as written<input name="prescriber" required maxlength="120"></label><label>Original issue date<input type="date" name="issued" required max="{{ substr($rx->sold,0,10) }}"></label></div>
<details class="panel" style="margin-top:20px"><summary>Optional patient / clinical record — copy from the original</summary><p class="helper">Only record information you are authorized to retain. These fields are encrypted, never saved in reusable templates, and require a designed print template.</p>
<div class="fields form-grid-2"><label>Patient name (optional)<input name="clinical[patient_name]" maxlength="100" dir="auto"></label><label>Age as recorded<input name="clinical[age]" maxlength="20"></label><label>Sex<select name="clinical[sex]"><option value="">Not entered</option>@foreach(['Female','Male','Other','Not recorded'] as $sex)<option>{{ $sex }}</option>@endforeach</select></label>
@foreach(['bp'=>'BP / blood pressure','pulse'=>'PR / pulse','respiration'=>'RR / respiration','temperature'=>'Temperature','weight'=>'Weight'] as $key=>$label)<label>{{ $label }}<input name="clinical[{{ $key }}]" maxlength="30" placeholder="As written, including units" dir="auto"></label>@endforeach</div>
<label>Diagnosis as written (optional)<textarea name="clinical[diagnosis]" maxlength="500" rows="2" dir="auto"></textarea></label><label>Other original instructions / notes (optional)<textarea name="clinical[notes]" maxlength="2000" rows="3" dir="auto"></textarea></label>
</details>
@foreach($items as $item)<label>{{ $item->name }} · {{ $item->qty }} × {{ $item->unit }}<textarea name="directions[{{ $item->id }}]" maxlength="1000" rows="3" dir="auto" placeholder="Copy the original directions exactly"></textarea></label>@endforeach
<label class="check"><input type="checkbox" name="confirmed" value="1" required>I checked the selected template, identity, clinical details and directions against the original. Saving locks this copy.</label><button>Save verified copy</button><p class="helper">Clinical input is not retained in the session after a validation error; recheck it against the original before resubmitting.</p>
</form></section>
@else
<section class="paper"><h1>Verified dispensing copy</h1><p>Original reference {{ $rx->reference }} · Issued {{ $rx->issued }}</p>
@if($rx->template_snapshot)@php($snapshot=json_decode($rx->template_snapshot,true))<p class="notice">Saved print design: {{ $snapshot['name'] }} · v{{ $snapshot['version'] }}. Later template edits do not change this copy.</p>@endif
<div class="pair"><div><small>Patient code</small><b>{{ $rx->patient_code }}</b></div><div><small>Prescriber</small><b>{{ $rx->prescriber }}</b></div></div>
@if($clinical)<details class="panel"><summary>Recorded clinical details</summary>@foreach($clinical as $key=>$value)<p><b>{{ ucfirst(str_replace('_',' ',$key)) }}:</b> <span dir="auto" style="white-space:pre-wrap">{{ $value }}</span></p>@endforeach</details>@endif
@foreach($items as $item)<article><h2>{{ $loop->iteration }}. {{ $item->name }}</h2><small>Dispensed {{ $item->qty }} × {{ $item->unit }}</small><div class="directions" dir="auto">{{ $item->directions }}</div></article>@endforeach
<p>Transcribed by {{ $rx->staff }} · {{ $rx->verified_at }} Kabul · Bill #{{ $rx->sale_id }}</p><b>For patient records only. No new prescription or refill authorization.</b></section>
@endif
@endsection
