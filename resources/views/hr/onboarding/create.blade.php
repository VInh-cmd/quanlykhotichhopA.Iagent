<x-app-layout title="Tiếp nhận nhân viên mới">
    <div class="py-6 max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('warehouse.partials.alerts')
        <h1 class="text-2xl font-bold text-slate-900 mb-1">Tiếp nhận nhân viên mới</h1>
        <p class="text-sm text-slate-500 mb-6">Hệ thống tự tạo checklist mặc định và giao việc cho HR, IT, Quản lý trực tiếp.</p>

        <form method="POST" action="{{ route('hr.onboarding.store') }}" class="bg-white shadow-sm rounded-lg border border-slate-200 p-6 space-y-4 text-sm">
            @csrf
            <div>
                <label class="block font-medium text-slate-700 mb-1">Nhân viên</label>
                <select name="employee_id" required class="w-full rounded-md border-slate-300">
                    <option value="">-- Chọn tài khoản nhân viên --</option>
                    @foreach($candidates as $c)
                        <option value="{{ $c->id }}" @selected(old('employee_id') == $c->id)>{{ $c->name }} ({{ $c->email }})</option>
                    @endforeach
                </select>
                <p class="text-xs text-slate-500 mt-1">Chưa có tài khoản? Tạo ở màn hình Quản lý nhân viên trước.</p>
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Ngày bắt đầu làm</label>
                <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full rounded-md border-slate-300">
            </div>
            <div class="rounded-md bg-slate-50 border border-slate-200 p-3">
                <p class="font-medium text-slate-700 mb-1">Checklist mặc định:</p>
                <ul class="list-disc list-inside text-slate-600">
                    @foreach(\App\Services\HR\OnboardingService::DEFAULT_TASKS as $t)
                        <li>{{ $t['task_name'] }} <span class="text-xs text-slate-400">({{ \App\Services\HR\OnboardingService::ROLE_LABELS[$t['assigned_role_slug']] }}, +{{ $t['offset'] }} ngày)</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="flex justify-end gap-2">
                <a href="{{ route('hr.onboarding.index') }}" class="px-4 py-2 rounded-md border border-slate-300">Huỷ</a>
                <button class="px-4 py-2 rounded-md bg-indigo-600 text-white font-medium hover:bg-indigo-700">Tạo checklist</button>
            </div>
        </form>
    </div>
</x-app-layout>
