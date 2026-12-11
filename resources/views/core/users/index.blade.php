<x-app-layout title="Nhân viên">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        @include('core.partials.page-header', [
            'heading' => 'Quản lý nhân viên',
            'sub' => 'Thêm/sửa nhân viên, đổi vai trò, khoá tài khoản.',
            'actions' => '<a href="'.route('core.users.create').'" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">+ Thêm nhân viên</a>',
        ])

        <form class="mb-4 flex flex-wrap gap-2 text-sm">
            <input name="q" value="{{ request('q') }}" placeholder="Tìm tên, email, username" class="rounded-md border-slate-300">
            <select name="role_id" class="rounded-md border-slate-300">
                <option value="">Tất cả vai trò</option>
                @foreach($roles as $r)<option value="{{ $r->id }}" @selected(request('role_id') == $r->id)>{{ $r->name }}</option>@endforeach
            </select>
            <select name="department_id" class="rounded-md border-slate-300">
                <option value="">Tất cả phòng ban</option>
                @foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach
            </select>
            <select name="status" class="rounded-md border-slate-300">
                <option value="">Mọi trạng thái</option>
                <option value="active" @selected(request('status') === 'active')>Đang hoạt động</option>
                <option value="locked" @selected(request('status') === 'locked')>Đã khoá</option>
            </select>
            <button class="rounded-md bg-slate-800 px-4 py-2 text-white">Lọc</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Nhân viên</th>
                        <th class="px-4 py-3 text-left font-semibold">Username</th>
                        <th class="px-4 py-3 text-left font-semibold">Vai trò</th>
                        <th class="px-4 py-3 text-left font-semibold">Phòng ban</th>
                        <th class="px-4 py-3 text-center font-semibold">Trạng thái</th>
                        <th class="px-4 py-3 text-right font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><div class="font-medium">{{ $u->name }}</div><div class="text-xs text-slate-500">{{ $u->email }}</div></td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $u->username }}</td>
                            <td class="px-4 py-3">{{ $u->role?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $u->department?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($u->status === 'active')
                                    <span class="rounded-full border border-green-200 bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700">Hoạt động</span>
                                @else
                                    <span class="rounded-full border border-red-200 bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700">Đã khoá</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('core.users.edit', $u) }}" class="mr-3 font-medium text-indigo-600 hover:underline">Sửa</a>
                                @if($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('core.users.toggle', $u) }}" class="inline" onsubmit="return confirm('{{ $u->status === 'active' ? 'Khoá' : 'Mở khoá' }} tài khoản này?')">
                                        @csrf
                                        <button class="font-medium {{ $u->status === 'active' ? 'text-red-600' : 'text-green-700' }} hover:underline">{{ $u->status === 'active' ? 'Khoá' : 'Mở khoá' }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Không có nhân viên nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</x-app-layout>
