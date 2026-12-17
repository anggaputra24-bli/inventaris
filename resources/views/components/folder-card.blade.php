@props(['href', 'active' => false])

{{-- Kartu berbentuk map (folder) seperti "Quick Access" di desain referensi --}}
<a href="{{ $href }}" class="card-lift group relative block pt-3">
    <span @class([
        'absolute left-0 top-0 h-6 w-[45%] rounded-t-2xl transition-colors [clip-path:polygon(0_0,82%_0,100%_100%,0_100%)]',
        'bg-brand-600' => $active,
        'bg-slate-100 group-hover:bg-brand-50' => ! $active,
    ])></span>
    <div @class([
        'relative flex h-full min-h-[8.5rem] flex-col rounded-2xl rounded-tl-none p-5 transition-colors',
        'bg-brand-600 text-white shadow-xl shadow-brand-600/30' => $active,
        'bg-slate-100 text-slate-700 group-hover:bg-brand-50' => ! $active,
    ])>
        {{ $slot }}
    </div>
</a>
