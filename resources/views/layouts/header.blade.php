@php($user = auth()->user())

<header class="sticky top-0 z-20 border-b border-slate-200 bg-white">
    <div class="mx-auto flex min-h-20 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-2 sm:gap-3">
            <button type="button" id="open-navigation" aria-label="Mở menu" aria-controls="mobile-navigation" aria-expanded="false" aria-haspopup="dialog" class="grid h-11 w-11 shrink-0 place-items-center rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-500 lg:hidden">
                <x-heroicon-o-bars-3 class="h-5 w-5" aria-hidden="true" />
            </button>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-900 sm:text-base">{{ $title ?: 'Tổng quan' }}</p>
                <p class="truncate text-xs text-slate-500 sm:hidden">{{ $user->name }}</p>
            </div>
        </div>

        <div class="flex min-w-0 shrink-0 items-center gap-3">
            <div class="hidden min-w-0 items-center gap-3 sm:flex">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-indigo-50 text-indigo-700">
                    <x-heroicon-o-user class="h-5 w-5" aria-hidden="true" />
                </span>
                <div class="max-w-[10rem]">
                    <p class="truncate text-sm font-semibold" title="{{ $user->name }}">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-500" title="{{ $user->role?->name }}">{{ $user->role?->name ?? 'Chưa phân quyền' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="Đăng xuất" class="inline-flex h-11 min-w-11 items-center justify-center gap-2 rounded-lg border border-slate-200 px-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <x-heroicon-o-arrow-right-on-rectangle class="h-5 w-5" aria-hidden="true" />
                    <span class="hidden md:inline">Đăng xuất</span>
                </button>
            </form>
        </div>
    </div>
</header>
