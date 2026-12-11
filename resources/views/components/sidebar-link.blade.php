@props(['active' => false, 'icon'])

<a {{ $attributes->class([
    'flex min-h-11 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-300',
    'bg-indigo-500/20 text-indigo-100' => $active,
    'text-slate-300 hover:bg-white/10 hover:text-white' => ! $active,
]) }} @if ($active) aria-current="location" @endif>
    <x-dynamic-component :component="$icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
    <span>{{ $slot }}</span>
</a>
