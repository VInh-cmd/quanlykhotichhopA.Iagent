<x-app-layout title="Chờ duyệt">
    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        @php
            $typeLabels = ['leave' => 'Nghỉ phép', 'purchase' => 'Mua hàng', 'onboarding' => 'Onboarding'];
            $actionMap = ['approved' => ['Duyệt', 'text-green-700'], 'rejected' => ['Từ chối', 'text-red-700']];
            $svc = app(\App\Services\ApprovalService::class);
        @endphp

        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Danh sách chờ duyệt</h1>
                <p class="text-sm text-slate-500">Các yêu cầu đang ở bước duyệt thuộc vai trò của bạn.</p>
            </div>
            <div class="flex gap-2 text-sm">
                <a href="{{ route('hr.approvals.index') }}" class="px-3 py-1.5 rounded-md border {{ !request('type') ? 'bg-indigo-50 border-indigo-300 text-indigo-700' : 'border-slate-200' }}">Tất cả</a>
                @foreach($typeLabels as $k => $v)
                    <a href="{{ route('hr.approvals.index', ['type' => $k]) }}" class="px-3 py-1.5 rounded-md border {{ request('type') === $k ? 'bg-indigo-50 border-indigo-300 text-indigo-700' : 'border-slate-200' }}">{{ $v }}</a>
                @endforeach
            </div>
        </div>

        <div class="bg-white shadow-sm rounded-lg border border-slate-200 overflow-x-auto mb-8">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Loại</th>
                        <th class="px-4 py-3 text-left font-semibold">Người gửi</th>
                        <th class="px-4 py-3 text-left font-semibold">Bước hiện tại</th>
                        <th class="px-4 py-3 text-left font-semibold">AI cảnh báo</th>
                        <th class="px-4 py-3 text-left font-semibold">Gửi lúc</th>
                        <th class="px-4 py-3 text-right font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($pending as $a)
                        @php
                            $step = $svc->currentStep($a);
                            $ai = \App\Models\AiLog::where('reference_type', $a->reference_type)->where('reference_id', $a->reference_id)->latest('id')->first();
                            $url = \App\Http\Controllers\HR\ApprovalController::referenceUrl($a);
                        @endphp
                        <tr class="hover:bg-slate-50 align-top">
                            <td class="px-4 py-3 font-medium">{{ $typeLabels[$a->reference_type] ?? $a->reference_type }} #{{ $a->reference_id }}</td>
                            <td class="px-4 py-3">{{ $a->requester?->name }}<div class="text-xs text-slate-500">{{ $a->requester?->department?->name }}</div></td>
                            <td class="px-4 py-3">
                                {{ $step?->step_order }}. {{ $step?->role?->name }}
                                @if($step?->role?->slug === 'manager')
                                    <div class="text-xs {{ $a->currentApprover ? 'text-slate-500' : 'text-red-600' }}">
                                        {{ $a->currentApprover ? 'Người duyệt: '.$a->currentApprover->name : 'Chưa có quản lý khả dụng – chờ quản trị viên' }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($ai && count($ai->warning_json ?? []))
                                    <span class="px-2 py-0.5 rounded-full text-xs bg-amber-50 border border-amber-200 text-amber-800" title="{{ implode("\n", $ai->warning_json) }}">⚠️ {{ count($ai->warning_json) }} cảnh báo</span>
                                @elseif($ai)
                                    <span class="text-xs text-green-700">✓ Ổn</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $a->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($url)<a href="{{ $url }}" class="text-indigo-600 hover:underline font-medium mr-3">Chi tiết</a>@endif
                                <form method="POST" action="{{ route('hr.approvals.approve', $a) }}" class="inline">
                                    @csrf
                                    <button class="px-3 py-1 rounded-md bg-green-600 text-white text-xs font-medium hover:bg-green-700">Duyệt</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Không có yêu cầu nào chờ bạn duyệt.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mb-8">{{ $pending->links() }}</div>

        <h2 class="text-lg font-semibold text-slate-900 mb-3">Lịch sử tôi đã xử lý</h2>
        <div class="bg-white shadow-sm rounded-lg border border-slate-200 divide-y divide-slate-100 text-sm">
            @forelse($history as $h)
                @php [$al, $ac] = $actionMap[$h->action] ?? [$h->action, '']; @endphp
                <div class="px-4 py-2 flex gap-4">
                    <span class="text-slate-400 w-32 shrink-0">{{ $h->acted_at?->format('d/m/Y H:i') }}</span>
                    <span class="{{ $ac }} font-medium w-16">{{ $al }}</span>
                    <span>{{ $typeLabels[$h->request?->reference_type] ?? '' }} #{{ $h->request?->reference_id }} của {{ $h->request?->requester?->name }}</span>
                    @if($h->comment)<span class="text-slate-500">– {{ $h->comment }}</span>@endif
                </div>
            @empty
                <p class="px-4 py-6 text-center text-slate-500">Chưa có.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
