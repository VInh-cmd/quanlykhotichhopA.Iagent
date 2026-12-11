<x-app-layout title="Nhật ký hệ thống">
    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('hr.audit-logs.tabs')

        <form class="flex flex-wrap gap-2 mb-4 text-sm">
            <select name="table" class="rounded-md border-slate-300">
                <option value="">Tất cả bảng</option>
                @foreach($tables as $t)<option @selected(request('table') === $t)>{{ $t }}</option>@endforeach
            </select>
            <select name="event" class="rounded-md border-slate-300">
                <option value="">Tất cả hành động</option>
                @foreach(['created' => 'Tạo', 'updated' => 'Sửa', 'deleted' => 'Xoá'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('event') === $k)>{{ $v }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="rounded-md border-slate-300">
            <input type="date" name="to" value="{{ request('to') }}" class="rounded-md border-slate-300">
            <button class="px-4 py-2 rounded-md bg-slate-800 text-white">Lọc</button>
        </form>

        <div class="bg-white shadow-sm rounded-lg border border-slate-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Thời gian</th>
                        <th class="px-4 py-3 text-left font-semibold">Người thực hiện</th>
                        <th class="px-4 py-3 text-left font-semibold">Hành động</th>
                        <th class="px-4 py-3 text-left font-semibold">Đối tượng</th>
                        <th class="px-4 py-3 text-left font-semibold">Thay đổi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 align-top">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3">{{ $log->user?->name ?? 'Hệ thống' }}</td>
                            <td class="px-4 py-3">{{ ['created' => 'Tạo', 'updated' => 'Sửa', 'deleted' => 'Xoá'][$log->event] ?? $log->event }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $log->target_table }} #{{ $log->target_id }}</td>
                            <td class="px-4 py-3 text-xs">
                                @foreach(($log->new_values ?? $log->old_values ?? []) as $k => $v)
                                    <div>
                                        <span class="text-slate-500">{{ $k }}:</span>
                                        @if($log->event === 'updated')<span class="line-through text-red-500">{{ is_scalar($log->old_values[$k] ?? null) ? $log->old_values[$k] : json_encode($log->old_values[$k] ?? null) }}</span> →@endif
                                        <span class="text-slate-800">{{ is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE) }}</span>
                                    </div>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Chưa có nhật ký.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</x-app-layout>
