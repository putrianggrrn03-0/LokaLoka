@extends('layouts.panel')
@section('title', 'Status integrasi')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Sistem</span><h1>Status integrasi &amp; kesiapan</h1>
    <span class="muted small">Periksa semua hal yang perlu diatur pemilik sebelum dipakai pengguna sungguhan.</span></div>
    <div class="actions">
        <form method="POST" action="{{ route('admin.integrations.mailtest') }}">@csrf<button class="btn outline sm" type="submit"><x-icon name="message" :size="15" /> Kirim email uji</button></form>
        <form method="POST" action="{{ route('admin.integrations.test') }}">@csrf<button class="btn outline sm" type="submit"><x-icon name="settings" :size="15" /> Tes koneksi pembayaran</button></form>
    </div>
</div>

<section class="panel" style="margin-bottom:1.2rem">
    <h3>Alamat notifikasi (webhook) Midtrans</h3>
    <p class="muted small" style="margin-bottom:.6rem">Salin ke Midtrans Dashboard → Settings → Configuration → <b>Payment Notification URL</b> (dan Finish/Unfinish/Error URL boleh dikosongkan).</p>
    <code class="code-box" style="display:inline-block;user-select:all">{{ $webhook }}</code>
</section>

<div class="table-wrap">
    <table>
        <thead><tr><th>Pemeriksaan</th><th>Status</th><th>Keterangan</th></tr></thead>
        <tbody>
        @foreach($checks as [$title, $state, $note])
            <tr>
                <td><b style="color:var(--ink)">{{ $title }}</b></td>
                <td><span class="badge {{ $state === 'ok' ? 'approved' : ($state === 'warn' ? 'pending' : 'rejected') }}">{{ ['ok' => 'Siap', 'warn' => 'Perlu perhatian', 'bad' => 'Belum siap'][$state] }}</span></td>
                <td class="small">{{ $note }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
