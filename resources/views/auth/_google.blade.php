{{-- Tombol/status Google. Variabel: $mode (register|login|reset), $back (opsional: 'mitra'), $label --}}
@if(\App\Services\GoogleService::enabled())
    <a class="btn outline block" href="{{ route('google.start', ['mode' => $mode] + (isset($back) ? ['kembali' => $back] : [])) }}">
        <x-icon name="shield" :size="17" /> {{ $label }}
    </a>
@endif
