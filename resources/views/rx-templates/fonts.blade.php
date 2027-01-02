{{-- Shared by the compact live design and real print renderer. No third-party requests. --}}
<style>
@font-face{font-family:RxVazirmatn;src:@if($fontStatus['vazirmatn']??false)url('/fonts/rx/Vazirmatn.woff2') format('woff2'),@endif local('Vazirmatn');font-weight:100 900;font-display:swap}
@font-face{font-family:RxLalezar;src:@if($fontStatus['lalezar']??false)url('/fonts/rx/Lalezar.woff2') format('woff2'),@endif local('Lalezar');font-weight:400;font-display:swap}
@font-face{font-family:RxTitrWeb;src:@if($fontStatus['titr_web']??false)url('/fonts/rx/Titr.ttf') format('truetype')@else local('Pharmacy-FarsiWeb-Titr-not-installed')@endif;font-weight:400;font-display:swap}
{{-- Preserve existing B Titr snapshot semantics; do not quietly replace it with FarsiWeb Titr. --}}
@font-face{font-family:RxTitr;src:local('B Titr'),local('Titr'),local('Bahij Titr Bold');font-weight:100 900;font-display:swap}
</style>
