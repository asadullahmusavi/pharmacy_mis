@extends('layout',['title'=>'Prescription #'.$rx->id])
@section('content')
<link rel="stylesheet" href="/prescription-form.css?v=1">
<div class="row tools"><a href="/prescriptions">← Prescription register</a>@if(auth()->user()->allows('settings.manage'))<a class="btn secondary" href="/prescription-templates">Template studio</a>@endif
@if($rx->verified_at && auth()->user()->allows('documents.print'))<a class="btn" href="/prescriptions/{{ $rx->id }}?print=1">Print verified dispensing copy</a>@endif</div>
@if(!$rx->verified_at)
@php
$copyId='RX-'.str_pad($rx->id,6,'0',STR_PAD_LEFT);
$selectedTemplate=(string)($formInput['template_id']??'');
$errorTarget=fn($key)=>preg_match('/^(patient_code|prescriber|issued|confirmed|template_id|directions(?:\.[0-9]+)?|clinical\.[a-z_]+)$/',$key)?'rx-'.str_replace('.','-',$key):'rx-copy-form';
@endphp
<div class="rx-workflow">
<section class="rx-intro" aria-labelledby="rx-intro-title">
    <div class="row"><h2 id="rx-intro-title">Prepare a prescription copy</h2><span class="tag warn">Not yet verified</span></div>
    <p>Have the original signed prescription beside you. Complete the required details, copy the medicine directions, then check and save. This records an existing prescription; it does not create a new one.</p>
    <div class="rx-reference-grid">
        <div><small>Copy ID · automatic</small><b>{{ $copyId }}</b></div>
        <div><small>Original reference · already recorded</small><b dir="auto">{{ $rx->reference }}</b></div>
        <div><small>Linked sale · automatic</small><b>Bill #{{ $rx->sale_id }}</b><small>Sale date: {{ substr($rx->sold,0,10) }}</small></div>
    </div>
    <details class="rx-code-help"><summary>Which code or ID should I use?</summary>
        <p><b>Patient code:</b> use the patient's existing code from your clinic / pharmacy register. Otherwise, keep <b>{{ $suggestedCode }}</b> as a reference for this visit. It is not a national ID, and it does not create or find a patient account.</p>
        <p><b>Copy ID and bill number:</b> already assigned by the system. Do not enter them into the doctor's name or medicine directions. <b>Original reference:</b> the reference entered when the sale was recorded; it is not the patient code.</p>
        <p>Do not use a phone number or national ID as a searchable prescription reference. Never invent a doctor's name, date, diagnosis, or medicine instructions.</p>
    </details>
</section>
<div class="rx-step-links" aria-label="Prescription form sections">
    <a href="#rx-step-1">1 · Patient &amp; original</a><a href="#rx-step-2">2 · Medicine directions</a><a href="#rx-step-3">3 · Print &amp; optional details</a><a href="#rx-step-4">4 · Check &amp; save</a>
</div>
<div class="notice bad rx-errors" id="rx-errors" role="alert" tabindex="-1" data-rx-errors="{{ json_encode($rxErrors->messages(),JSON_UNESCAPED_UNICODE) }}" @if(!$rxErrors->any()) hidden @endif>
    <h2>Check the highlighted fields</h2><p>Your entries are still here. Nothing has been saved from this submission.</p>
    <ul>@foreach($rxErrors->messages() as $key=>$messages)@foreach($messages as $message)<li><a href="#{{ $errorTarget($key) }}">{{ $message }}</a></li>@endforeach @endforeach</ul>
