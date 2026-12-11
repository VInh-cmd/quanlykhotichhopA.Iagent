<x-app-layout title="Lịch sử duyệt">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @php
            $types = \App\Services\Core\StatsService::TYPE_LABELS;
            $statuses = \App\Services\Core\StatsService::STATUS_LABELS;
            $colors = ['pending' => 'text-amber-700 bg-amber-50 border-amber-200', 'approved' => 'text-green-700 bg-green-50 border-green-200', 'rejected' => 'text-red-700 bg-red-50 border-red-200', 'cancelled' => 'text-slate-600 bg-slate-50 border-slate-200'];
            $actionMap = ['submitted' => 'Gửi', 'approved' => 'Duyệt', 'rejected' => 'Từ chối', 'cancelled' => 'Huỷ'];
        @endphp
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Lịch sử phê duyệt</h1>
                <p class="text-sm text-slate-500">Mặc định 3 tháng gần nhất.</p>
            </div>
            <a href="{{ route('core.reports.export', request()->query()) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">⬇ Xuất CSV (Excel)</a>
        </div>

        <form class="mb-4 flex flex-wrap items-end gap-2 text-sm">
            <label><span class="block text-xs text-slate-500">Từ ngày</span><input type="date" name="from" value="{{ request('from') }}" class="rounded-md border-slate-300"></label>
            <label><span class="block text-xs text-slate-500">Đến ngày</span><input type="date" name="to" value="{{ request('to') }}" class="rounded-md border-slate-300"></label>
            <select name="type" class="rounded-md border-slate-300">
                <option value="">Mọi loại</option>
                @foreach($types as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach
            </select>
            <select name="status" class="rounded-md border-slate-300">
                <option value="">Mọi trạng thái</option>
                @foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            </select>
            <input name="q" value="{{ request('q') }}" placeholder="Tên người gửi" class="rounded-md border-slate-300">
            <button class="rounded-md bg-slate-800 px-4 py-2 text-white">Lọc</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Yêu cầu</th>
                        <th class="px-4 py-3 text-left font-semibold">Người gửi</th>
                        <th class="px-4 py-3 text-left font-semibold">Diễn biến</th>
                        <th class="px-4 py-3 text-center font-semibold">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 align-top">
                    @forelse($requests as $r)
                        @php $url = \App\Http\Controllers\Core\ReportController::referenceUrl($r); @endphp
                        <tr>
                            <td class="px-4 py-3">
                                @if($url)<a href="{{ $url }}" class="font-medium text-indigo-600 hover:underline">{{ $types[$r->reference_type] ?? $r->reference_type }} #{{ $r->reference_id }}</a>
                                @else<span class="font-medium">{{ $types[$r->reference_type] ?? $r->reference_type }} #{{ $r->reference_id }}</span>@endif
                                <div class="text-xs text-slate-500">{{ $r->created_at->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $r->requester?->name }}<div class="text-xs text-slate-500">{{ $r->requester?->department?->name }}</div></td>
                            <td class="px-4 py-3 text-xs">
                                @foreach($r->histories as $h)
                                    <div><span class="text-slate-400">{{ $h->acted_at?->format('d/m H:i') }}</span> <b>{{ $h->actor?->name }}</b> {{ $actionMap[$h->action] ?? $h->action }}@if($h->comment)<span class="text-slate-500">: {{ $h->comment }}</span>@endif</div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-center"><span class="rounded-full border px-2 py-0.5 text-xs font-medium {{ $colors[$r->status] ?? '' }}">{{ $statuses[$r->status] ?? $r->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Không có yêu cầu nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $requests->links() }}</div>
    </div>
</x-app-layout>
