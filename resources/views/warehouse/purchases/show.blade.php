<x-app-layout title="Chi tiết đề xuất {{ $purchase->invoice_number }}">
    <div class="py-6 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @include('warehouse.partials.alerts')

        <div class="bg-white p-6 rounded-lg border border-gray-200 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-gray-900">{{ $purchase->invoice_number }}</h1>
                <p class="text-sm text-gray-500">
                    Nhà cung cấp: <span class="font-medium text-gray-800">{{ $purchase->supplier?->name }}</span>
                    • Tổng tiền: <span class="font-semibold text-gray-900">{{ number_format($purchase->total) }} đ</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 text-xs font-medium rounded-full border {{ $purchase->status->color() }}">
                    {{ $purchase->status->label() }}
                </span>

                @if($purchase->status === \App\Enums\PurchaseStatus::DRAFT)
                    <form method="POST" action="{{ route('warehouse.purchases.submit', $purchase) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                            Gửi phê duyệt
                        </button>
                    </form>
                @endif

                @if($purchase->status === \App\Enums\PurchaseStatus::ORDERED)
                    <form method="POST" action="{{ route('warehouse.purchases.receive', $purchase) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-md bg-green-600 text-white text-sm font-medium hover:bg-green-700">
                            Xác nhận nhập kho
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Danh sách vật tư --}}
        <div class="bg-white p-6 rounded-lg border border-gray-200 shadow-sm">
            <h2 id="purchase-items-heading" class="font-semibold text-gray-900 mb-3">Danh sách vật tư đề xuất</h2>
            <div role="region" aria-labelledby="purchase-items-heading" tabindex="0" class="overflow-x-auto rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left">Vật tư</th>
                            <th class="px-4 py-2 text-right">Số lượng</th>
                            <th class="px-4 py-2 text-right">Đơn giá</th>
                            <th class="px-4 py-2 text-right">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($purchase->items as $item)
                            <tr>
                                <td class="px-4 py-2">{{ $item->product?->name }}</td>
                                <td class="px-4 py-2 text-right">{{ $item->quantity }} {{ $item->product?->unit?->symbol }}</td>
                                <td class="px-4 py-2 text-right">{{ number_format($item->unit_price) }} đ</td>
                                <td class="px-4 py-2 text-right font-medium">{{ number_format($item->subtotal) }} đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Báo giá & AI Agent --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-lg border border-gray-200 shadow-sm">
                <h2 class="font-semibold text-gray-900 mb-3">Báo giá nhà cung cấp</h2>
                @forelse($purchase->quotations as $q)
                    <div class="py-2 border-b last:border-0 flex justify-between text-sm">
                        <span>{{ $q->vendor_name }}</span>
                        <span class="font-semibold">{{ number_format($q->total_price) }} đ</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Chưa có báo giá đính kèm.</p>
                @endforelse
            </div>

            <div class="bg-white p-6 rounded-lg border border-gray-200 shadow-sm">
                <h2 class="font-semibold text-gray-900 mb-3">Phân tích từ AI Agent</h2>
                @forelse($aiLogs as $log)
                    <div class="p-3 rounded bg-indigo-50 text-sm text-indigo-900 mb-2">
                        <div class="font-semibold text-xs uppercase">{{ $log->agent_name }}</div>
                        <p class="mt-1">{{ $log->summary }}</p>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Chưa có dữ liệu phân tích AI.</p>
                @endforelse
            </div>
        </div>

        {{-- Lịch sử phê duyệt --}}
        @if($approval)
            <div class="bg-white p-6 rounded-lg border border-gray-200 shadow-sm">
                <h2 class="font-semibold text-gray-900 mb-3">Lịch sử phê duyệt (Trạng thái: {{ $approval->status }})</h2>
                <ul class="space-y-2 text-sm">
                    @foreach($approval->histories as $h)
                        <li class="text-gray-700">
                            <span class="font-medium">{{ $h->actor?->name }}</span>
                            — <span class="uppercase text-xs font-semibold">{{ $h->action }}</span>
                            ({{ $h->acted_at?->format('d/m/Y H:i') }}): {{ $h->comment }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-app-layout>
