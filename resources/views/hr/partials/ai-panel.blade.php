{{-- Params: $aiLog (AiLog|null), $agent, $refType, $refId --}}
<div class="bg-white shadow-sm rounded-lg border border-violet-200">
    <div class="px-4 py-3 border-b border-violet-100 flex items-center justify-between">
        <h3 class="font-semibold text-violet-800">🤖 {{ $agent }}</h3>
        <form method="POST" action="{{ route('hr.ai.rerun') }}">
            @csrf
            <input type="hidden" name="agent" value="{{ $agent }}">
            <input type="hidden" name="reference_type" value="{{ $refType }}">
            <input type="hidden" name="reference_id" value="{{ $refId }}">
            <button class="text-xs text-violet-700 hover:underline">Phân tích lại</button>
        </form>
    </div>
    <div class="p-4 text-sm">
        @if($aiLog)
            <p class="text-slate-800">{{ $aiLog->summary }}</p>
            @if(!empty($aiLog->warning_json))
                <ul class="mt-3 space-y-1">
                    @foreach($aiLog->warning_json as $w)
                        <li class="p-2 rounded bg-amber-50 border border-amber-200 text-amber-800">⚠️ {{ $w }}</li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-green-700">✓ Không có cảnh báo.</p>
            @endif
            <p class="mt-3 text-xs text-slate-400">Cập nhật {{ $aiLog->created_at->diffForHumans() }}</p>
        @else
            <p class="text-slate-500">Đang phân tích nền... (cần chạy <code>php artisan queue:work</code>)</p>
        @endif
    </div>
</div>
