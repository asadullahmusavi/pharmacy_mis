@php
$d=$design;
$width=$d['paper']==='a5'?148:210;
$height=$d['paper']==='a5'?210:297;
$fontFamily=App\Services\RxTemplates::family($d['body_font'],$d['custom_font']);
$titleFamily=App\Services\RxTemplates::family($d['title_font'],$d['custom_font']);
$vitals=['bp'=>'BP / فشار خون','pulse'=>'PR / نبض','respiration'=>'RR / تنفس','temperature'=>'T / حرارت','weight'=>'Weight / وزن'];
@endphp
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><title>{{ $reference }} · Prescription print</title>
<link rel="stylesheet" href="/rx-paper.css?v=1"><script defer src="/rx-paper.js?v=1"></script>
<style>
@font-face{font-family:RxVazirmatn;src:local('Vazirmatn')@if($fontStatus['vazirmatn']),url('/fonts/rx/Vazirmatn.woff2') format('woff2')@endif; font-weight:100 900;font-display:swap}
@font-face{font-family:RxTitr;src:local('B Titr'),local('Titr'),local('Bahij Titr Bold');font-weight:100 900;font-display:swap}
@page{size:{{ $d['paper']==='a5'?'A5':'A4' }} portrait;margin:{{ (int)$d['margin'] }}mm}
</style>
</head>
<body class="rx-document rx-mode-{{ $mode }} rx-preset-{{ $d['preset'] }}" data-mode="{{ $mode }}" data-title-font="{{ $d['title_font'] }}" data-body-font="{{ $d['body_font'] }}" data-custom-font="{{ $d['custom_font'] }}" data-local-vazirmatn="{{ $fontStatus['vazirmatn']?'1':'0' }}"
style="--rx-accent:{{ $d['accent'] }};--rx-secondary:{{ $d['secondary'] }};--rx-width:{{ $width-2*(int)$d['margin'] }}mm;--rx-height:{{ $height-2*(int)$d['margin']-0.5 }}mm;--rx-sidebar:{{ (int)$d['sidebar_width'] }}%;--rx-title-size:{{ (int)$d['title_size'] }}pt;--rx-body-size:{{ (int)$d['body_size'] }}pt;--rx-watermark:{{ (int)$d['watermark_opacity']/100 }};--rx-font:{{ $fontFamily }};--rx-title-font:{{ $titleFamily }}">
<div class="rx-toolbar"><a href="{{ $backUrl }}" target="_top">← Back</a><span>{{ strtoupper($d['paper']) }} · 100% scale · Browser headers/footers OFF · Background graphics ON</span><button type="button" id="rx-print-button" disabled>Print / Save PDF</button></div>
<div class="rx-screen-notes"><p id="rx-print-status" role="status">Preparing page layout…</p><p id="rx-font-warning" role="status" hidden></p>@if($mode==='blank')<p>Blank stationery only. Complete and sign through an authorized practitioner. The application does not generate a signature or issue treatment instructions.</p>@elseif($mode==='preview')<p>DESIGN PREVIEW / پیش‌نمایش — fictional placeholders, not a patient record.</p>@else<p>Verified dispensing copy · {{ $templateLabel }}. Reprints use the saved design; this is not a new prescription.</p>@endif</div>
<noscript><p class="rx-noscript">Enable JavaScript to paginate and print this designed document. No clinical directions should be omitted.</p></noscript>
<div id="rx-pages" aria-label="Printable prescription pages"></div>
<template id="rx-page-template"><article class="rx-sheet rx-layout-{{ $d['layout'] }} rx-sidebar-{{ $d['sidebar'] }}">
<header class="rx-letterhead">
<div class="rx-identity rx-english"><h1 dir="auto">{{ $d['name_en'] ?: ($mode==='preview'?'Your clinic / practitioner':'') }}</h1><div class="rx-subtitle" dir="auto">{{ $d['subtitle_en'] }}</div></div>
<div class="rx-logo">@if($d['show_logo'] && !empty($d['logo_data']))<img src="{{ $d['logo_data'] }}" alt="Clinic logo">@else<span aria-hidden="true">℞</span>@endif</div>
<div class="rx-identity rx-dari" lang="fa" dir="rtl"><h1>{{ $d['name_fa'] ?: ($mode==='preview'?'نام کلینیک شما':'') }}</h1><div class="rx-subtitle">{{ $d['subtitle_fa'] }}</div></div>
@if($d['registration'])<div class="rx-registration" dir="auto">{{ $d['registration'] }}</div>@endif
</header>
<div class="rx-patient-strip"><div><span>Patient / مریض:</span><b dir="auto">{{ $clinical['patient_name'] ?? ($mode==='preview'?'Sample / نمونه':'') }}</b></div><div><span>ID / کود:</span><b dir="auto">{{ $rx?->patient_code ?? '' }}</b></div><div><span>Age / سن:</span><b dir="auto">{{ $clinical['age'] ?? '' }}</b></div><div><span>Date / تاریخ:</span><b dir="ltr">{{ $rx?->issued ?? '' }}</b></div></div>
<div class="rx-record-line"><span>Prescriber / داکتر: <b dir="auto">{{ $rx?->prescriber ?? '' }}</b></span><span>Sex / جنس: <b dir="auto">{{ $clinical['sex']??'' }}</b></span></div>
<div class="rx-body"><aside class="rx-clinical"><h2>Clinical<br>Record</h2><small lang="fa" dir="rtl">مشخصات بالینی</small>
@foreach($vitals as $key=>$label)<div class="rx-vital"><span>{{ $label }}</span><b dir="auto">{{ $clinical[$key]??'' }}</b></div>@endforeach
<div class="rx-side-note"><span>Original ref.</span><b dir="auto">{{ $rx?->reference??'' }}</b></div></aside>
<div class="rx-main"><div class="rx-watermark" aria-hidden="true">@if($d['watermark_logo'] && !empty($d['logo_data']))<img src="{{ $d['logo_data'] }}" alt="">@endif<span dir="auto">{{ $d['watermark_text'] }}</span></div><div class="rx-writing-head"><span class="rx-symbol">℞</span><small>{{ $mode==='preview'?'DESIGN PREVIEW':($mode==='blank'?'':'VERIFIED DISPENSING COPY') }}</small></div><div class="rx-items"></div></div></div>
<footer class="rx-footer"><div class="rx-signature"><span>@if($mode==='verified')Verified by / تأیید: {{ $rx->staff }}@else Authorized signature / امضای شخص مجاز@endif</span><span class="rx-signature-line">Signature / امضا</span></div>
@if($d['footer_note'])<div class="rx-footer-note" dir="auto">{{ $d['footer_note'] }}</div>@endif
<div class="rx-contact"><div dir="auto">{{ $d['address_en'] }}</div><div lang="fa" dir="rtl">{{ $d['address_fa'] }}</div><div class="rx-contact-details"><span dir="ltr">{{ $d['phone'] }}</span><span dir="ltr">{{ $d['email'] }}</span></div></div>
<div class="rx-document-line"><span>{{ $reference }}</span><span>Page <b data-page-number></b> / <b data-page-total></b></span></div>
<div class="rx-legal">@if($mode==='verified')Dispensing copy only — not a new prescription or refill authorization. / کاپی نسخه؛ نه نسخهٔ جدید.@elseif($mode==='blank')Blank stationery — valid only when completed and signed by an authorized practitioner. / بدون تکمیل و امضا معتبر نیست.@else DESIGN PREVIEW — NOT VALID FOR CLINICAL USE / پیش‌نمایش غیرقابل استفادهٔ بالینی@endif</div></footer></article></template>
<div id="rx-source">
@if($mode==='preview')<article data-rx-entry><h3>1. Medicine from the original / نام دوا</h3><p class="rx-text" dir="auto">Copy the original directions exactly. / طریقهٔ استعمال عیناً از نسخهٔ اصلی درج می‌شود.</p></article>
@elseif($mode==='verified')
@if(!empty($clinical['facility']))<article data-rx-entry><h3>Original clinic / hospital — not the dispensing issuer</h3><p class="rx-text" dir="auto">{{ $clinical['facility'] }}</p></article>@endif
@if($d['sidebar']==='none')@php($recordText=collect($vitals)->filter(fn($label,$key)=>filled($clinical[$key]??null))->map(fn($label,$key)=>$label.': '.$clinical[$key])->implode("\n"))
@if($recordText)<article data-rx-entry><h3>Clinical record / مشخصات بالینی</h3><p class="rx-text" dir="auto">{{ $recordText }}</p></article>@endif @endif
@if(!empty($clinical['diagnosis']))<article data-rx-entry><h3>Recorded diagnosis / تشخیص درج‌شده</h3><p class="rx-text" dir="auto">{{ $clinical['diagnosis'] }}</p></article>@endif
@foreach($items as $item)<article data-rx-entry><h3 dir="auto">{{ $loop->iteration }}. {{ $item->name }}</h3><small dir="auto">Dispensed / داده‌شده: {{ $item->qty }} × {{ $item->unit }}</small><p class="rx-text" dir="auto">{{ $item->directions }}</p></article>@endforeach
@if(!empty($clinical['notes']))<article data-rx-entry><h3>Recorded instructions / یادداشت نسخهٔ اصلی</h3><p class="rx-text" dir="auto">{{ $clinical['notes'] }}</p></article>@endif
@endif
</div></body></html>
