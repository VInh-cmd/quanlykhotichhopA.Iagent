<x-app-layout :title="$user->exists ? 'Sửa nhân viên' : 'Thêm nhân viên'">
    <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        <a href="{{ route('core.users.index') }}" class="text-sm text-indigo-600 hover:underline">← Danh sách</a>
        <h1 class="mb-6 text-2xl font-bold text-slate-900">{{ $user->exists ? 'Sửa: '.$user->name : 'Thêm nhân viên' }}</h1>

        <form method="POST" action="{{ $user->exists ? route('core.users.update', $user) : route('core.users.store') }}"
              class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 text-sm shadow-sm">
            @csrf
            @if($user->exists) @method('PUT') @endif

            @if($errors->any())
                <div class="rounded-md border border-red-200 bg-red-50 p-3 text-red-700">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block"><span class="mb-1 block font-medium text-slate-700">Họ tên</span>
                    <input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-md border-slate-300"></label>
                <label class="block"><span class="mb-1 block font-medium text-slate-700">Tên đăng nhập</span>
                    <input name="username" value="{{ old('username', $user->username) }}" required class="w-full rounded-md border-slate-300"></label>
                <label class="block sm:col-span-2"><span class="mb-1 block font-medium text-slate-700">Email</span>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-md border-slate-300"></label>
                <label class="block"><span class="mb-1 block font-medium text-slate-700">Vai trò</span>
                    <select name="role_id" required class="w-full rounded-md border-slate-300">
                        <option value="">-- Chọn --</option>
                        @foreach($roles as $r)<option value="{{ $r->id }}" @selected(old('role_id', $user->role_id) == $r->id)>{{ $r->name }}</option>@endforeach
                    </select></label>
                <label class="block"><span class="mb-1 block font-medium text-slate-700">Phòng ban</span>
                    <select name="department_id" class="w-full rounded-md border-slate-300">
                        <option value="">-- Không --</option>
                        @foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $user->department_id) == $d->id)>{{ $d->name }}</option>@endforeach
                    </select></label>
                <label class="block sm:col-span-2"><span class="mb-1 block font-medium text-slate-700">Quản lý trực tiếp (người duyệt đơn nghỉ phép)</span>
                    <select name="manager_id" class="w-full rounded-md border-slate-300">
                        <option value="">-- Không có --</option>
                        @foreach($managers as $m)
                            @if($m->id !== $user->id)
                                <option value="{{ $m->id }}" @selected(old('manager_id', $user->manager_id) == $m->id)>{{ $m->name }}</option>
                            @endif
                        @endforeach
                    </select>
                    <span class="mt-1 block text-xs text-slate-500">Nếu quản lý đang nghỉ phép, đơn sẽ tự chuyển lên quản lý cấp trên của người đó.</span></label>
                <label class="block"><span class="mb-1 block font-medium text-slate-700">Trạng thái</span>
                    <select name="status" class="w-full rounded-md border-slate-300">
                        <option value="active" @selected(old('status', $user->status) === 'active')>Hoạt động</option>
                        <option value="locked" @selected(old('status', $user->status) === 'locked')>Khoá</option>
                    </select></label>
                <div></div>
                <label class="block"><span class="mb-1 block font-medium text-slate-700">Mật khẩu {{ $user->exists ? '(để trống nếu không đổi)' : '' }}</span>
                    <input type="password" name="password" {{ $user->exists ? '' : 'required' }} autocomplete="new-password" class="w-full rounded-md border-slate-300"></label>
                <label class="block"><span class="mb-1 block font-medium text-slate-700">Nhập lại mật khẩu</span>
                    <input type="password" name="password_confirmation" autocomplete="new-password" class="w-full rounded-md border-slate-300"></label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('core.users.index') }}" class="rounded-md border border-slate-300 px-4 py-2">Huỷ</a>
                <button class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700">Lưu</button>
            </div>
        </form>
    </div>
</x-app-layout>
