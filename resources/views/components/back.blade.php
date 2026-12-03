@props(['href' => url('/'), 'label' => 'Kembali'])
{{-- Kembali ke halaman sebelumnya bila datang dari situs ini; kalau tidak, ke $href. --}}
<a href="{{ $href }}" class="back"
   onclick="if (document.referrer && document.referrer.indexOf(location.origin) === 0 && history.length > 1) { history.back(); return false; }">
    <x-icon name="arrow-left" :size="18" /> <span>{{ $label }}</span>
</a>
