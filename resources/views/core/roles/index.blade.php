<x-app-layout title="Vai trò">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        @include('core.partials.page-header', ['heading' => 'Vai trò & phân quyền', 'sub' => '8 vai trò cố định của hệ thống. Mã vai trò (slug) dùng trong phân quyền nên không đổi được.'])

        <form method="POST" action="{{ route('core.roles.assign') }}" class="mb-6 flex flex-wrap items-center gap-2 rounded-lg border border-indigo-200 bg-white p-4 text-sm shadow-sm">
            @csrf
            <span class="font-semibold text-indigo-800">Gán nhanh vai trò:</span>
            <select name="user_id" required class="rounded-md border-slate-300">
                <option value="">-- Nhân viên --</option>
                @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role?->name ?? 'chưa có' }})</option>@endforeach
            </select>
            <span>→</span>
            <select name="role_id" required class="rounded-md border-slate-300">
                @foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
            </select>
            <button class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700">Gán</button>
        </form>

        <div class="grid gap-4 md:grid-cols-2">
            @foreach($roles as $r)
                <div class="rounded-lg border border-slate-200 bg-white shadow-sm">
                    <form method="POST" action="{{ route('core.roles.update', $r) }}" class="space-y-2 border-b border-slate-100 p-4 text-sm">
                        @csrf @method('PUT')
                        <div class="flex items-center gap-2">
                            <input name="name" value="{{ $r->name }}" class="flex-1 rounded-md border-slate-300 font-semibold">
                            <span class="rounded bg-slate-100 px-2 py-1 font-mono text-xs text-slate-600">{{ $r->slug }}</span>
                        </div>
                        <div class="flex gap-2">
                            <input name="description" value="{{ $r->description }}" placeholder="Mô tả" class="flex-1 rounded-md border-slate-300">
                            <button class="font-medium text-indigo-600 hover:underline">Lưu</button>
                        </div>
                    </form>
                    <div class="p-4 text-sm">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $r->users_count }} nhân viên</p>
                        <div class="flex flex-wrap gap-1">
                            @forelse($r->users as $u)
                                <a href="{{ route('core.users.edit', $u) }}" class="rounded-full border px-2 py-0.5 text-xs {{ $u->status === 'active' ? 'border-slate-200 text-slate-700 hover:bg-slate-50' : 'border-red-200 text-red-600 line-through' }}">{{ $u->name }}</a>
                            @empty
                                <span class="text-slate-400">Chưa có ai.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
