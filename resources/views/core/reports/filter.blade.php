<form class="mb-6 flex flex-wrap items-end gap-2 text-sm">
    <label><span class="block text-xs text-slate-500">Từ ngày</span>
        <input type="date" name="from" value="{{ request('from', $from?->toDateString()) }}" class="rounded-md border-slate-300"></label>
    <label><span class="block text-xs text-slate-500">Đến ngày</span>
        <input type="date" name="to" value="{{ request('to', $to?->toDateString()) }}" class="rounded-md border-slate-300"></label>
    {{ $slot ?? '' }}
    <button class="rounded-md bg-slate-800 px-4 py-2 text-white">Xem</button>
</form>
