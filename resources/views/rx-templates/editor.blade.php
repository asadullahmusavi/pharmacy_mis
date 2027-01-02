@extends('layout',['title'=>$template?'Edit prescription template':'Create prescription template'])
@section('content')
<link rel="stylesheet" href="/rx-studio.css?v=1"><script defer src="/rx-studio.js?v=4"></script>
@php
$values=array_replace($design,collect(old())->only(array_keys($design))->all());
$usesCustom=in_array('custom',[$values['title_font'],$values['body_font']],true);
@endphp
<div class="quick-links"><a href="/prescription-templates">← Template library</a><a href="#template-help">How to use / رهنمای استفاده</a>@if($template && $template->is_active && auth()->user()->allows('documents.print'))<a href="/prescription-templates/{{ $template->id }}/print">Print saved blank pad</a>@endif</div>
<div class="rx-editor-toolbar"><div><span class="tag" id="rx-design-state">{{ $template?'Saved revision v'.$template->version:'New unsaved design' }}</span><small>Preview changes the design only. Save creates a revision.</small></div><div class="actions"><a class="btn secondary" href="#rx-editor-settings">Edit settings</a><a class="btn secondary" href="#rx-preview-panel">Jump to preview</a><a class="btn secondary" href="#rx-template-save">Review &amp; save</a></div></div>
<div class="rx-studio-grid">
<section class="rx-editor" id="rx-editor-settings"><form id="rx-template-form" method="post" action="{{ $template?'/prescription-templates/'.$template->id:'/prescription-templates' }}" enctype="multipart/form-data" data-presets="{{ json_encode($presets) }}" data-has-errors="{{ $errors->any()?'1':'0' }}">
@csrf
<input type="hidden" name="version" value="{{ old('version',$template->version??0) }}">
@if($template)<input type="hidden" name="template_id" value="{{ $template->id }}">@endif
@if($sourceId)<input type="hidden" name="source_id" value="{{ $sourceId }}">@endif
<div class="rx-editor-group"><h2>1. Design & paper</h2>
<label>Template name<input name="name" maxlength="100" required value="{{ old('name',$initialName) }}" placeholder="e.g. Main clinic — green A4"></label>
<div class="fields form-grid-2">
<label>Built-in style<select name="preset">@foreach($presets as $key=>$p)<option value="{{ $key }}" @selected($values['preset']===$key)>{{ $p['label'] }}</option>@endforeach</select></label>
<label>Paper size<select name="paper"><option value="a4" @selected($values['paper']==='a4')>A4 · 210 × 297 mm</option><option value="a5" @selected($values['paper']==='a5')>A5 · 148 × 210 mm</option></select></label>
<label>Header layout<select name="layout"><option value="split" @selected($values['layout']==='split')>English left / Dari right</option><option value="stacked" @selected($values['layout']==='stacked')>Large centred clinic title</option></select></label>
<label>Clinical column<select name="sidebar">@foreach(['left'=>'Left','right'=>'Right','none'=>'No sidebar'] as $key=>$label)<option value="{{ $key }}" @selected($values['sidebar']===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Page margin (mm)<input type="number" name="margin" min="8" max="16" value="{{ $values['margin'] }}" required></label>
<label>Clinical column width (%)<input type="number" name="sidebar_width" min="18" max="30" value="{{ $values['sidebar_width'] }}" required></label>
</div></div>
<details class="rx-editor-group" open><summary>2. Bilingual identity / مشخصات</summary><p class="helper">Enter actual information you are authorized to use. Leave unsupported titles and registration fields empty.</p>
<label>English clinic / practitioner name<input name="name_en" maxlength="100" value="{{ $values['name_en'] }}" placeholder="Your clinic name"></label>
<label>نام کلینیک / داکتر به دری<input name="name_fa" lang="fa" dir="rtl" maxlength="100" value="{{ $values['name_fa'] }}" placeholder="نام کلینیک شما"></label>
<label>English qualifications / services<textarea name="subtitle_en" maxlength="240" rows="3">{{ $values['subtitle_en'] }}</textarea></label>
<label>تخصص و خدمات به دری<textarea name="subtitle_fa" lang="fa" dir="rtl" maxlength="240" rows="3">{{ $values['subtitle_fa'] }}</textarea></label>
<label>Actual registration / license (optional)<input name="registration" maxlength="80" value="{{ $values['registration'] }}"></label>
</details>
<details class="rx-editor-group" open><summary>3. Fonts & colours / خط و رنگ</summary>
<div class="fields form-grid-2">
@foreach(['title_font'=>'Heading font','body_font'=>'Body / directions font'] as $key=>$label)
<label>{{ $label }}<select name="{{ $key }}">@foreach($fonts as $font=>$name)<option value="{{ $font }}" @selected($values[$key]===$font)>{{ $name }}</option>@endforeach</select></label>
@endforeach
<label>Heading size (pt)<input type="number" name="title_size" min="16" max="32" value="{{ $values['title_size'] }}" required></label><label>Body size (pt)<input type="number" name="body_size" min="9" max="14" value="{{ $values['body_size'] }}" required></label>
<label>Primary colour<input type="color" name="accent" value="{{ $values['accent'] }}"></label><label>Secondary colour<input type="color" name="secondary" value="{{ $values['secondary'] }}"></label>
</div>
<label>Other installed font family<input type="text" name="custom_font" maxlength="60" value="{{ $usesCustom?$values['custom_font']:'' }}" placeholder="e.g. B Titr" autocomplete="off" spellcheck="false" aria-describedby="rx-custom-font-help"></label>
<p class="helper" id="rx-custom-font-help">Only used when the heading or body font is “Another installed font”. Enter a font family name, not an email address. For Titr / B Titr, leave this field empty.</p>
<p class="helper">Vazirmatn: {{ $fontStatus['vazirmatn']?'installed on this server':'not installed on this server — run php artisan rx:fonts' }}. Titr/B Titr, Nazanin, Mitra, Amiri and other local fonts must be installed on the printing PC. The preview reports unavailable fonts; a substituted font is not an exact match.</p>
</details>
<details class="rx-editor-group"><summary>4. Logo & watermark / نشان</summary>
<label>Upload your logo<input name="logo" type="file" accept="image/png,image/jpeg,image/webp"><small>PNG/JPEG/WebP, up to 256 KB and 1400 × 1400 px. No SVG or external URLs. PHP GD sanitizes the image.</small></label>
@if(!empty($design['logo_data']))<img class="rx-logo-thumb" src="{{ $design['logo_data'] }}" alt="Current template logo">@endif
<input type="hidden" name="remove_logo" value="0"><label class="check"><input type="checkbox" name="remove_logo" value="1">Remove saved logo</label>
@foreach(['show_logo'=>'Show logo in header','watermark_logo'=>'Use logo as a faint watermark'] as $key=>$label)
<input type="hidden" name="{{ $key }}" value="0"><label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked($values[$key])>{{ $label }}</label>
@endforeach
<label>Watermark text (optional)<input name="watermark_text" maxlength="70" dir="auto" value="{{ $values['watermark_text'] }}"></label><label>Watermark opacity (%)<input name="watermark_opacity" type="number" min="0" max="12" value="{{ $values['watermark_opacity'] }}" required></label>
</details>
<details class="rx-editor-group"><summary>5. Contact footer / آدرس و تماس</summary>
<label>Address in English<textarea name="address_en" rows="2" maxlength="180">{{ $values['address_en'] }}</textarea></label>
<label>آدرس به دری<textarea name="address_fa" lang="fa" dir="rtl" rows="2" maxlength="180">{{ $values['address_fa'] }}</textarea></label>
<div class="fields form-grid-2"><label>Telephone<input name="phone" maxlength="50" value="{{ $values['phone'] }}"></label><label>Email<input name="email" maxlength="100" value="{{ $values['email'] }}"></label></div>
<label>Administrative footer note / یادداشت<input name="footer_note" maxlength="220" dir="auto" value="{{ $values['footer_note'] }}" placeholder="e.g. Please bring this record to your next visit."></label><p class="helper">Use this for contact/visit guidance, not generic dosing instructions. Patient-specific directions are transcribed and verified separately.</p>
</details>
<div class="rx-editor-group" id="rx-template-save"><h2>6. Save this design</h2><div class="fields form-grid-2"><label>Status<select name="is_active"><option value="1" @selected((string)old('is_active',(int)($template->is_active??1))==='1')>Active</option><option value="0" @selected((string)old('is_active',(int)($template->is_active??1))==='0')>Archived</option></select></label><label>Default for new copies<select name="is_default"><option value="0" @selected(!(bool)old('is_default',$template->is_default??false))>No</option><option value="1" @selected((bool)old('is_default',$template->is_default??false))>Yes</option></select></label></div>
<label class="check"><input type="checkbox" name="identity_confirmed" value="1" required>I am authorized to use this identity, logo and installed fonts; no signature or seal has been fabricated.</label><label>Your manager password<input name="actor_password" type="password" autocomplete="current-password" required></label>
<div class="form-actions"><button type="button" class="secondary" id="rx-preview-button">Refresh preview</button><button type="submit">Save template</button></div><p class="helper">Saving creates a new revision. Existing verified copies are never changed.</p></div>
</form></section>
<div class="rx-preview-panel" id="rx-preview-panel"><div class="rx-preview-top"><div><b>Live print preview</b><small>Fictional placeholders only · not a patient record</small></div><span id="rx-preview-state" role="status" aria-live="polite">Preview requires JavaScript</span></div><p id="rx-preview-error" class="notice bad" role="alert" hidden></p><p id="rx-preview-stale" class="rx-preview-stale" hidden>The displayed preview is not current. Refresh it before reviewing your design.</p><p id="rx-preview-recovery" class="helper" hidden><a href="/login" target="_blank" rel="noopener noreferrer">Sign in in another tab</a>, then use Refresh preview. Your entries remain here.</p><noscript><p class="notice warn">Live preview requires JavaScript. You can still save this form, then open the saved blank pad to inspect it.</p></noscript><iframe id="rx-preview-frame" title="Prescription template live preview" sandbox="allow-scripts allow-same-origin allow-modals" referrerpolicy="no-referrer"></iframe></div>
</div>
@include('rx-templates.help')
@endsection
