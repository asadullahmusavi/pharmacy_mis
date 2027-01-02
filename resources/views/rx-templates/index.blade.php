@extends('layout',['title'=>'Prescription template studio'])
@section('content')
<link rel="stylesheet" href="/rx-studio.css?v=1">
<div class="rx-studio-intro"><div><span class="eyebrow">DESIGN • PREVIEW • PRINT</span><h2>A familiar clinic pad. Your own identity.</h2><p>Start from a built-in design, edit English and Dari headings, then choose fonts, colours, logo and paper size. Reference designs are structural inspiration—not copied doctor identities.</p></div><a href="/print-settings" class="btn secondary">Business print settings</a></div>
<div class="rx-preset-grid">
@foreach($presets as $key=>$preset)
<a class="rx-preset-card" href="/prescription-templates/create?preset={{ $key }}" style="--sample-accent:{{ $preset['accent'] }};--sample-secondary:{{ $preset['secondary'] }}">
<div class="rx-mini-pad"><div class="rx-mini-header"><span>Clinic name</span><b lang="fa" dir="rtl">نام کلینیک</b></div><div class="rx-mini-info"></div><div class="rx-mini-body {{ $preset['sidebar']==='none'?'no-sidebar':'' }}"><small>Clinical<br>Record</small><i>℞</i></div><div class="rx-mini-footer"></div></div>
<h3>{{ $preset['label'] }}</h3><p>{{ $preset['hint'] }}</p><span>Customize design →</span></a>
@endforeach
</div>
<section><div class="section-heading"><div><h2>Your saved templates</h2><p class="helper">Default designs are preselected for new dispensing copies. Archiving does not alter existing verified records.</p></div></div>
<div class="table"><table><thead><tr><th>Template</th><th>Revision / status</th><th>Actions</th></tr></thead><tbody>
@forelse($templates as $template)
<tr><td><b>{{ $template->name }}</b>@if($template->is_default)<span class="tag">Default</span>@endif</td><td>v{{ $template->version }} · {{ $template->is_active?'Active':'Archived' }}<small>{{ $template->updated_at }}</small></td><td><div class="actions"><a class="btn secondary" href="/prescription-templates/{{ $template->id }}/edit">Edit design</a><a href="/prescription-templates/{{ $template->id }}/edit?copy=1">Duplicate</a>@if($template->is_active && auth()->user()->allows('documents.print'))<a href="/prescription-templates/{{ $template->id }}/print">Print blank pad</a>@endif</div></td></tr>
@empty<tr><td colspan="3" class="empty-state"><h3>No saved templates yet</h3><p>Choose one of the five designs above to create your first.</p></td></tr>
@endforelse
</tbody></table></div></section>
@include('rx-templates.help')
@endsection
