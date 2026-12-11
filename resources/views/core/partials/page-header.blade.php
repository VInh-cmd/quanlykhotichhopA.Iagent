{{-- Params: $heading, $sub (optional), slot qua $actions (optional html) --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">{{ $heading }}</h1>
        @isset($sub)<p class="text-sm text-slate-500">{{ $sub }}</p>@endisset
    </div>
    @isset($actions){!! $actions !!}@endisset
</div>
