@extends('layouts.panel')
@section('title', $u->name)

@section('panel')
@php $roleLabel = $u->role === 'buyer' ? 'Pembeli' : (\App\Models\Partner::TYPES[$u->role] ?? $u->role); @endphp
<x-back :href="route('admin.users.index')" label="Semua pengguna" />
<div class="main-head">
    <div style="display:flex;gap:1rem;align-items:center">
        <x-avatar :src="$u->avatar_url" :name="$u->name" :size="56" />
        <div><span class="eyebrow">{{ $roleLabel }}</span><h1 style="margin:0">{{ $u->name }}</h1>
            <span class="muted small">Terdaftar {{ $u->created_at->translatedFormat('d M Y') }} · terakhir masuk {{ $u->last_login_at?->translatedFormat('d M Y, H:i') ?? 'belum pernah' }}</span></div>
    </div>
    <span class="badge {{ $u->is_active ? 'approved' : 'rejected' }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
</div>

<div class="notice" style="margin-bottom:1.2rem"><x-icon name="shield" :size="18" /><span>Halaman ini memuat <b>data pribadi</b>. Gunakan hanya untuk menangani kendala pengguna. Setiap pembukaan halaman ini dicatat di Log aktivitas.</span></div>

<div class="stat-grid">
    @if($u->role === 'buyer')
        <div class="panel stat"><span class="ico"><x-icon name="receipt" :size="22" /></span><div><b>{{ $buyer['count'] }}</b><span>Pesanan</span></div></div>
        <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.1rem">@rp($buyer['spent'])</b><span>Belanja selesai</span></div></div>
    @endif
    @if($seller)
        <div class="panel stat"><span class="ico"><x-icon name="receipt" :size="22" /></span><div><b>{{ $seller['count'] }}</b><span>Pesanan toko</span></div></div>
        <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.1rem">@rp($seller['revenue'])</b><span>Penjualan selesai</span></div></div>
    @endif
    @if($courier)
        <div class="panel stat"><span class="ico"><x-icon name="truck" :size="22" /></span><div><b>{{ $courier['count'] }}</b><span>Paket ditugaskan</span></div></div>
        <div class="panel stat"><span class="ico"><x-icon name="check" :size="22" /></span><div><b>{{ $courier['delivered'] }}</b><span>Terkirim</span></div></div>
        <div class="panel stat"><span class="ico"><x-icon name="x" :size="22" /></span><div><b>{{ $courier['failed'] }}</b><span>Gagal / kembali</span></div></div>
    @endif
    <div class="panel stat"><span class="ico"><x-icon name="message" :size="22" /></span><div><b>{{ $tickets->count() }}</b><span>Tiket terbaru</span></div></div>
</div>

