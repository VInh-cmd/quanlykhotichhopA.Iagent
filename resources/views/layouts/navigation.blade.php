<div class="flex min-h-full flex-col bg-slate-900 text-white">
    <div class="flex min-h-20 items-center justify-between gap-2 border-b border-white/10 px-4">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-300">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-indigo-500">
                <x-application-logo class="h-7 w-7" aria-hidden="true" />
            </span>
            <span class="text-sm font-semibold">Dynamic Approval</span>
        </a>
        @if ($mobile ?? false)
            <form method="dialog">
                <button type="submit" autofocus aria-label="Đóng menu" class="grid h-11 w-11 place-items-center rounded-lg text-slate-300 hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-indigo-300">
                    <x-heroicon-o-x-mark class="h-5 w-5" aria-hidden="true" />
                </button>
            </form>
        @endif
    </div>

    <nav aria-label="Điều hướng chính" class="space-y-1 px-3 py-5">
        <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="heroicon-o-squares-2x2">
            Tổng quan
        </x-sidebar-link>

        @includeIf('warehouse.partials.menu')
        @includeIf('core.partials.menu')
        @includeIf('hr.partials.menu')
    </nav>
</div>
