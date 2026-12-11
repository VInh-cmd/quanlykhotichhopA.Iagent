<x-app-layout title="Tổng quan">

    @php
        $user = auth()->user();
    @endphp

    <div class="mx-auto max-w-7xl space-y-8 px-4 py-6 sm:px-6 sm:py-9 lg:px-8">


        <section aria-labelledby="dashboard-title" class="grid gap-6 rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-indigo-800 p-5 text-white sm:p-8 xl:grid-cols-[minmax(0,1fr)_17rem] xl:items-center">
            <div class="min-w-0">
                <h1 id="dashboard-title" class="break-words text-2xl font-semibold tracking-tight sm:text-4xl">
                    Xin chào, {{ $user->name }}
                </h1>
                <p class="mt-3 text-sm text-indigo-200 sm:text-base">Dynamic Approval Platform</p>
            </div>

            <dl class="space-y-3 rounded-xl border border-white/20 bg-white/10 p-4 text-sm">
                <div>
                    <dt class="text-indigo-200">Vai trò</dt>
                    <dd class="mt-1 break-words font-semibold">{{ $user->role?->name ?? 'Chưa phân quyền' }}</dd>
                </div>
                <div class="border-t border-white/20 pt-3">
                    <dt class="text-indigo-200">Phòng ban</dt>
                    <dd class="mt-1 break-words font-semibold">{{ $user->department?->name ?? 'Chưa có phòng ban' }}</dd>
                </div>
            </dl>
        </section>

        @if ($user->hasRole('warehouse', 'procurement', 'approver', 'admin'))
            @php
                $shortcuts = [
                    [route('warehouse.products.index'), 'heroicon-o-cube', 'Kho vật tư', 'Tra cứu vật tư, mã SKU và số lượng tồn.'],
                    [route('warehouse.transactions.index'), 'heroicon-o-arrows-right-left', 'Nhập / xuất kho', 'Lập phiếu và xem lịch sử giao dịch kho.'],
                    [route('warehouse.checks.index'), 'heroicon-o-clipboard-document-check', 'Kiểm kê kho', 'Tạo phiếu và đối chiếu số lượng thực tế.'],
                    [route('warehouse.purchases.index'), 'heroicon-o-shopping-cart', 'Đề xuất mua hàng', 'Theo dõi đề xuất, báo giá và tình trạng nhận hàng.'],
                    [route('warehouse.master.index'), 'heroicon-o-building-office-2', 'Danh mục & nhà cung cấp', 'Quản lý danh mục, đơn vị tính và nhà cung cấp.'],
                    [route('warehouse.products.index', ['low_stock' => 1]), 'heroicon-o-exclamation-triangle', 'Vật tư tồn thấp', 'Xem vật tư có tồn kho bằng hoặc dưới ngưỡng.'],
                ];
            @endphp

            <section aria-labelledby="warehouse-shortcuts">
                <h2 id="warehouse-shortcuts" class="mb-4 text-lg font-semibold tracking-tight text-slate-900">Kho & mua hàng</h2>
                <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($shortcuts as [$href, $icon, $label, $description])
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
        @else
            <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
                Tài khoản này chưa có quyền truy cập Kho & mua hàng.
            </p>
        @endif
    </div>
</x-app-layout>
