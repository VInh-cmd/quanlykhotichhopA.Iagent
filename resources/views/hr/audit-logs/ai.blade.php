<x-app-layout title="Nhật ký AI">
    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('hr.audit-logs.tabs')
        <form class="flex gap-2 mb-4 text-sm">
            <select name="agent" class="rounded-md border-slate-300" onchange="this.form.submit()">
                <option value="">Tất cả agent</option>
                @foreach($agents as $a)<option @selected(request('agent') === $a)>{{ $a }}</option>@endforeach
            </select>
        </form>
        <div class="bg-white shadow-sm rounded-lg border border-slate-200 divide-y divide-slate-100 text-sm">
            @forelse($logs as $log)
                <div class="px-4 py-3">
                    <div class="flex gap-3 text-xs text-slate-500 mb-1">
                        <span>{{ $log->created_at->format('d/m/Y H:i:s') }}</span>
                        <span class="font-semibold text-violet-700">{{ $log->agent_name }}</span>
                        <span class="font-mono">{{ $log->reference_type }} #{{ $log->reference_id }}</span>
                    </div>
                    <p>{{ $log->summary }}</p>
                    @foreach($log->warning_json ?? [] as $w)
                        <p class="text-amber-700 text-xs mt-1">⚠️ {{ $w }}</p>
                    @endforeach
                </div>
            @empty
                <p class="px-4 py-8 text-center text-slate-500">Chưa có.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</x-app-layout>
