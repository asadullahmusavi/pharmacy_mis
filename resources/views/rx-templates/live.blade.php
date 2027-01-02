<details class="studio-live-panel" id="studio-live-panel" open hidden data-font-families="{{ json_encode(collect(array_keys($fonts))->mapWithKeys(fn($key)=>[$key=>App\Services\RxTemplates::family($key)])->all()) }}" data-saved-logo="{{ $design['logo_data']??'' }}">
<summary>Live design <span class="tag">Not saved</span></summary>
<div class="studio-live-content">
<p class="helper" id="studio-live-status" role="status">Preparing live design…</p>
<div class="studio-live-viewport" id="studio-live-viewport" aria-label="Live stationery design, not a patient record">
<div class="studio-live-page" id="studio-live-page" data-layout="split" data-sidebar="left">
<div class="live-letterhead"><div class="live-identity"><h3 data-live-text="name_en" dir="auto"></h3><p data-live-text="subtitle_en" dir="auto"></p></div><div class="live-logo"><img data-live-logo alt="Logo" hidden><span data-live-logo-placeholder>℞</span></div><div class="live-identity" lang="fa" dir="rtl"><h3 data-live-text="name_fa"></h3><p data-live-text="subtitle_fa"></p></div></div>
<p class="live-registration" data-live-text="registration" dir="auto"></p>
<div class="live-patient">Patient / مریض: — &nbsp; ID: — &nbsp; Date / تاریخ: —</div>
<div class="live-writing"><div class="live-clinical"><b>Clinical<br>Record</b><p>BP / فشار خون</p><p>Pulse / نبض</p><p>Weight / وزن</p></div><div class="live-main"><div class="live-watermark" aria-hidden="true"><img data-live-watermark-logo alt="" hidden><span data-live-text="watermark_text" dir="auto"></span></div><strong>℞</strong><p>DESIGN SAMPLE ONLY</p><p lang="fa" dir="rtl">نمونهٔ طراحی — نه نسخهٔ مریض</p><div class="live-writing-line"></div><div class="live-writing-line"></div></div></div>
<div class="live-footer"><p data-live-text="footer_note" dir="auto"></p><div class="live-contact"><p data-live-text="address_en" dir="auto"></p><p data-live-text="address_fa" lang="fa" dir="rtl"></p><p><span data-live-text="phone"></span> <span data-live-text="email"></span></p></div><small>DESIGN PREVIEW · NOT A PRESCRIPTION</small></div>
</div></div>
<p class="live-font-sample" id="live-font-sample" lang="fa" dir="rtl">نام کلینیک شما</p>
<p class="helper">Text, fonts, colours and layout update as you edit. This is a scaled design sample; check full print preview for final page breaks.</p>
<button type="button" class="secondary" data-preview-open hidden>Full print preview</button>
</div></details>
