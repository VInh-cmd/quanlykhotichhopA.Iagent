<x-app-layout title="Sửa luồng duyệt">
    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        <a href="{{ route('core.workflows.index') }}" class="text-sm text-indigo-600 hover:underline">← Danh sách luồng</a>
        <h1 class="mb-1 text-2xl font-bold text-slate-900">{{ $workflow->name }}</h1>
        <p class="mb-6 text-sm text-slate-500">Loại: <span class="font-mono">{{ $workflow->type }}</span>. Các bước được duyệt lần lượt từ trên xuống. Bước có điều kiện chỉ áp dụng khi điều kiện đúng, nếu không sẽ tự bỏ qua.</p>

        @if($pendingCount > 0)
            <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                ⚠️ Đang có {{ $pendingCount }} yêu cầu chờ duyệt theo luồng này. Chỉ đổi được tên và trạng thái bật/tắt cho tới khi các yêu cầu đó được xử lý xong.
            </div>
        @endif
        @if($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        @endif

        @php
            $steps = old('steps', $workflow->steps->map(fn ($s) => [
                'role_id' => $s->role_id,
                'field' => $s->condition_rule['field'] ?? '',
                'op' => $s->condition_rule['op'] ?? '>',
                'value' => $s->condition_rule['value'] ?? '',
            ])->all());
        @endphp

        <form method="POST" action="{{ route('core.workflows.update', $workflow) }}" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 text-sm shadow-sm">
            @csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
                <label class="block"><span class="mb-1 block font-medium text-slate-700">Tên luồng</span>
                    <input name="name" value="{{ old('name', $workflow->name) }}" required class="w-full rounded-md border-slate-300"></label>
                <label class="flex items-center gap-2 pb-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $workflow->is_active)) class="rounded border-slate-300"> Đang bật
                </label>
            </div>

            <div>
                <p class="mb-2 font-medium text-slate-700">Các bước duyệt</p>
                <ol id="steps" class="space-y-2"></ol>
                <button type="button" id="add-step" class="mt-3 rounded-md border border-dashed border-indigo-300 px-4 py-2 text-indigo-700 hover:bg-indigo-50">+ Thêm bước</button>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('core.workflows.index') }}" class="rounded-md border border-slate-300 px-4 py-2">Huỷ</a>
                <button class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700">Lưu luồng duyệt</button>
            </div>
        </form>
    </div>

    <template id="step-template">
        <li class="step flex flex-wrap items-center gap-2 rounded-md border border-slate-200 bg-slate-50 p-3">
            <span class="step-no grid h-7 w-7 shrink-0 place-items-center rounded-full bg-indigo-600 text-xs font-semibold text-white"></span>
            <select data-name="role_id" class="rounded-md border-slate-300 text-sm" required>
                @foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
            </select>
            @if(count($fields))
                <span class="text-slate-500">chỉ khi</span>
                <select data-name="field" class="rounded-md border-slate-300 text-sm">
                    <option value="">(luôn áp dụng)</option>
                    @foreach($fields as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
                <select data-name="op" class="rounded-md border-slate-300 text-sm">
                    @foreach($operators as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
                <input data-name="value" placeholder="giá trị" class="w-28 rounded-md border-slate-300 text-sm">
            @endif
            <span class="ml-auto flex gap-1">
                <button type="button" data-act="up" class="rounded px-2 py-1 hover:bg-slate-200" title="Lên">↑</button>
                <button type="button" data-act="down" class="rounded px-2 py-1 hover:bg-slate-200" title="Xuống">↓</button>
                <button type="button" data-act="remove" class="rounded px-2 py-1 text-red-600 hover:bg-red-50" title="Xoá">✕</button>
            </span>
        </li>
    </template>

    <script>
        (() => {
            const list = document.getElementById('steps');
            const tpl = document.getElementById('step-template');
            const initial = @json(array_values($steps));

            const renumber = () => list.querySelectorAll('.step').forEach((li, i) => {
                li.querySelector('.step-no').textContent = i + 1;
                li.querySelectorAll('[data-name]').forEach(el => el.name = `steps[${i}][${el.dataset.name}]`);
            });

            const add = (data = {}) => {
                const li = tpl.content.firstElementChild.cloneNode(true);
                li.querySelectorAll('[data-name]').forEach(el => {
                    if (data[el.dataset.name] !== undefined && data[el.dataset.name] !== null) el.value = data[el.dataset.name];
                });
                list.appendChild(li);
                renumber();
            };

            list.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-act]');
                if (!btn) return;
                const li = btn.closest('.step');
                if (btn.dataset.act === 'remove') li.remove();
                if (btn.dataset.act === 'up' && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
                if (btn.dataset.act === 'down' && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
                renumber();
            });

            document.getElementById('add-step').addEventListener('click', () => add());
            initial.forEach(add);
        })();
    </script>
</x-app-layout>
