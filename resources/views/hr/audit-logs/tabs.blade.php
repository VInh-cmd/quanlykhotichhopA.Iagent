<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Nhật ký</h1>
    <div class="flex gap-2 text-sm">
        <a href="{{ route('hr.audit-logs.index') }}" class="px-3 py-1.5 rounded-md border {{ request()->routeIs('hr.audit-logs.*') ? 'bg-indigo-50 border-indigo-300 text-indigo-700' : 'border-slate-200' }}">Audit Log</a>
        <a href="{{ route('hr.ai-logs.index') }}" class="px-3 py-1.5 rounded-md border {{ request()->routeIs('hr.ai-logs.*') ? 'bg-indigo-50 border-indigo-300 text-indigo-700' : 'border-slate-200' }}">AI Log</a>
    </div>
</div>
