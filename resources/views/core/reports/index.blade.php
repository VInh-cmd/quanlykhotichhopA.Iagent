<x-app-layout title="Báo cáo">
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @php
            $types = \App\Services\Core\StatsService::TYPE_LABELS;
            $statuses = \App\Services\Core\StatsService::STATUS_LABELS;
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Báo cáo</h1>
                <p class="text-sm text-slate-500">Từ {{ $from->format('d/m/Y') }} đến {{ $to->format('d/m/Y') }}</p>
            </div>
            <a href="{{ route('core.reports.history', request()->only('from', 'to')) }}" class="text-sm font-medium text-indigo-600 hover:underline">Xem lịch sử chi tiết →</a>
        </div>
        @include('core.reports.filter')

        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-3 font-semibold">Yêu cầu phê duyệt theo loại</div>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-2 text-left">Loại</th>
                        @foreach($statuses as $s)<th class="px-4 py-2 text-center">{{ $s }}</th>@endforeach
                        <th class="px-4 py-2 text-center">Tổng</th>
                        <th class="px-4 py-2 text-center">Tỷ lệ duyệt</th>
                        <th class="px-4 py-2 text-center">TG xử lý TB</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($types as $k => $label)
                        @php
                            $row = $matrix[$k]; $total = array_sum($row);
                            $done = $row['approved'] + $row['rejected'];
                        @endphp
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $label }}</td>
                            @foreach(array_keys($statuses) as $s)
                                <td class="px-4 py-2 text-center">
                                    <a href="{{ route('core.reports.history', ['type' => $k, 'status' => $s, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="hover:underline">{{ $row[$s] }}</a>
                                </td>
                            @endforeach
                            <td class="px-4 py-2 text-center font-semibold">{{ $total }}</td>
                            <td class="px-4 py-2 text-center">{{ $done ? round($row['approved'] / $done * 100).'%' : '—' }}</td>
                            <td class="px-4 py-2 text-center">{{ isset($avgHours[$k]) ? $avgHours[$k].' giờ' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-semibold">Số yêu cầu theo tháng</h3>
                @include('core.partials.bar-chart', ['labels' => $series['labels'], 'series' => [['name' => 'Yêu cầu', 'color' => 'bg-emerald-500', 'data' => $series['approvals']]]])
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-4 text-sm font-semibold">Chi mua hàng theo tháng (đ)</h3>
                @include('core.partials.bar-chart', ['labels' => $series['labels'], 'series' => [['name' => 'Chi mua', 'color' => 'bg-indigo-500', 'data' => $series['purchase_total']]]])
            </div>

            <div class="rounded-lg border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold">Nghỉ phép đã duyệt theo phòng ban</div>
                <table class="min-w-full text-sm">
                    <tbody class="divide-y divide-slate-100">
                        @forelse($leavesByDept as $dept => $r)
                            <tr><td class="px-4 py-2">{{ $dept }}</td><td class="px-4 py-2 text-right">{{ $r['requests'] }} đơn</td><td class="px-4 py-2 text-right font-medium">{{ $r['days'] }} ngày</td></tr>
                        @empty
                            <tr><td class="px-4 py-4 text-center text-slate-500">Chưa có dữ liệu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold">Người xử lý nhiều nhất</div>
                <table class="min-w-full text-sm">
                    <tbody class="divide-y divide-slate-100">
                        @forelse($topApprovers as $a)
                            <tr>
                                <td class="px-4 py-2">{{ $a['name'] }} <span class="text-xs text-slate-400">{{ $a['role'] }}</span></td>
                                <td class="px-4 py-2 text-right text-green-700">{{ $a['approved'] }} duyệt</td>
                                <td class="px-4 py-2 text-right text-red-600">{{ $a['rejected'] }} từ chối</td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-4 text-center text-slate-500">Chưa có dữ liệu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white shadow-sm lg:col-span-2">
                <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold">Đơn mua hàng theo trạng thái</div>
                <div class="grid gap-px bg-slate-100 sm:grid-cols-5">
                    @foreach(\App\Enums\PurchaseStatus::cases() as $st)
                        @php $p = $purchases[$st->value] ?? ['count' => 0, 'total' => 0]; @endphp
                        <div class="bg-white p-4 text-sm">
                            <div class="text-xs text-slate-500">{{ $st->label() }}</div>
                            <div class="text-lg font-semibold">{{ $p['count'] }}</div>
                            <div class="text-xs text-slate-500">{{ number_format($p['total']) }} đ</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
