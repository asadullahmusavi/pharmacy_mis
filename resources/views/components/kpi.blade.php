@props(['label', 'value', 'hint' => '', 'icon' => 'boxes', 'tone' => '', 'currency' => false])
<div class="kpi {{ $tone }}">
<div class="kpi-top"><span>{{ $label }}</span><i><x-icon :name="$icon"/></i></div>
<div class="kpi-value">{{ $value }} @if($currency)<em>AFN</em>@endif</div>
<small>{{ $hint }}</small>
</div>
