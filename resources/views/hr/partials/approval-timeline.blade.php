{{-- Params: $approval (ApprovalRequest|null), $currentStep, $canAct --}}
@php
    $statusMap = [
        'pending' => ['Chờ duyệt', 'text-amber-700 bg-amber-50 border-amber-200'],
        'approved' => ['Đã duyệt', 'text-green-700 bg-green-50 border-green-200'],
        'rejected' => ['Từ chối', 'text-red-700 bg-red-50 border-red-200'],
        'cancelled' => ['Đã huỷ', 'text-slate-600 bg-slate-50 border-slate-200'],
    ];
    $actionMap = ['submitted' => 'Gửi duyệt', 'approved' => 'Duyệt', 'rejected' => 'Từ chối', 'cancelled' => 'Huỷ', 'returned' => 'Trả lại', 'reassigned' => 'Chuyển người duyệt'];
@endphp
<div class="bg-white shadow-sm rounded-lg border border-slate-200">
    <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-semibold text-slate-900">Luồng phê duyệt</h3>
        @if($approval)
            @php [$label, $color] = $statusMap[$approval->status] ?? [$approval->status, '']; @endphp
            <span class="px-2 py-0.5 text-xs font-medium rounded-full border {{ $color }}">{{ $label }}</span>
        @endif
    </div>
    <div class="p-4 text-sm">
        @if(!$approval)
            <p class="text-slate-500">Chưa gửi duyệt.</p>
        @else
            <ol class="flex flex-wrap gap-2 mb-4">
                @foreach($approval->workflow->steps as $step)
                    @php
                        $done = $approval->status === 'approved' || $step->step_order < $approval->current_step;
                        $now = $approval->status === 'pending' && $step->step_order === $approval->current_step;
                    @endphp
                    <li class="px-3 py-1 rounded-full border text-xs
                        {{ $done ? 'bg-green-50 border-green-200 text-green-700' : ($now ? 'bg-indigo-50 border-indigo-300 text-indigo-700 font-semibold' : 'bg-slate-50 border-slate-200 text-slate-500') }}">
                        {{ $step->step_order }}. {{ $step->role?->name }}
                    </li>
                @endforeach
            </ol>
            @if($approval->status === 'pending' && $approval->currentApprover)
                <p class="mb-4 text-xs text-slate-600">Đang chờ: <b>{{ $approval->currentApprover->name }}</b></p>
            @endif

            <ul class="space-y-2">
                @foreach($approval->histories as $h)
                    <li class="flex gap-3">
                        <span class="text-xs text-slate-400 w-28 shrink-0">{{ $h->acted_at?->format('d/m/Y H:i') }}</span>
                        <span><b>{{ $h->actor?->name ?? 'Hệ thống' }}</b> – {{ $actionMap[$h->action] ?? $h->action }}
                            @if($h->comment)<span class="text-slate-500">: {{ $h->comment }}</span>@endif
                        </span>
                    </li>
                @endforeach
            </ul>

            @if($canAct)
                <div class="mt-4 pt-4 border-t border-slate-100 grid sm:grid-cols-2 gap-3">
                    <form method="POST" action="{{ route('hr.approvals.approve', $approval) }}" class="space-y-2">
                        @csrf
                        <input name="comment" placeholder="Ghi chú (tuỳ chọn)" class="w-full rounded-md border-slate-300 text-sm">
                        <button class="w-full px-4 py-2 rounded-md bg-green-600 text-white text-sm font-medium hover:bg-green-700">
                            Duyệt bước {{ $currentStep?->step_order }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('hr.approvals.reject', $approval) }}" class="space-y-2">
                        @csrf
                        <input name="comment" required placeholder="Lý do từ chối" class="w-full rounded-md border-slate-300 text-sm">
                        <button class="w-full px-4 py-2 rounded-md bg-red-600 text-white text-sm font-medium hover:bg-red-700">Từ chối</button>
                    </form>
                </div>
            @endif
        @endif
    </div>
</div>
