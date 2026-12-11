@php
    $hrUser = auth()->user();
    $pendingCount = app(\App\Services\ApprovalService::class)->pendingFor($hrUser)->count();
@endphp
<p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wide text-slate-400">Nhân sự & phê duyệt</p>
<x-sidebar-link :href="route('hr.leaves.index')" :active="request()->routeIs('hr.leaves.*')" icon="heroicon-o-calendar-days">
    Nghỉ phép
</x-sidebar-link>
<x-sidebar-link :href="route('hr.approvals.index')" :active="request()->routeIs('hr.approvals.*')" icon="heroicon-o-check-badge">
    Chờ duyệt
    @if ($pendingCount > 0)
        <span class="ml-1 rounded-full bg-rose-500 px-1.5 py-0.5 text-xs font-semibold text-white">{{ $pendingCount }}</span>
    @endif
</x-sidebar-link>
@if ($hrUser->hasRole('hr', 'it', 'manager', 'admin'))
    <x-sidebar-link :href="route('hr.onboarding.index')" :active="request()->routeIs('hr.onboarding.*')" icon="heroicon-o-user-plus">
        Onboarding
    </x-sidebar-link>
@endif
@if ($hrUser->hasRole('hr', 'admin'))
    <x-sidebar-link :href="route('hr.audit-logs.index')" :active="request()->routeIs('hr.audit-logs.*')" icon="heroicon-o-document-magnifying-glass">
        Audit Log
    </x-sidebar-link>
    <x-sidebar-link :href="route('hr.ai-logs.index')" :active="request()->routeIs('hr.ai-logs.*')" icon="heroicon-o-sparkles">
        Nhật ký AI
    </x-sidebar-link>
@endif
