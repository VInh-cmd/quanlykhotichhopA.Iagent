@php $coreUser = auth()->user(); @endphp
@if ($coreUser->hasRole('admin', 'hr', 'manager', 'approver'))
    <p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wide text-slate-400">Quản trị & báo cáo</p>
    @if ($coreUser->hasRole('admin', 'hr'))
        <x-sidebar-link :href="route('core.users.index')" :active="request()->routeIs('core.users.*')" icon="heroicon-o-users">
            Nhân viên
        </x-sidebar-link>
        <x-sidebar-link :href="route('core.departments.index')" :active="request()->routeIs('core.departments.*')" icon="heroicon-o-building-office">
            Phòng ban
        </x-sidebar-link>
        <x-sidebar-link :href="route('core.roles.index')" :active="request()->routeIs('core.roles.*')" icon="heroicon-o-shield-check">
            Vai trò
        </x-sidebar-link>
    @endif
    @if ($coreUser->hasRole('admin'))
        <x-sidebar-link :href="route('core.workflows.index')" :active="request()->routeIs('core.workflows.*')" icon="heroicon-o-adjustments-horizontal">
            Luồng duyệt
        </x-sidebar-link>
    @endif
    <x-sidebar-link :href="route('core.reports.index')" :active="request()->routeIs('core.reports.index')" icon="heroicon-o-chart-bar">
        Báo cáo
    </x-sidebar-link>
    <x-sidebar-link :href="route('core.reports.history')" :active="request()->routeIs('core.reports.history')" icon="heroicon-o-clock">
        Lịch sử duyệt
    </x-sidebar-link>
@endif
