<x-app-layout title="Onboarding">
    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        @php $roles = \App\Services\HR\OnboardingService::ROLE_LABELS; @endphp

        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Onboarding nhân viên mới</h1>
                <p class="text-sm text-slate-500">Theo dõi checklist tiếp nhận: HR – IT – Quản lý trực tiếp.</p>
            </div>
            @if(auth()->user()->hasRole('hr', 'admin'))
                <a href="{{ route('hr.onboarding.create') }}" class="px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">+ Tiếp nhận nhân viên</a>
            @endif
        </div>

        @if($myTasks->isNotEmpty())
            <div class="bg-white shadow-sm rounded-lg border border-indigo-200 mb-6">
                <div class="px-4 py-3 border-b border-indigo-100 font-semibold text-indigo-800">Việc của bộ phận tôi</div>
                <div class="divide-y divide-slate-100 text-sm">
                    @foreach($myTasks as $t)
                        <div class="px-4 py-2 flex flex-wrap items-center gap-3">
                            <span class="flex-1">{{ $t->task_name }} – <a href="{{ route('hr.onboarding.show', $t->employee_id) }}" class="text-indigo-600 hover:underline">{{ $t->employee?->name }}</a></span>
                            <span class="text-xs text-slate-500">{{ $roles[$t->assigned_role_slug] ?? $t->assigned_role_slug }}</span>
                            <span class="text-xs {{ $t->due_date?->isPast() ? 'text-red-600 font-semibold' : 'text-slate-500' }}">Hạn {{ $t->due_date?->format('d/m/Y') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="bg-white shadow-sm rounded-lg border border-slate-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Nhân viên</th>
                        <th class="px-4 py-3 text-left font-semibold">Phòng ban</th>
                        <th class="px-4 py-3 text-left font-semibold w-1/3">Tiến độ</th>
                        <th class="px-4 py-3 text-center font-semibold">Trễ hạn</th>
                        <th class="px-4 py-3 text-right font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($employees as $e)
                        @php
                            $s = $stats[$e->id] ?? null;
                            $total = (int) ($s->total_tasks ?? 0); $done = (int) ($s->done_tasks ?? 0); $overdue = (int) ($s->overdue_tasks ?? 0);
                            $pct = $total ? round($done / $total * 100) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">{{ $e->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $e->department?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-2 bg-green-500" style="width: {{ $pct }}%"></div></div>
                                    <span class="text-xs text-slate-600">{{ $done }}/{{ $total }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center {{ $overdue ? 'text-red-600 font-semibold' : 'text-slate-400' }}">{{ $overdue }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('hr.onboarding.show', $e) }}" class="text-indigo-600 hover:underline font-medium">Xem</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Chưa có nhân viên nào đang onboarding.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $employees->links() }}</div>
    </div>
</x-app-layout>