<div class="two-col">
    <div>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Identitas &amp; kontak</h3>
            <dl class="kv">
                <dt>Nama</dt><dd>{{ $u->name }}</dd>
                <dt>Email</dt><dd>{{ $u->email }} @if($u->hasVerifiedEmail())<span class="badge approved">terverifikasi</span>@else<span class="badge pending">belum verifikasi</span>@endif</dd>
                <dt>Telepon</dt><dd>{{ $u->phone ?: '-' }}</dd>
                <dt>Kota</dt><dd>{{ $u->city ?: '-' }}</dd>
                <dt>Google</dt><dd>{{ $u->google_id ? 'Terhubung' : 'Tidak' }}</dd>
                <dt>2FA</dt><dd>{{ $u->hasTwoFactor() ? 'Aktif' : 'Tidak aktif' }}</dd>
                @if(! $u->is_active)<dt>Alasan nonaktif</dt><dd>{{ $u->suspended_reason ?: '-' }}</dd>@endif
            </dl>
            <div class="actions" style="margin-top:1rem">
                @if($u->role === 'buyer')<a class="btn outline sm" href="{{ route('admin.buyers.show', $u->id) }}">Kelola akun pembeli</a>@endif
                @if($partner)<a class="btn outline sm" href="{{ route('admin.partners.show', $partner->id) }}">Kelola mitra</a>@endif
                <a class="btn outline sm" href="{{ route('chat.index', ['q' => $u->email]) }}">Lihat chat ({{ $chatCount }})</a>
                <a class="btn outline sm" href="{{ route('admin.security', ['q' => $u->email]) }}">Log keamanan</a>
            </div>
        </section>

        @if($partner)
            <section class="panel" style="margin-bottom:1.2rem">
                <h3>Data usaha</h3>
                <dl class="kv">
                    <dt>Usaha</dt><dd>{{ $partner->business_name }} <span class="badge {{ $partner->status }}">{{ $partner->status_label }}</span></dd>
                    <dt>Jenis</dt><dd>{{ $partner->type_label }}</dd>
                    <dt>Kontak usaha</dt><dd>{{ $partner->contact_phone }}</dd>
                    <dt>Alamat</dt><dd>{{ $partner->address ?: '-' }}, {{ $partner->city }}, {{ $partner->province }}</dd>
                    @if($shop)
                        <dt>Rekening</dt><dd>{{ $shop->hasBankInfo() ? $shop->bank_name.' · '.$shop->bank_account.' a.n. '.$shop->bank_holder : 'Belum diisi' }}</dd>
                        <dt>Pengiriman</dt><dd>{{ $shop->ship_mode === 'flat' ? 'Tarif tetap' : 'Berdasarkan jarak' }} · COD {{ $shop->cod_enabled ? 'aktif' : 'tidak' }}</dd>
                    @endif
                </dl>
            </section>
        @endif

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Alamat tersimpan</h3>
            @forelse($u->addresses as $a)
                <div style="padding:.5rem 0;border-bottom:1px solid var(--line-2)"><b style="color:var(--ink)">{{ $a->label }}</b> {{ $a->is_default ? '(utama)' : '' }}<br>
                    <span class="small">{{ $a->recipient_name }} · {{ $a->phone }}<br>{{ $a->one_line }}</span></div>
            @empty
                <p class="muted" style="margin:0">Belum ada alamat.</p>
            @endforelse
        </section>

        @if($u->role === 'buyer' && $buyer['recent']->isNotEmpty())
            <section class="panel" style="margin-bottom:1.2rem">
                <h3>Pesanan terakhir (sebagai pembeli)</h3>
                @include('admin.users._orders', ['rows' => $buyer['recent']])
            </section>
        @endif
        @if($seller && $seller['recent']->isNotEmpty())
            <section class="panel" style="margin-bottom:1.2rem">
                <h3>Pesanan terakhir toko</h3>
                @include('admin.users._orders', ['rows' => $seller['recent']])
            </section>
        @endif
        @if($courier && $courier['recent']->isNotEmpty())
            <section class="panel" style="margin-bottom:1.2rem">
                <h3>Paket terakhir</h3>
                <div class="table-wrap" style="border:0"><table>
                    <thead><tr><th>Resi</th><th>Pesanan</th><th>Status</th><th>Terakhir</th></tr></thead>
                    <tbody>@foreach($courier['recent'] as $s)
                        <tr><td class="small">{{ $s->tracking_number }}</td><td><a href="{{ route('admin.orders.show', $s->order->code) }}" style="color:var(--primary);font-weight:600">{{ $s->order->code }}</a></td>
                            <td><span class="badge {{ $s->status_class }}">{{ $s->status_label }}</span></td><td class="small">{{ $s->updated_at->diffForHumans() }}</td></tr>
                    @endforeach</tbody></table></div>
            </section>
        @endif
    </div>

    <div>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Catatan internal</h3>
            <p class="muted small" style="margin-top:0">Hanya admin yang melihat. Berguna untuk riwayat penanganan.</p>
            @foreach($notes as $n)
                <div class="tk-msg internal" style="margin-bottom:.6rem"><small>{{ $n->admin?->name ?? 'Admin' }} · {{ $n->created_at->translatedFormat('d M Y, H:i') }}</small>{{ $n->body }}
                    <form method="POST" action="{{ route('admin.users.note.delete', $n->id) }}" style="margin-top:.3rem" onsubmit="return confirm('Hapus catatan ini?')">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus</button></form></div>
            @endforeach
            <form method="POST" action="{{ route('admin.users.note', $u->id) }}">@csrf
                <div class="field"><textarea name="body" required minlength="3" maxlength="1500" style="min-height:80px" placeholder="Tulis catatan…"></textarea></div>
                <button class="btn outline sm" type="submit">Simpan catatan</button>
            </form>
        </section>

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Tiket terkait</h3>
            @forelse($tickets as $t)
                <div style="padding:.5rem 0;border-bottom:1px solid var(--line-2)"><a href="{{ route('admin.tickets.show', $t->code) }}" style="color:var(--primary);font-weight:600">{{ $t->code }}</a>
                    <span class="badge {{ $t->status_class }}">{{ $t->status_label }}</span><br><span class="small">{{ \Illuminate\Support\Str::limit($t->subject, 52) }} · {{ $t->user_id === $u->id ? 'pelapor' : 'pihak terkait' }}</span></div>
            @empty
                <p class="muted" style="margin:0">Tidak ada tiket.</p>
            @endforelse
        </section>

        <section class="panel">
            <h3>Aktivitas keamanan</h3>
            @forelse($events as $e)
                <div style="padding:.4rem 0;border-bottom:1px solid var(--line-2)"><span class="badge {{ $e->class }}">{{ $e->label }}</span> <span class="small muted">{{ $e->created_at?->translatedFormat('d M, H:i') }} · {{ $e->ip }}</span></div>
            @empty
                <p class="muted" style="margin:0">Belum ada catatan.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