</div>
<form method="post" action="/prescriptions/{{ $rx->id }}" id="rx-copy-form" autocomplete="off" data-suggested-code="{{ $suggestedCode }}">@csrf
<section id="rx-step-1" class="rx-step" aria-labelledby="rx-step-1-title">
    <h2 id="rx-step-1-title"><span class="rx-step-number">1</span> Patient &amp; original prescription</h2>
    <p class="helper">All three fields are required. Only the patient / visit code is suggested automatically.</p>
    <div class="rx-fields">
        <div class="rx-field"><label for="rx-patient_code">Patient code <span class="rx-required">Required</span></label>
            <input id="rx-patient_code" name="patient_code" required maxlength="60" value="{{ $formInput['patient_code']??'' }}" data-rx-label="Patient code" aria-describedby="rx-patient-help rx-error-patient_code" dir="auto">
            <small id="rx-patient-help">Existing register code, for example PT-0042, or keep the suggested visit code. No patient account or national ID is required.</small>
            <button type="button" class="secondary rx-code-button" id="rx-use-code" hidden>Use {{ $suggestedCode }}</button>
            @include('prescription-field-error',['field'=>'patient_code'])
        </div>
        <div class="rx-field"><label for="rx-prescriber">Prescriber as written <span class="rx-required">Required</span></label>
            <input id="rx-prescriber" name="prescriber" required maxlength="120" value="{{ $formInput['prescriber']??'' }}" placeholder="Doctor's name from the original" data-rx-label="Prescriber name" aria-describedby="rx-prescriber-help rx-error-prescriber" dir="auto">
            <small id="rx-prescriber-help">Copy the doctor's / prescriber's name, not your staff name or a registration number.</small>
            @include('prescription-field-error',['field'=>'prescriber'])
        </div>
        <div class="rx-field"><label for="rx-issued">Original issue date <span class="rx-required">Required</span></label>
            <input id="rx-issued" type="date" name="issued" required max="{{ substr($rx->sold,0,10) }}" value="{{ $formInput['issued']??'' }}" data-rx-label="Original issue date" aria-describedby="rx-issued-help rx-error-issued">
            <small id="rx-issued-help">Use the date on the original, not automatically today's date. Latest allowed: {{ substr($rx->sold,0,10) }} (sale date).</small>
            @include('prescription-field-error',['field'=>'issued'])
        </div>
    </div>
</section>
<section id="rx-step-2" class="rx-step" aria-labelledby="rx-step-2-title">
    <div class="row"><h2 id="rx-step-2-title"><span class="rx-step-number">2</span> Medicine directions</h2><span class="tag" id="rx-item-count">{{ $items->count() }} dispensed {{ $items->count()===1?'medicine':'medicines' }}</span></div>
    <p id="rx-directions-help"><b>Required: enter the original directions for at least one medicine.</b> Names and dispensed quantities already come from the sale. Complete only medicines listed on the original prescription. A medicine left blank will not appear on this copy.</p>
    <div id="rx-directions" tabindex="-1" aria-describedby="rx-directions-help rx-error-directions">
        @include('prescription-field-error',['field'=>'directions'])
        @forelse($items as $item)
        <article class="rx-medicine" data-rx-medicine>
            <div class="row"><h3>{{ $loop->iteration }}. <bdi>{{ $item->name }}</bdi></h3><span class="tag">Dispensed: {{ $item->qty }} × {{ $item->unit }}</span></div>
            <label for="rx-directions-{{ $item->id }}">Original directions for {{ $item->name }}</label>
            <textarea id="rx-directions-{{ $item->id }}" name="directions[{{ $item->id }}]" maxlength="1000" rows="3" dir="auto" placeholder="Copy the exact instructions from the original prescription. Do not guess." data-rx-directions data-rx-label="Directions for {{ $item->name }}" aria-describedby="rx-medicine-help-{{ $item->id }} rx-error-directions-{{ $item->id }}">{{ $formInput['directions'][$item->id]??'' }}</textarea>
            <small id="rx-medicine-help-{{ $item->id }}">Copy the dose, frequency, duration and other instructions only when written on the original. If missing or unreadable, ask the authorized prescriber before verifying this copy.</small>
            @include('prescription-field-error',['field'=>'directions.'.$item->id])
        </article>
        @empty
        <p class="notice warn">No dispensed medicines are linked to this sale. Check the linked sale before preparing a copy. Saving is unavailable.</p>
        @endforelse
    </div>
