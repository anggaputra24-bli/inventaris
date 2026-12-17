@props(['title', 'icon' => null, 'iconHref' => null])

<div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
    <div class="anim-fade-up flex items-center gap-4">
        <h1 class="text-2xl sm:text-3xl font-semibold text-brand-600">{{ $title }}</h1>
        @if ($icon)
            <a href="{{ $iconHref ?? '#' }}" class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white shadow-md shadow-brand-600/30 transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg hover:shadow-brand-600/40 active:translate-y-0 active:scale-95">
                <x-icon :name="$icon" class="h-5 w-5" />
            </a>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="anim-fade-up anim-delay-2 flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
