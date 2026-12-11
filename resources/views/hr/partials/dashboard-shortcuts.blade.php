{{-- Khối lối tắt Nhân sự & phê duyệt trên Tổng quan (DEV 3) --}}
@php
    $hrUser = auth()->user();
    $hrPending = app(\App\Services\ApprovalService::class)->pendingFor($hrUser)->count();
    $hrAvailable = app(\App\Services\HR\LeaveService::class)->availableDays($hrUser, now()->year);
    $hrShortcuts = [
        [route('hr.leaves.index'), 'heroicon-o-calendar-days', 'Nghỉ phép', "Còn {$hrAvailable} ngày phép năm có thể xin."],
        [route('hr.approvals.index'), 'heroicon-o-check-badge', 'Chờ duyệt', $hrPending ? "{$hrPending} yêu cầu đang chờ bạn xử lý." : 'Không có yêu cầu nào chờ bạn.'],
    ];
    if ($hrUser->hasRole('hr', 'it', 'manager', 'admin')) {
        $hrShortcuts[] = [route('hr.onboarding.index'), 'heroicon-o-user-plus', 'Onboarding', 'Theo dõi checklist tiếp nhận nhân viên mới.'];
    }
    if ($hrUser->hasRole('hr', 'admin')) {
        $hrShortcuts[] = [route('hr.audit-logs.index'), 'heroicon-o-document-magnifying-glass', 'Nhật ký hệ thống', 'Audit Log và kết quả phân tích của AI Agent.'];
    }
@endphp

<section aria-labelledby="hr-shortcuts">
    <h2 id="hr-shortcuts" class="mb-4 text-lg font-semibold tracking-tight text-slate-900">Nhân sự & phê duyệt</h2>
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($hrShortcuts as [$href, $icon, $label, $description])
            <li>
                <a href="{{ $href }}" class="group flex h-full items-start gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-300 hover:bg-indigo-50/30 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 sm:p-5">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-700">
                        <x-dynamic-component :component="$icon" class="h-5 w-5" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-slate-900">{{ $label }}</span>
                        <span class="mt-1 block text-sm leading-5 text-slate-600">{{ $description }}</span>
                    </span>
                    <x-heroicon-o-arrow-up-right class="mt-1 h-4 w-4 shrink-0 text-slate-400 group-hover:text-indigo-700" aria-hidden="true" />
                </a>
            </li>
        @endforeach
    </ul>
</section>
