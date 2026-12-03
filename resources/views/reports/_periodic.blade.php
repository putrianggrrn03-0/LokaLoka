{{-- Tampilan rekap periode bersama (admin & semua jenis mitra). Butuh: $route, $mode, $modes, $cfg, $rows, $cards, $now, $recent, $pick, $detail, $detailRows, $maxRevenue --}}
<div class="pd-clock muted small">
    <span>Hari: <b>{{ $now->translatedFormat('l') }}</b></span>
    <span>Tanggal: <b>{{ $now->translatedFormat('d F Y') }}</b></span>
    <span>Waktu: <b id="pd-time">{{ $now->format('H:i:s') }}</b> {{ $now->format('T') }}</span>
</div>

<div class="pd-cards">
    @foreach($cards as [$title, $range, $d])
        <div class="pd-card">
            <small>{{ $title }}</small>
            <strong>@rp($d['money'])</strong>
            <span class="muted small">{{ $range }}</span><br>
            <span class="small">{{ $d['done'] }} {{ $cfg['doneLabel'] }} · {{ $d['created'] }} {{ $cfg['createdLabel'] }}</span>
        </div>
    @endforeach
</div>

<div class="pd-tabs">
    @foreach($modes as $k => $label)
        <a class="{{ $mode === $k ? 'on' : '' }}" href="{{ route($route, ['mode' => $k]) }}">{{ $label }}</a>
    @endforeach
    <a href="{{ route($route, ['mode' => $mode, 'export' => 1]) }}" style="margin-left:auto">Ekspor CSV</a>
</div>

<section class="panel" style="margin-bottom:1.2rem">
    <h3 style="margin-top:0">{{ $cfg['title'] }} — {{ strtolower($modes[$mode]) }}</h3>
    <p class="muted small" style="margin:0 0 .8rem">Klik sebuah periode untuk melihat rinciannya.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Periode</th>@foreach($cfg['cols'] as [$cl])<th>{{ $cl }}</th>@endforeach<th style="width:18%"></th></tr></thead>
            <tbody>
            @foreach($rows as $k => $r)
                <tr>
                    <td><a href="{{ route($route, ['mode' => $mode, 'p' => $k]) }}#rincian"><b>{{ $r['label'] }}</b></a></td>
                    @foreach($cfg['cols'] as $ck => [$cl, $money])
                        <td>@if($money)@rp($r[$ck])@else{{ $r[$ck] }}@endif</td>
                    @endforeach
                    <td><div class="pr-bar" style="display:block"><i><b style="width:{{ (int) round($r[$cfg['primary']] / $maxRevenue * 100) }}%"></b></i></div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

@if($pick)
<section class="panel" id="rincian" style="margin-bottom:1.2rem">
    <div class="main-head" style="margin-bottom:.6rem"><h3 style="margin:0">Rincian: {{ $detail }}</h3><a class="btn outline sm" href="{{ route($route, ['mode' => $mode]) }}">Tutup</a></div>
    @include('reports._detail_table', ['items' => $detailRows, 'empty' => 'Tidak ada data pada periode ini.'])
</section>
@endif

<section class="panel">
    <h3 style="margin-top:0">Aktivitas terbaru</h3>
    @include('reports._detail_table', ['items' => $recent, 'empty' => 'Belum ada aktivitas.'])
</section>

@push('scripts')
@once
<script>
(function () {
    var el = document.getElementById('pd-time');
    if (!el) return;
    setInterval(function () {
        var d = new Date(), p = function (n) { return String(n).padStart(2, '0'); };
        el.textContent = p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    }, 1000);
})();
</script>
@endonce
@endpush
