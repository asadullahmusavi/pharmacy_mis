@extends('layout',['title'=>'Barchi prescription examples'])
@section('content')
<div class="row tools"><a href="/prescriptions">← Prescription register</a><a class="btn" href="/prescriptions/start">Create a real copy from a sale</a></div>
<section><h2>Real facility references · fictional patient examples</h2><p>The names and locations below come from the linked public sources, checked on 2 January 2027. They are not your pharmacy's issuing identity. Samples contain no real patients, prescribers, doses, signatures or endorsements.</p><p class="notice">Practice prints do not create prescriptions, sales, stock movements or accounting entries. Nothing is inserted into your live records.</p></section>
@foreach($facilities as $key=>$facility)
<section data-example="{{ $key }}"><div class="row"><div><h2>{{ $facility['name'] }}</h2><p lang="fa" dir="rtl">{{ $facility['name_fa'] }}</p></div><span class="tag">{{ $facility['type'] }}</span></div>
<p>{{ $facility['address'] }}</p><p class="helper">{{ $facility['note'] }}</p>
<p><b>Filled example:</b> DEMO-PAT-{{ str_pad($loop->iteration,3,'0',STR_PAD_LEFT) }} · Sample patient {{ $loop->iteration }} · Fictional training prescriber · Two example medicine rows.</p>
<div class="actions">@if(auth()->user()->allows('documents.print'))<a class="btn" href="/prescriptions/examples/{{ $key }}/print">Open {{ $facility['example'] }}</a>@endif<a href="{{ $facility['source'] }}" target="_blank" rel="noopener noreferrer">Public source: {{ $facility['publisher'] }}</a></div><small>Source date: {{ $facility['source_date'] }}. Public metadata is not confirmation of current operating hours or availability.</small></section>
@endforeach
@endsection
