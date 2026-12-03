@extends('layouts.panel')
@section('title', $buyer->name)

@section('panel')
<x-back :href="route('admin.buyers.index')" label="Kembali ke daftar pembeli" />

<div class="main-head">
    <div style="display:flex;gap:1rem;align-items:center">
        <x-avatar :src="$buyer->avatar_url" :name="$buyer->name" :size="64" />
        <div>
            <span class="eyebrow">Pembeli</span>
            <h1 style="margin:0">{{ $buyer->name }}</h1>
            <span class="muted small">{{ $buyer->email }}</span>
        </div>
    </div>
    <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
        <a class="btn outline sm" href="{{ route('admin.users.show', $buyer->id) }}"><x-icon name="shield" :size="15" /> Data lengkap & kendala</a>
        <span class="badge {{ $buyer->is_active ? 'approved' : 'rejected' }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $buyer->is_active ? 'Aktif' : 'Dinonaktifkan' }}</span>
    </div>
</div>

@if(session('temp_password'))
    <div class="notice ok" style="margin-bottom:1.2rem">
        <x-icon name="check" :size="18" />
        <span><b>Kata sandi sementara:</b> <code class="code-box">{{ session('temp_password') }}</code> Sampaikan ke pembeli dan minta segera menggantinya. Kode ini hanya tampil sekarang.</span>
    </div>
@endif

@if(! $buyer->is_active)
    <div class="notice bad" style="margin-bottom:1.2rem">
        <x-icon name="shield" :size="18" />
        <span><b>Akun dinonaktifkan.</b> {{ $buyer->suspended_reason }}</span>
    </div>
@endif

<div class="stat-grid" style="grid-template-columns:repeat(5,1fr)">
    <div class="panel stat"><span class="ico"><x-icon name="receipt" :size="20" /></span><div><b>{{ $ordersCount }}</b><span>Pesanan</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="20" /></span><div><b style="font-size:1.05rem">@rp($spent)</b><span>Total belanja</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="star" :size="20" /></span><div><b>{{ $reviewsCount }}</b><span>Ulasan</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="heart" :size="20" /></span><div><b>{{ $wishCount }}</b><span>Wishlist</span></div></div>
    <div class="panel stat"><span class="ico"><x-icon name="cart" :size="20" /></span><div><b>{{ $cartCount }}</b><span>Di keranjang</span></div></div>
</div>

<div class="two-col">
    <div>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Profil</h3>
            <dl class="kv">
                <dt>Nama</dt><dd>{{ $buyer->name }}</dd>
                <dt>Email</dt><dd>{{ $buyer->email }}</dd>
                <dt>Telepon</dt><dd>{{ $buyer->phone ?: '-' }}</dd>
                <dt>Kota</dt><dd>{{ $buyer->city ?: '-' }}</dd>
                <dt>Terdaftar</dt><dd>{{ $buyer->created_at->translatedFormat('d M Y, H:i') }}</dd>
                <dt>Terakhir masuk</dt><dd>{{ $buyer->last_login_at ? $buyer->last_login_at->translatedFormat('d M Y, H:i') : 'Belum pernah' }}</dd>
            </dl>
        </section>

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Alamat tersimpan ({{ $addresses->count() }})</h3>
            @forelse($addresses as $a)
                <div class="mini-row" style="cursor:default">
                    <div><b>{{ $a->label }} @if($a->is_default)<span class="badge approved" style="margin-left:.3rem">Utama</span>@endif</b>
                        <span>{{ $a->recipient_name }} · {{ $a->phone }}<br>{{ $a->one_line }}</span></div>
                </div>
            @empty
                <p class="muted" style="margin:0">Belum ada alamat.</p>
            @endforelse
        </section>

        <section class="panel">
            <h3>Pesanan terakhir</h3>
            @if($orders->isEmpty())
                <p class="muted" style="margin:0">Belum pernah memesan.</p>
            @else
                <div class="table-wrap" style="border:0">
                    <table>
                        <thead><tr><th>Pesanan</th><th>Toko</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach($orders as $o)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $o->code) }}" style="font-weight:600;color:var(--primary)">{{ $o->code }}</a><br><span class="muted small">{{ $o->created_at->translatedFormat('d M Y') }}</span></td>
                                <td>{{ $o->shop->name }}</td>
                                <td>@rp($o->total)</td>
                                <td><span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <div>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Tindakan akun</h3>
            @if($buyer->is_active)
                <form method="POST" action="{{ route('admin.buyers.suspend', $buyer->id) }}" onsubmit="return confirm('Nonaktifkan akun pembeli ini? Ia akan langsung keluar dan tidak bisa masuk lagi.')">
                    @csrf
                    <div class="field">
                        <label for="reason">Alasan menonaktifkan</label>
                        <input id="reason" type="text" name="reason" required maxlength="300" placeholder="Mis. terindikasi penipuan">
                    </div>
                    <button class="btn danger block" type="submit"><x-icon name="shield" :size="16" /> Nonaktifkan akun</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.buyers.activate', $buyer->id) }}">
                    @csrf
                    <button class="btn block" type="submit"><x-icon name="check" :size="16" /> Aktifkan kembali</button>
                </form>
            @endif

            <hr class="divider">
            <form method="POST" action="{{ route('admin.buyers.password', $buyer->id) }}" onsubmit="return confirm('Buat kata sandi sementara baru? Kata sandi lama langsung tidak berlaku.')">
                @csrf
                <button class="btn outline block" type="submit"><x-icon name="settings" :size="16" /> Reset kata sandi</button>
                <p class="muted small" style="margin:.6rem 0 0">Membuat kata sandi sementara yang ditampilkan sekali. Sampaikan ke pembeli lewat saluran yang aman.</p>
            </form>
            @if($buyer->hasTwoFactor())
                <hr class="divider">
                <form method="POST" action="{{ route('admin.users.reset2fa', $buyer->id) }}" onsubmit="return confirm('Reset verifikasi 2 langkah pengguna ini? Semua sesinya dikeluarkan.')">@csrf
                    <button class="btn outline block" type="submit"><x-icon name="shield" :size="16" /> Reset 2FA</button>
                    <p class="muted small" style="margin:.6rem 0 0">Untuk pengguna yang kehilangan ponsel dan kode pemulihan. Akan diminta konfirmasi kata sandi Anda.</p>
                </form>
            @endif        </section>

        <section class="panel">
            <h3>Ulasan terakhir</h3>
            @forelse($reviews as $r)
                <div class="mini-row" style="cursor:default">
                    <div><x-stars :value="$r->rating" :size="13" /><span>{{ $r->product?->name ?? 'Produk dihapus' }}@if($r->comment) · “{{ \Illuminate\Support\Str::limit($r->comment, 60) }}”@endif</span></div>
                </div>
            @empty
                <p class="muted" style="margin:0">Belum menulis ulasan.</p>
            @endforelse
        </section>

        @if($logs->isNotEmpty())
            <section class="panel" style="margin-top:1.2rem">
                <h3>Riwayat tindakan admin</h3>
                <ul class="log-list">
                    @foreach($logs as $l)
                        <li><b>{{ $l->admin?->name ?? 'Admin' }}</b> {{ $l->description }}<small>{{ $l->created_at->translatedFormat('d M Y, H:i') }}</small></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</div>
@endsection
