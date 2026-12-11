<x-app-layout title="Luồng duyệt">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        @include('core.partials.page-header', ['heading' => 'Workflow Builder', 'sub' => 'Cấu hình các bước phê duyệt cho từng loại yêu cầu.'])
        @php $W = \App\Http\Controllers\Core\WorkflowController::class; @endphp

        <div class="grid gap-4 lg:grid-cols-3">
            @foreach($workflows as $wf)
                <div class="flex flex-col rounded-lg border {{ $wf->is_active ? 'border-slate-200' : 'border-dashed border-slate-300 opacity-75' }} bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <div>
                            <h2 class="font-semibold text-slate-900">{{ $wf->name }}</h2>
                            <p class="text-xs text-slate-500">{{ $W::TYPE_LABELS[$wf->type] ?? $wf->type }} · {{ $pending[$wf->id] ?? 0 }} yêu cầu đang chờ</p>
                        </div>
                        <form method="POST" action="{{ route('core.workflows.toggle', $wf) }}">
                            @csrf
                            <button class="rounded-full px-2 py-0.5 text-xs font-medium {{ $wf->is_active ? 'border border-green-200 bg-green-50 text-green-700' : 'border border-slate-200 bg-slate-50 text-slate-500' }}">
                                {{ $wf->is_active ? 'Đang bật' : 'Đang tắt' }}
                            </button>
                        </form>
                    </div>
                    <ol class="flex-1 space-y-2 p-4 text-sm">
                        @forelse($wf->steps as $s)
                            <li class="flex gap-3">
                                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">{{ $s->step_order }}</span>
                                <div>
                                    <div class="font-medium">{{ $s->role?->name }}</div>
                                    @if($r = $W::describeRule($s->condition_rule))<div class="text-xs text-amber-700">{{ $r }}</div>@endif
                                </div>
                            </li>
                        @empty
                            <li class="text-slate-500">Không có bước duyệt – yêu cầu được duyệt tự động.</li>
                        @endforelse
                    </ol>
                    <div class="border-t border-slate-100 px-4 py-3 text-right">
                        <a href="{{ route('core.workflows.edit', $wf) }}" class="text-sm font-medium text-indigo-600 hover:underline">Chỉnh sửa →</a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
