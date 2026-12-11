{{-- Biểu đồ cột thuần CSS. Params: $labels (array), $series ([['name'=>..,'color'=>'bg-..','data'=>[..]], ...]), $format (callable|null) --}}
@php
    $max = max(1, collect($series)->flatMap(fn ($s) => array_values($s['data']))->max());
    $fmt = $format ?? fn ($v) => number_format($v);
@endphp
<div>
    <div class="flex h-40 items-end gap-2" role="img" aria-label="Biểu đồ cột">
        @foreach(array_values($labels) as $i => $label)
            <div class="flex h-full flex-1 items-end justify-center gap-0.5">
                @foreach($series as $s)
                    @php $v = array_values($s['data'])[$i] ?? 0; @endphp
                    <div class="group relative w-full max-w-[18px] rounded-t {{ $s['color'] }}" style="height: {{ max(2, round($v / $max * 100)) }}%">
                        <span class="pointer-events-none absolute -top-6 left-1/2 hidden -translate-x-1/2 whitespace-nowrap rounded bg-slate-800 px-1.5 py-0.5 text-[10px] text-white group-hover:block">{{ $fmt($v) }}</span>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="mt-1 flex gap-2 border-t border-slate-200 pt-1">
        @foreach($labels as $label)<div class="flex-1 text-center text-[11px] text-slate-500">{{ $label }}</div>@endforeach
    </div>
    @if(count($series) > 1)
        <div class="mt-2 flex flex-wrap gap-3 text-xs text-slate-600">
            @foreach($series as $s)<span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm {{ $s['color'] }}"></span>{{ $s['name'] }}</span>@endforeach
        </div>
    @endif
</div>
