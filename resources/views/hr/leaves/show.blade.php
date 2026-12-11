<x-app-layout title="Đơn nghỉ phép #{{ $leave->id }}">
    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        @php [$label, $color] = \App\Services\HR\LeaveService::STATUSES[$leave->status] ?? [$leave->status, '']; @endphp

        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="{{ route('hr.leaves.index') }}" class="text-sm text-indigo-600 hover:underline">← Danh sách</a>
                <h1 class="text-2xl font-bold text-slate-900">Đơn nghỉ phép #{{ $leave->id }}</h1>
            </div>
            <span class="px-3 py-1 text-sm font-medium rounded-full border {{ $color }}">{{ $label }}</span>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white shadow-sm rounded-lg border border-slate-200 p-4">
                    <dl class="grid sm:grid-cols-2 gap-4 text-sm">
                        <div><dt class="text-slate-500">Nhân viên</dt><dd class="font-medium">{{ $leave->user->name }} – {{ $leave->user->department?->name }}</dd></div>
                        <div><dt class="text-slate-500">Loại nghỉ</dt><dd class="font-medium">{{ $types[$leave->leave_type] ?? $leave->leave_type }}</dd></div>
                        <div><dt class="text-slate-500">Thời gian</dt><dd class="font-medium">{{ $leave->start_date->format('d/m/Y') }} → {{ $leave->end_date->format('d/m/Y') }}</dd></div>
                        <div><dt class="text-slate-500">Số ngày</dt><dd class="font-medium">{{ (float) $leave->days }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-slate-500">Lý do</dt><dd>{{ $leave->reason }}</dd></div>
                        @if($leave->attachment_path)
                            <div class="sm:col-span-2"><dt class="text-slate-500">Đính kèm</dt>
                                <dd><a href="{{ asset('storage/'.$leave->attachment_path) }}" target="_blank" class="text-indigo-600 hover:underline">Xem tệp</a></dd></div>
                        @endif
                    </dl>
                    @if($leave->status === 'pending' && $leave->user_id === auth()->id())
                        <form method="POST" action="{{ route('hr.leaves.cancel', $leave) }}" class="mt-4" onsubmit="return confirm('Huỷ đơn này?')">
                            @csrf
                            <button class="px-3 py-1.5 rounded-md border border-red-300 text-red-600 text-sm hover:bg-red-50">Huỷ đơn</button>
                        </form>
                    @endif
                </div>
                @include('hr.partials.approval-timeline')
            </div>
            <div>
                @include('hr.partials.ai-panel', ['agent' => 'LeaveAgent', 'refType' => 'leave', 'refId' => $leave->id])
            </div>
        </div>
    </div>
</x-app-layout>
