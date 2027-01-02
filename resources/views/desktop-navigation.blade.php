@foreach($groups as $group=>$links)
    @php
        $visible=array_filter($links,fn($v)=>$v[2]===null || auth()->user()->allows($v[2]));
        $containsCurrent=array_key_exists('/'.request()->segment(1),$visible);
    @endphp
    @if($visible)
    <details class="nav-group" @if($group==='Daily workspace' || $containsCurrent) open @endif>
        <summary>{{ $group }}</summary>
        <div class="nav-group-links">
            @foreach($visible as $url=>[$label,$icon,$permission])
            <a href="{{ $url }}" @if(('/'.request()->segment(1))===$url) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}</a>
            @endforeach
        </div>
    </details>
    @endif
@endforeach
