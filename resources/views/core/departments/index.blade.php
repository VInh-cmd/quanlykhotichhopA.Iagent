<x-app-layout title="Phòng ban">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        @include('core.partials.page-header', ['heading' => 'Phòng ban', 'sub' => 'Danh sách phòng ban và trưởng phòng.'])

        @if($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        @endif

        <form method="POST" action="{{ route('core.departments.store') }}" class="mb-6 grid gap-2 rounded-lg border border-slate-200 bg-white p-4 text-sm shadow-sm sm:grid-cols-5">
            @csrf
            <input name="name" required placeholder="Tên phòng ban" class="rounded-md border-slate-300 sm:col-span-2">
            <input name="code" required placeholder="Mã (VD: KT)" class="rounded-md border-slate-300">
            <select name="manager_id" class="rounded-md border-slate-300">
                <option value="">-- Trưởng phòng --</option>
                @foreach($managers as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach
            </select>
            <button class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700">+ Thêm</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Tên phòng ban</th>
                        <th class="px-4 py-3 text-left font-semibold">Mã</th>
                        <th class="px-4 py-3 text-left font-semibold">Trưởng phòng</th>
                        <th class="px-4 py-3 text-center font-semibold">Nhân viên</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($departments as $d)
                        <tr>
                            <td colspan="5" class="p-0">
                                <form method="POST" action="{{ route('core.departments.update', $d) }}" class="grid items-center gap-2 px-4 py-2 sm:grid-cols-[2fr_1fr_2fr_80px_auto]">
                                    @csrf @method('PUT')
                                    <input name="name" value="{{ $d->name }}" class="rounded-md border-slate-300 text-sm">
                                    <input name="code" value="{{ $d->code }}" class="rounded-md border-slate-300 font-mono text-sm">
                                    <select name="manager_id" class="rounded-md border-slate-300 text-sm">
                                        <option value="">—</option>
                                        @foreach($managers as $m)<option value="{{ $m->id }}" @selected($d->manager_id === $m->id)>{{ $m->name }}</option>@endforeach
                                    </select>
                                    <span class="text-center">
                                        <a href="{{ route('core.users.index', ['department_id' => $d->id]) }}" class="text-indigo-600 hover:underline">{{ $d->users_count }}</a>
                                    </span>
                                    <span class="whitespace-nowrap text-right">
                                        <button class="mr-2 font-medium text-indigo-600 hover:underline">Lưu</button>
                                        <button form="del-{{ $d->id }}" class="font-medium text-red-600 hover:underline">Xoá</button>
                                    </span>
                                </form>
                                <form id="del-{{ $d->id }}" method="POST" action="{{ route('core.departments.destroy', $d) }}" onsubmit="return confirm('Xoá phòng ban {{ $d->name }}?')">
                                    @csrf @method('DELETE')
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