</section>
<section id="rx-step-3" class="rx-step" aria-labelledby="rx-step-3-title">
    <h2 id="rx-step-3-title"><span class="rx-step-number">3</span> Print design &amp; optional details</h2>
    <div class="rx-field"><label for="rx-template_id">Print design</label>
        <select id="rx-template_id" name="template_id" data-rx-label="Print design" aria-describedby="rx-template-help rx-error-template_id">
            <option value="" @selected($selectedTemplate==='')>Standard existing layout</option>
            @if($selectedTemplate!=='' && !$templates->contains(fn($template)=>(string)$template->id===$selectedTemplate))<option value="{{ $selectedTemplate }}" selected disabled>Unavailable print design — choose another</option>@endif
            @foreach($templates as $template)<option value="{{ $template->id }}" @selected($selectedTemplate===(string)$template->id)>{{ $template->name }} · v{{ $template->version }}{{ $template->is_default?' · Default':'' }}</option>@endforeach
        </select>
        <small id="rx-template-help">Standard is enough for patient code, prescriber and medicine directions. Optional clinical details below need a designed template. The chosen design is locked with the saved copy.</small>
        @include('prescription-field-error',['field'=>'template_id'])
    </div>
    <details class="rx-optional" id="rx-optional" @if(array_filter($formInput['clinical']??[],fn($v)=>filled($v))) open @endif>
        <summary>Optional patient / clinical record — copy from the original</summary>
        <p class="helper">You can leave this entire section blank. Only copy information present on the original that you are authorized to retain. Do not estimate measurements or diagnose the patient.</p>
        <p id="rx-template-notice" class="notice warn" @if($selectedTemplate!=='') hidden @endif>A designed print template is needed only if you fill this section.@if($templates->isEmpty()) No active design is available; ask a manager to create one in Template studio.@else Choose one in the Print design field above.@endif</p>
        <div class="rx-fields rx-fields-two">
            @foreach(['patient_name'=>['Patient name',100,'Copy the name only if needed and authorized'],'age'=>['Age as recorded',20,'Copy the recorded age, including its unit']] as $key=>[$label,$max,$hint])
            <div class="rx-field"><label for="rx-clinical-{{ $key }}">{{ $label }} <span class="rx-optional-label">Optional</span></label><input id="rx-clinical-{{ $key }}" name="clinical[{{ $key }}]" maxlength="{{ $max }}" value="{{ $formInput['clinical'][$key]??'' }}" placeholder="{{ $hint }}" dir="auto" data-rx-label="{{ $label }}" aria-describedby="rx-error-clinical-{{ $key }}">@include('prescription-field-error',['field'=>'clinical.'.$key])</div>
            @endforeach
            <div class="rx-field"><label for="rx-clinical-sex">Sex <span class="rx-optional-label">Optional</span></label><select id="rx-clinical-sex" name="clinical[sex]" data-rx-label="Sex" aria-describedby="rx-error-clinical-sex"><option value="">Not entered</option>@foreach(['Female','Male','Other','Not recorded'] as $sex)<option @selected(($formInput['clinical']['sex']??'')===$sex)>{{ $sex }}</option>@endforeach</select>@include('prescription-field-error',['field'=>'clinical.sex'])</div>
            @foreach(['bp'=>'BP / blood pressure','pulse'=>'PR / pulse','respiration'=>'RR / respiration','temperature'=>'Temperature','weight'=>'Weight'] as $key=>$label)
            <div class="rx-field"><label for="rx-clinical-{{ $key }}">{{ $label }} <span class="rx-optional-label">Optional</span></label><input id="rx-clinical-{{ $key }}" name="clinical[{{ $key }}]" maxlength="30" value="{{ $formInput['clinical'][$key]??'' }}" placeholder="As written, including units" dir="auto" data-rx-label="{{ $label }}" aria-describedby="rx-error-clinical-{{ $key }}">@include('prescription-field-error',['field'=>'clinical.'.$key])</div>
            @endforeach
        </div>
        @foreach(['diagnosis'=>['Diagnosis as written',500,2],'notes'=>['Other original instructions / notes',2000,3]] as $key=>[$label,$max,$rows])
        <div class="rx-field"><label for="rx-clinical-{{ $key }}">{{ $label }} <span class="rx-optional-label">Optional</span></label><textarea id="rx-clinical-{{ $key }}" name="clinical[{{ $key }}]" maxlength="{{ $max }}" rows="{{ $rows }}" dir="auto" placeholder="Leave blank when not recorded on the original" data-rx-label="{{ $label }}" aria-describedby="rx-error-clinical-{{ $key }}">{{ $formInput['clinical'][$key]??'' }}</textarea>@include('prescription-field-error',['field'=>'clinical.'.$key])</div>
        @endforeach
        @include('prescription-field-error',['field'=>'clinical'])
    </details>
