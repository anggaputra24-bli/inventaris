@props(['rows' => 5, 'avatar' => true])

{{--
    Placeholder skeleton siap pakai untuk area yang datanya belum ada.
    Pemakaian:  <x-skeleton :rows="6" />
    Untuk skeleton saat navigasi (filter / pagination) tidak perlu komponen ini —
    cukup beri atribut data-loading-target pada wadah tabelnya, skeleton akan
    dipasang otomatis oleh resources/js/animations.js kalau navigasinya lambat.
--}}
<div {{ $attributes->merge(['class' => 'space-y-1']) }} aria-hidden="true">
    @for ($i = 0; $i < $rows; $i++)
        <div class="flex items-center gap-4 px-4 py-3.5" style="animation-delay: {{ $i * 90 }}ms">
            @if ($avatar)
                <div class="skeleton-circle h-8 w-8 shrink-0" style="animation-delay: {{ $i * 90 }}ms"></div>
            @endif
            <div class="skeleton-line" style="max-width:38%; animation-delay: {{ $i * 90 }}ms"></div>
            <div class="skeleton-line" style="max-width:18%; animation-delay: {{ $i * 90 + 45 }}ms"></div>
            <div class="skeleton-line ms-auto" style="max-width:12%; animation-delay: {{ $i * 90 + 90 }}ms"></div>
        </div>
    @endfor
</div>
