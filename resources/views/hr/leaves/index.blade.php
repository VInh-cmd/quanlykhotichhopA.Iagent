<x-app-layout title="Nghỉ phép">
    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')

        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Xin nghỉ phép</h1>
                <p class="text-sm text-slate-500">
                    Phép năm {{ $balance->year }}: đã dùng <b>{{ (float) $balance->used_days }}</b>/{{ (float) $balance->total_days }} ngày,
                    còn có thể xin <b class="text-indigo-700">{{ $available }}</b> ngày.
                </p>
            </div>
            <a href="{{ route('hr.leaves.create') }}" class="px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">+ Tạo đơn nghỉ</a>
        </div>

        <div class="flex flex-wrap gap-2 mb-4 text-sm">
            @if($canSeeAll)
                <a href="{{ route('hr.leaves.index') }}" class="px-3 py-1.5 rounded-md border {{ $scope === 'mine' ? 'bg-indigo-50 border-indigo-300 text-indigo-700' : 'border-slate-200' }}">Đơn của tôi</a>
                <a href="{{ route('hr.leaves.index', ['scope' => 'all']) }}" class="px-3 py-1.5 rounded-md border {{ $scope === 'all' ? 'bg-indigo-50 border-indigo-300 text-indigo-700' : 'border-slate-200' }}">Tất cả nhân viên</a>
            @endif
        </div>

        <div class="bg-white shadow-sm rounded-lg border border-slate-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        @if($scope === 'all')<th class="px-4 py-3 text-left font-semibold">Nhân viên</th>@endif
                        <th class="px-4 py-3 text-left font-semibold">Loại</th>
                        <th class="px-4 py-3 text-left font-semibold">Thời gian</th>
                        <th class="px-4 py-3 text-center font-semibold">Số ngày</th>
                        <th class="px-4 py-3 text-left font-semibold">Lý do</th>
                        <th class="px-4 py-3 text-center font-semibold">Trạng thái</th>
                        <th class="px-4 py-3 text-right font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($leaves as $l)
                        @php [$label, $color] = \App\Services\HR\LeaveService::STATUSES[$l->status] ?? [$l->status, '']; @endphp
                        <tr class="hover:bg-slate-50">
                            @if($scope === 'all')
                                <td class="px-4 py-3">{{ $l->user->name }}<div class="text-xs text-slate-500">{{ $l->user->department?->name }}</div></td>
                            @endif
                            <td class="px-4 py-3">{{ \App\Services\HR\LeaveService::TYPES[$l->leave_type] ?? $l->leave_type }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $l->start_date->format('d/m/Y') }} → {{ $l->end_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-center">{{ (float) $l->days }}</td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs truncate">{{ $l->reason }}</td>
                            <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 text-xs font-medium rounded-full border {{ $color }}">{{ $label }}</span></td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('hr.leaves.show', $l) }}" class="text-indigo-600 hover:underline font-medium">Xem</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Chưa có đơn nghỉ phép nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $leaves->links() }}</div>
    </div>
</x-app-layout>