</section>
<section id="rx-step-4" class="rx-step rx-save" aria-labelledby="rx-step-4-title">
    <h2 id="rx-step-4-title"><span class="rx-step-number">4</span> Check &amp; save</h2>
    <p id="rx-progress" class="helper" role="status">Check the original against your entries. Saving locks this copy and does not create another sale.</p>
    <details id="rx-review" hidden><summary>Review what will be saved</summary><div id="rx-review-content"></div></details>
    <label class="check" for="rx-confirmed"><input id="rx-confirmed" type="checkbox" name="confirmed" value="1" required data-rx-label="Verification confirmation" aria-describedby="rx-error-confirmed">I compared the patient code, prescriber, date, included medicines, directions and print design with the original. I understand this copy will be locked.</label>
    @include('prescription-field-error',['field'=>'confirmed'])
    <div class="actions"><button type="submit" id="rx-save" @disabled($items->isEmpty())>Save verified copy</button><a class="btn secondary" href="/prescriptions">Back to register</a></div>
    <p class="helper">Validation errors keep your entries on this page. Unsaved entries are not a saved draft and are not stored in the browser or session. Refreshing or leaving the page can discard them.</p>
</section>
</form>
</div>
<script defer src="/prescription-form.js?v=1"></script>
@else
<section class="paper"><h1>Verified dispensing copy</h1><p class="notice">Saved and locked. This copy cannot be edited. Use the print button above to print the saved version.</p><p>Original reference {{ $rx->reference }} · Issued {{ $rx->issued }}</p>
@if($rx->template_snapshot)@php($snapshot=json_decode($rx->template_snapshot,true))<p class="notice">Saved print design: {{ $snapshot['name'] }} · v{{ $snapshot['version'] }}. Later template edits do not change this copy.</p>@endif
<div class="pair"><div><small>Patient code</small><b>{{ $rx->patient_code }}</b></div><div><small>Prescriber</small><b>{{ $rx->prescriber }}</b></div></div>
@if($clinical)<details class="panel"><summary>Recorded clinical details</summary>@foreach($clinical as $key=>$value)<p><b>{{ ucfirst(str_replace('_',' ',$key)) }}:</b> <span dir="auto" style="white-space:pre-wrap">{{ $value }}</span></p>@endforeach</details>@endif
@foreach($items as $item)<article><h2>{{ $loop->iteration }}. {{ $item->name }}</h2><small>Dispensed {{ $item->qty }} × {{ $item->unit }}</small><div class="directions" dir="auto">{{ $item->directions }}</div></article>@endforeach
<p>Transcribed by {{ $rx->staff }} · {{ $rx->verified_at }} Kabul · Bill #{{ $rx->sale_id }}</p><b>For patient records only. No new prescription or refill authorization.</b></section>
@endif
@endsection
