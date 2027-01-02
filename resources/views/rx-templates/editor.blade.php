@extends('layout',['title'=>$template?'Edit template':'Create template'])
@section('content')
<link rel="stylesheet" href="/rx-studio.css?v=2"><link rel="stylesheet" href="/rx-live.css?v=1"><script defer src="/rx-studio.js?v=5"></script><script defer src="/rx-live.js?v=1"></script>
@include('rx-templates.fonts')
@php
$oldValue=fn($key,$fallback)=>is_scalar(old($key,$fallback))?old($key,$fallback):$fallback;
$values=array_replace($design,collect(old())->only(array_keys($design))->filter(fn($value)=>is_scalar($value)||$value===null)->all());
$usesCustom=in_array('custom',[$values['title_font'],$values['body_font']],true);
$groupHasError=fn(array $keys)=>collect($keys)->contains(fn($key)=>$errors->has($key));
@endphp
<div class="studio-shell studio-with-live">
<div class="studio-toolbar"><a href="/prescription-templates">← Template library</a><span class="tag" id="rx-design-state">{{ $template?'Saved revision v'.$template->version:'New design' }}</span>@if($template && $template->is_active && auth()->user()->allows('documents.print'))<a href="/prescription-templates/{{ $template->id }}/print">Print saved pad</a>@endif</div>
<form id="rx-template-form" method="post" action="{{ $template?'/prescription-templates/'.$template->id:'/prescription-templates' }}" enctype="multipart/form-data" novalidate data-presets="{{ json_encode($presets) }}" data-has-errors="{{ $errors->any()?'1':'0' }}">
@csrf
<input type="hidden" name="version" value="{{ $oldValue('version',$template->version??0) }}">
@if($template)<input type="hidden" name="template_id" value="{{ $template->id }}">@endif
@if($sourceId)<input type="hidden" name="source_id" value="{{ $sourceId }}">@endif
<div class="studio-workbench"><div class="studio-controls">
<section class="studio-basics" aria-labelledby="studio-basics-title">
<div class="studio-section-title"><div><h2 id="studio-basics-title">Start with the basics</h2><p class="helper">Name your template and enter your clinic name. The other settings are already prepared.</p></div><button type="button" class="secondary" data-preview-open hidden>Preview design</button></div>
<div class="fields studio-basics-grid">
<label>Template name<input name="name" maxlength="100" required value="{{ $oldValue('name',$initialName) }}" placeholder="e.g. Main clinic A4"></label>
<label>Style<select name="preset">@foreach($presets as $key=>$p)<option value="{{ $key }}" @selected($values['preset']===$key)>{{ $p['label'] }}</option>@endforeach</select></label>
<label>Paper<select name="paper"><option value="a4" @selected($values['paper']==='a4')>A4</option><option value="a5" @selected($values['paper']==='a5')>A5</option></select></label>
</div>
<div class="fields form-grid-2">
<label>Clinic / practitioner name in English<input name="name_en" maxlength="100" value="{{ $values['name_en'] }}" placeholder="Your authorized clinic name"></label>
<label lang="fa" dir="rtl">نام کلینیک / داکتر به دری<input name="name_fa" maxlength="100" value="{{ $values['name_fa'] }}" placeholder="نام کلینیک شما"></label>
</div><div class="fields form-grid-2">@foreach(['title_font'=>'Heading font','body_font'=>'Body / directions font'] as $key=>$label)<label>{{ $label }}<select name="{{ $key }}">@foreach($fonts as $font=>$name)<option value="{{ $font }}" @selected($values[$key]===$font)>{{ $name }}</option>@endforeach</select></label>@endforeach</div><p class="helper">Enter the real identity in at least one language. The small design updates live; full print preview checks the final pages.</p>
</section>
<details class="studio-options-disclosure" id="studio-options" @if($groupHasError(array_merge(array_diff(array_keys($design),['name_en','name_fa','preset','paper']),['logo','remove_logo','is_active','is_default']))) open @endif><summary>More design options <span>Fonts, logo, layout &amp; contact</span></summary><div class="studio-options" aria-label="Optional design settings">
<details class="studio-extra" @if($groupHasError(['subtitle_en','subtitle_fa','registration'])) open @endif><summary>Qualifications &amp; registration <span>Optional</span></summary><div class="studio-extra-body">
<div class="fields form-grid-2"><label>English qualifications / services<textarea name="subtitle_en" maxlength="240" rows="2">{{ $values['subtitle_en'] }}</textarea></label><label lang="fa" dir="rtl">تخصص و خدمات به دری<textarea name="subtitle_fa" maxlength="240" rows="2">{{ $values['subtitle_fa'] }}</textarea></label></div>
<label>Actual registration / licence<input name="registration" maxlength="80" value="{{ $values['registration'] }}"></label><p class="helper">Leave unsupported titles and registration fields empty.</p>
</div></details>
<details class="studio-extra" id="studio-fonts" @if($groupHasError(['title_font','body_font','title_size','body_size','accent','secondary','custom_font'])) open @endif><summary>Fonts &amp; colours <span>Change only when needed</span></summary><div class="studio-extra-body">
<div class="fields form-grid-2">
<label>Heading size (pt)<input type="number" name="title_size" min="16" max="32" value="{{ $values['title_size'] }}" required></label><label>Body size (pt)<input type="number" name="body_size" min="9" max="14" value="{{ $values['body_size'] }}" required></label>
<label>Primary colour<input type="color" name="accent" value="{{ $values['accent'] }}"></label><label>Secondary colour<input type="color" name="secondary" value="{{ $values['secondary'] }}"></label></div>
<label>Other installed font family<input name="custom_font" maxlength="60" value="{{ $usesCustom?$values['custom_font']:'' }}" placeholder="e.g. B Titr" autocomplete="off" spellcheck="false" aria-describedby="rx-custom-font-help"></label>
<p class="helper" id="rx-custom-font-help">Only used for “Another installed font”. Leave this empty for Vazirmatn, Lalezar and Titr (FarsiWeb), which the app serves locally. Legacy B Titr and other PC fonts must be installed on that PC.</p>
<p class="helper">@foreach(['vazirmatn'=>'Vazirmatn','lalezar'=>'Lalezar','titr_web'=>'Titr (FarsiWeb)'] as $key=>$label){{ $label }}: {{ ($fontStatus[$key]??false)?'installed':'not installed' }}{{ $loop->last?'.':' · ' }}@endforeach Run <code>php artisan rx:fonts</code> to install or repair all three. Legacy B Titr still needs the PC font.</p>
</div></details>
<details class="studio-extra" id="studio-layout" @if($groupHasError(['layout','sidebar','margin','sidebar_width','logo','remove_logo','show_logo','watermark_logo','watermark_text','watermark_opacity'])) open @endif><summary>Page layout, logo &amp; watermark <span>Optional</span></summary><div class="studio-extra-body">
<div class="fields form-grid-2"><label>Header layout<select name="layout"><option value="split" @selected($values['layout']==='split')>English left / Dari right</option><option value="stacked" @selected($values['layout']==='stacked')>Centred clinic title</option></select></label><label>Clinical column<select name="sidebar">@foreach(['left'=>'Left','right'=>'Right','none'=>'No sidebar'] as $key=>$label)<option value="{{ $key }}" @selected($values['sidebar']===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Page margin (mm)<input type="number" name="margin" min="8" max="16" value="{{ $values['margin'] }}" required></label><label>Clinical column width (%)<input type="number" name="sidebar_width" min="18" max="30" value="{{ $values['sidebar_width'] }}" required></label></div>
<label>Upload your logo<input name="logo" type="file" accept="image/png,image/jpeg,image/webp"><small>PNG, JPEG or WebP; up to 256 KB and 1400 × 1400 px. Logo upload requires PHP GD.</small></label>
@if(!empty($design['logo_data']))<img class="rx-logo-thumb" src="{{ $design['logo_data'] }}" alt="Current saved template logo" loading="lazy">@endif
<input type="hidden" name="remove_logo" value="0"><label class="check"><input type="checkbox" name="remove_logo" value="1">Remove saved logo</label>
@foreach(['show_logo'=>'Show logo in header','watermark_logo'=>'Use logo as a faint watermark'] as $key=>$label)<input type="hidden" name="{{ $key }}" value="0"><label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked($values[$key])>{{ $label }}</label>@endforeach
<div class="fields form-grid-2"><label>Watermark text<input name="watermark_text" maxlength="70" dir="auto" value="{{ $values['watermark_text'] }}"></label><label>Watermark opacity (%)<input name="watermark_opacity" type="number" min="0" max="12" value="{{ $values['watermark_opacity'] }}" required></label></div>
</div></details>
<details class="studio-extra" @if($groupHasError(['address_en','address_fa','phone','email','footer_note'])) open @endif><summary>Address &amp; contact footer <span>Optional</span></summary><div class="studio-extra-body">
<div class="fields form-grid-2"><label>Address in English<textarea name="address_en" rows="2" maxlength="180">{{ $values['address_en'] }}</textarea></label><label lang="fa" dir="rtl">آدرس به دری<textarea name="address_fa" rows="2" maxlength="180">{{ $values['address_fa'] }}</textarea></label><label>Telephone<input name="phone" maxlength="50" value="{{ $values['phone'] }}"></label><label>Email<input name="email" maxlength="100" value="{{ $values['email'] }}"></label></div>
<label>Administrative footer note<input name="footer_note" maxlength="220" dir="auto" value="{{ $values['footer_note'] }}"></label><p class="helper">For contact or visit information, not general dosing instructions.</p>
</div></details>
<details class="studio-extra" @if($groupHasError(['is_active','is_default'])) open @endif><summary>Availability &amp; default <span>{{ (bool)old('is_active',$template->is_active??true)?'Active':'Archived' }}{{ (bool)old('is_default',$template->is_default??false)?' · Default':'' }}</span></summary><div class="studio-extra-body"><div class="fields form-grid-2"><label>Status<select name="is_active"><option value="1" @selected((string)old('is_active',(int)($template->is_active??1))==='1')>Active</option><option value="0" @selected((string)old('is_active',(int)($template->is_active??1))==='0')>Archived</option></select></label><label>Default for new copies<select name="is_default"><option value="0" @selected(!(bool)old('is_default',$template->is_default??false))>No</option><option value="1" @selected((bool)old('is_default',$template->is_default??false))>Yes</option></select></label></div><p class="helper">Archived templates cannot be used for new copies. Existing verified copies keep their saved design.</p></div></details>
</div></details>
<section class="studio-save" id="rx-template-save" aria-labelledby="studio-save-title"><h2 id="studio-save-title">Save your template</h2><label class="check"><input type="checkbox" name="identity_confirmed" value="1" required>I am authorized to use this identity, logo and fonts. No signature or seal has been fabricated.</label><div class="studio-save-row"><label>Your manager password<input name="actor_password" type="password" autocomplete="current-password" required></label><div class="actions"><button type="button" class="secondary" id="rx-preview-button" data-preview-open hidden>Preview design</button><button type="submit">Save template</button></div></div><p class="helper">Preview does not save. Saving creates a revision; existing verified copies are unchanged.</p><noscript><p class="helper">Save this form, then choose Print saved pad to inspect it. The on-demand preview requires JavaScript.</p></noscript></section>
</div>
@include('rx-templates.live')
</div></form>
@include('rx-templates.help')
</div>
<dialog id="rx-preview-dialog" class="studio-preview-dialog" aria-labelledby="rx-preview-title"><div class="studio-preview-heading"><div><h2 id="rx-preview-title">Print preview</h2><small>Design only · fictional placeholders · not a saved revision</small></div><button type="button" class="secondary" data-preview-close autofocus>Close preview</button></div><div id="rx-preview-panel" class="studio-preview-body" data-stale="true"><p id="rx-preview-state" role="status" aria-live="polite">Choose Preview design to load this view.</p><p id="rx-preview-error" class="notice bad" role="alert" hidden></p><p id="rx-preview-recovery" class="helper" hidden><a href="/login" target="_blank" rel="noopener noreferrer">Sign in in another tab</a>, then select Refresh preview. Your edits remain in the form.</p><div id="rx-preview-host"></div></div><div class="studio-preview-footer"><span class="helper">Close this preview to continue editing.</span><button type="button" class="secondary" id="rx-preview-refresh">Refresh preview</button></div></dialog>
@endsection
