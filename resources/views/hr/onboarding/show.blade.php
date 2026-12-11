<x-app-layout title="Onboarding {{ $employee->name }}">
    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        @php
            $roles = \App\Services\HR\OnboardingService::ROLE_LABELS;
            $statuses = \App\Services\HR\OnboardingService::STATUSES;
        @endphp

        <div class="mb-6">
            @if(auth()->user()->hasRole('hr', 'it', 'manager', 'admin'))
                <a href="{{ route('hr.onboarding.index') }}" class="text-sm text-indigo-600 hover:underline">← Danh sách</a>
            @endif
            <h1 class="text-2xl font-bold text-slate-900">Onboarding: {{ $employee->name }}</h1>
            <p class="text-sm text-slate-500">{{ $employee->email }} · {{ $employee->department?->name ?? 'Chưa có phòng ban' }} · {{ $employee->role?->name }}</p>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                @foreach($roles as $slug => $roleLabel)
                    <div class="bg-white shadow-sm rounded-lg border border-slate-200">
                        <div class="px-4 py-3 border-b border-slate-100 font-semibold text-slate-900">{{ $roleLabel }}</div>
                        <div class="divide-y divide-slate-100 text-sm">
                            @forelse($tasks[$slug] ?? [] as $t)
                                @php [$sl, $sc] = $statuses[$t->status] ?? [$t->status, '']; @endphp
                                <div class="px-4 py-3 flex flex-wrap items-center gap-3">
                                    <div class="flex-1 min-w-[200px]">
                                        <div class="font-medium {{ $t->status === 'completed' ? 'line-through text-slate-400' : '' }}">{{ $t->task_name }}</div>
                                        <div class="text-xs {{ $t->status !== 'completed' && $t->due_date?->isPast() ? 'text-red-600 font-semibold' : 'text-slate-500' }}">
                                            Hạn {{ $t->due_date?->format('d/m/Y') ?? '—' }} @if($t->notes)· {{ $t->notes }}@endif
                                        </div>
                                    </div>
                                    @if($service->canUpdate($t, auth()->user()))
                                        <form method="POST" action="{{ route('hr.onboarding.tasks.update', $t) }}" class="flex items-center gap-2">
                                            @csrf
                                            <input name="notes" value="{{ $t->notes }}" placeholder="Ghi chú" class="rounded-md border-slate-300 text-xs w-36">
                                            <select name="status" class="rounded-md border-slate-300 text-xs" onchange="this.form.submit()">
                                                @foreach($statuses as $k => [$lbl])
                                                    <option value="{{ $k }}" @selected($t->status === $k)>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <span class="px-2 py-0.5 text-xs font-medium rounded-full border {{ $sc }}">{{ $sl }}</span>
                                    @endif
                                </div>
                            @empty
                                <p class="px-4 py-3 text-slate-400">Không có hạng mục.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach

                @if(auth()->user()->hasRole('hr', 'admin'))
                    <form method="POST" action="{{ route('hr.onboarding.tasks.store', $employee) }}" class="bg-white shadow-sm rounded-lg border border-slate-200 p-4 grid sm:grid-cols-4 gap-2 text-sm">
                        @csrf
                        <input name="task_name" required placeholder="Hạng mục bổ sung" class="sm:col-span-2 rounded-md border-slate-300">
                        <select name="assigned_role_slug" class="rounded-md border-slate-300">
                            @foreach($roles as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                        </select>
                        <input type="date" name="due_date" class="rounded-md border-slate-300">
                        <button class="sm:col-span-4 px-4 py-2 rounded-md bg-indigo-600 text-white font-medium hover:bg-indigo-700">+ Thêm hạng mục</button>
                    </form>
                @endif
            </div>
            <div>
                @include('hr.partials.ai-panel', ['agent' => 'OnboardingAgent', 'refType' => 'onboarding', 'refId' => $employee->id])
            </div>
        </div>
    </div>
</x-app-layout>
