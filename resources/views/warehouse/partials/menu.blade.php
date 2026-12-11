@if (auth()->user()->hasRole('warehouse', 'procurement', 'approver', 'admin'))
    <p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wide text-slate-400">Kho & mua hàng</p>
    <x-sidebar-link :href="route('warehouse.products.index')" :active="request()->routeIs('warehouse.products.*')" icon="heroicon-o-cube">
        Kho vật tư
    </x-sidebar-link>
    <x-sidebar-link :href="route('warehouse.transactions.index')" :active="request()->routeIs('warehouse.transactions.*')" icon="heroicon-o-arrows-right-left">
        Nhập / xuất kho
    </x-sidebar-link>
    <x-sidebar-link :href="route('warehouse.checks.index')" :active="request()->routeIs('warehouse.checks.*')" icon="heroicon-o-clipboard-document-check">
        Kiểm kê kho
    </x-sidebar-link>
    <x-sidebar-link :href="route('warehouse.purchases.index')" :active="request()->routeIs('warehouse.purchases.*')" icon="heroicon-o-shopping-cart">
        Đề xuất mua hàng
    </x-sidebar-link>
    <x-sidebar-link :href="route('warehouse.master.index')" :active="request()->routeIs('warehouse.master.*')" icon="heroicon-o-building-office-2">
        Danh mục & nhà cung cấp
    </x-sidebar-link>
@endif
