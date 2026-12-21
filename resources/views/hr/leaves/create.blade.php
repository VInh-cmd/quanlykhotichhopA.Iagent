<x-app-layout title="Tạo đơn nghỉ phép">
    <div class="py-6 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        <h1 class="text-2xl font-bold text-slate-900 mb-1">Tạo đơn nghỉ phép</h1>
        <p class="text-sm text-slate-500 mb-2">Bạn còn có thể xin <b>{{ $available }}</b> ngày phép năm. Thứ 7, Chủ nhật không tính.</p>
        <p class="text-sm text-slate-500 mb-6">Người duyệt: <b>{{ $approverName ?? 'Chưa có quản lý trực tiếp – chờ quản trị viên' }}</b>
            (quản lý trực tiếp; nếu đang nghỉ phép, đơn tự chuyển lên quản lý cấp trên), sau đó Nhân sự duyệt.</p>

        <form method="POST" action="{{ route('hr.leaves.store') }}" enctype="multipart/form-data"
              class="bg-white shadow-sm rounded-lg border border-slate-200 p-6 space-y-4 text-sm">
            @csrf
            <div>
                <label class="block font-medium text-slate-700 mb-1">Loại nghỉ</label>
                <select name="leave_type" class="w-full rounded-md border-slate-300">
                    @foreach($types as $k => $v)
                        <option value="{{ $k }}" @selected(old('leave_type') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Từ ngày</label>
                    <input type="date" name="start_date" value="{{ old('start_date') }}" required class="w-full rounded-md border-slate-300">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Đến ngày</label>
                    <input type="date" name="end_date" value="{{ old('end_date') }}" required class="w-full rounded-md border-slate-300">
                </div>
            </div>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="half_day" value="1" @checked(old('half_day')) class="rounded border-slate-300">
                Nghỉ nửa ngày (chỉ áp dụng khi nghỉ 1 ngày)
            </label>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Lý do</label>
                <textarea name="reason" rows="3" required class="w-full rounded-md border-slate-300">{{ old('reason') }}</textarea>
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Đính kèm (giấy khám bệnh...)</label>
                <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('hr.leaves.index') }}" class="px-4 py-2 rounded-md border border-slate-300">Huỷ</a>
                <button class="px-4 py-2 rounded-md bg-indigo-600 text-white font-medium hover:bg-indigo-700">Gửi đơn</button>
            </div>
        </form>
    </div>
</x-app-layout>
