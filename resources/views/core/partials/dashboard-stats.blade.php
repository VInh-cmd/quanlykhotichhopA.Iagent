{{-- Thống kê nhanh + biểu đồ trên Tổng quan --}}
@php
    $statsUser = auth()->user();
    $svc = app(\App\Services\Core\StatsService::class);
    $sum = $svc->summary($statsUser);
    $isWarehouse = $statsUser->hasRole('warehouse', 'procurement', 'approver', 'admin');
    $isManagerial = $statsUser->hasRole('admin', 'hr', 'manager', 'approver');
    $series = ($isWarehouse || $isManagerial) ? $svc->monthlySeries(6) : null;
    $cards = [
        ['Chờ tôi duyệt', $sum['pending_for_me'], 'heroicon-o-check-badge', route('hr.approvals.index'), $sum['pending_for_me'] ? 'text-rose-600' : 'text-slate-900'],
        ['Phép năm còn lại', $sum['leave_available'].' ngày', 'heroicon-o-calendar-days', route('hr.leaves.index'), 'text-slate-900'],
    ];
    if ($isManagerial) {
        $cards[] = ['Đang nghỉ hôm nay', $sum['on_leave_today'], 'heroicon-o-user-minus', route('hr.leaves.index', ['scope' => 'all']), 'text-slate-900'];
        $cards[] = ['Yêu cầu chờ duyệt (toàn hệ thống)', $sum['pending_total'], 'heroicon-o-clock', route('core.reports.history', ['status' => 'pending']), 'text-slate-900'];
    }
    if ($isWarehouse) {
        $cards[] = ['Vật tư tồn thấp', $sum['low_stock'].' / '.$sum['products_total'], 'heroicon-o-exclamation-triangle', route('warehouse.products.index', ['low_stock' => 1]), $sum['low_stock'] ? 'text-amber-600' : 'text-slate-900'];
        $cards[] = ['Đơn mua đang mở', $sum['purchases_open'], 'heroicon-o-shopping-cart', route('warehouse.purchases.index'), 'text-slate-900'];
        $cards[] = ['Chi mua hàng tháng này', number_format($sum['purchases_month_total']).' đ', 'heroicon-o-banknotes', route('warehouse.purchases.index'), 'text-slate-900'];
    }
@endphp

<section aria-labelledby="quick-stats">
    <h2 id="quick-stats" class="mb-4 text-lg font-semibold tracking-tight text-slate-900">Thống kê nhanh</h2>
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($cards as [$label, $value, $icon, $href, $color])
            <li>
                <a href="{{ $href }}" class="flex h-full items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-300">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-600">
                        <x-dynamic-component :component="$icon" class="h-5 w-5" aria-hidden="true" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs text-slate-500">{{ $label }}</span>
                        <span class="block truncate text-xl font-semibold {{ $color }}">{{ $value }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</section>

@if($series)
    <section class="grid gap-4 lg:grid-cols-2">
        @if($isWarehouse)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-semibold text-slate-900">Nhập / xuất kho 6 tháng (số lượng)</h3>
                @include('core.partials.bar-chart', ['labels' => $series['labels'], 'series' => [
                    ['name' => 'Nhập kho', 'color' => 'bg-indigo-500', 'data' => $series['stock_in']],
                    ['name' => 'Xuất kho', 'color' => 'bg-amber-400', 'data' => $series['stock_out']],
                ]])
            </div>
        @endif
        @if($isManagerial)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-semibold text-slate-900">Số yêu cầu phê duyệt 6 tháng</h3>
                @include('core.partials.bar-chart', ['labels' => $series['labels'], 'series' => [
                    ['name' => 'Yêu cầu', 'color' => 'bg-emerald-500', 'data' => $series['approvals']],
                ]])
            </div>
        @endif
        @if($isWarehouse)
            @php $low = $svc->lowStock(5); @endphp
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Vật tư cần nhập thêm</h3>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse($low as $p)
                        <li class="flex justify-between py-2">
                            <span>{{ $p->name }} <span class="text-xs text-slate-400">{{ $p->sku }}</span></span>
                            <span class="font-medium text-amber-700">{{ $p->quantity }} / tối thiểu {{ $p->min_stock }} {{ $p->unit?->symbol }}</span>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">Không có vật tư nào dưới mức tồn tối thiểu.</li>
                    @endforelse
                </ul>
            </div>
        @endif
        @if($isManagerial)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-semibold text-slate-900">Ngày nghỉ phép đã duyệt 6 tháng</h3>
                @include('core.partials.bar-chart', ['labels' => $series['labels'], 'series' => [
                    ['name' => 'Ngày nghỉ', 'color' => 'bg-sky-500', 'data' => $series['leave_days']],
                ]])
            </div>
        @endif
    </section>
@endif
