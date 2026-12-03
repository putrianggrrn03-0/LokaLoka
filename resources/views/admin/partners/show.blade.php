@extends('layouts.panel')
@section('title', $partner->business_name)

@section('panel')
<x-back :href="route('admin.partners.index')" label="Kembali ke daftar mitra" />

<div class="main-head">
    <div>
        <span class="eyebrow">{{ $partner->type_label }}</span>
        <h1>{{ $partner->business_name }}</h1>
        <span class="muted small">{{ $partner->city }}, {{ $partner->province }} · terdaftar {{ $partner->created_at->translatedFormat('d M Y') }}</span>
    </div>
    <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
        <a class="btn outline sm" href="{{ route('admin.users.show', $partner->user_id) }}"><x-icon name="shield" :size="15" /> Data lengkap & kendala</a>
        <span class="badge {{ $partner->status }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $partner->status_label }}</span>
    </div>
</div>

@if($partner->status === 'rejected')
    <div class="notice bad" style="margin-bottom:1.2rem"><x-icon name="x" :size="18" /><span><b>Ditolak.</b> {{ $partner->review_note }}</span></div>
@elseif($partner->status === 'suspended')
    <div class="notice bad" style="margin-bottom:1.2rem"><x-icon name="shield" :size="18" /><span><b>Ditangguhkan.</b> {{ $partner->review_note }} Toko dan produknya tidak tampil di katalog.</span></div>
@elseif($partner->status === 'pending')
    <div class="notice" style="margin-bottom:1.2rem"><x-icon name="clock" :size="18" /><span><b>Menunggu verifikasi.</b> Periksa data usaha di bawah, lalu setujui atau tolak dengan alasan.</span></div>
@endif

@if($shop)
    <div class="stat-grid">
        <div class="panel stat"><span class="ico"><x-icon name="package" :size="22" /></span><div><b>{{ $productsCount }}</b><span>Produk</span></div></div>
        <div class="panel stat"><span class="ico"><x-icon name="receipt" :size="22" /></span><div><b>{{ $ordersCount }}</b><span>Pesanan</span></div></div>
        <div class="panel stat"><span class="ico"><x-icon name="wallet" :size="22" /></span><div><b style="font-size:1.15rem">@rp($revenue)</b><span>Transaksi selesai</span></div></div>
        <div class="panel stat"><span class="ico"><x-icon name="star" :size="22" /></span><div><b>{{ $ratingCount ? number_format($rating, 1) : '-' }}</b><span>Rating ({{ $ratingCount }} ulasan)</span></div></div>
    </div>
@endif

<div class="two-col">
    <div>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Data usaha</h3>
            <dl class="kv">
                <dt>Nama usaha</dt><dd>{{ $partner->business_name }}</dd>
                <dt>Jenis mitra</dt><dd>{{ $partner->type_label }}</dd>
                <dt>Kontak usaha</dt><dd>{{ $partner->contact_phone }}</dd>
                <dt>Alamat</dt><dd>{{ $partner->address ?: '-' }}</dd>
                <dt>Kota / provinsi</dt><dd>{{ $partner->city }}, {{ $partner->province }}</dd>
                <dt>Deskripsi</dt><dd>{{ $partner->description ?: '-' }}</dd>
                <dt>Ditinjau</dt><dd>{{ $partner->reviewed_at ? $partner->reviewed_at->translatedFormat('d M Y, H:i') : 'Belum' }}</dd>
            </dl>
        </section>

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Pemilik akun</h3>
            <div style="display:flex;gap:.9rem;align-items:center;margin-bottom:1rem">
                <x-avatar :src="$partner->user->avatar_url" :name="$partner->user->name" :size="48" />
                <div><b style="color:var(--ink)">{{ $partner->user->name }}</b><br><span class="muted small">{{ $partner->user->email }}</span></div>
            </div>
            <dl class="kv">
                <dt>Telepon</dt><dd>{{ $partner->user->phone ?: '-' }}</dd>
                <dt>Terakhir masuk</dt><dd>{{ $partner->user->last_login_at ? $partner->user->last_login_at->translatedFormat('d M Y, H:i') : 'Belum pernah' }}</dd>
            </dl>
        </section>

        @if($shop)
            <section class="panel" style="margin-bottom:1.2rem">
                <div class="section-head" style="margin-bottom:1rem"><h3 style="margin:0">Toko</h3>
                    @if($partner->isApproved())<a class="link-more" href="{{ route('shop.show', $shop->slug) }}" target="_blank" rel="noopener">Lihat di etalase <x-icon name="external" :size="14" /></a>@endif</div>
                <dl class="kv">
                    <dt>Nama toko</dt><dd>{{ $shop->name }}</dd>
                    <dt>Tagline</dt><dd>{{ $shop->tagline ?: '-' }}</dd>
                    <dt>Logo / banner</dt><dd>{{ $shop->logo_path ? 'Ada' : 'Belum' }} / {{ $shop->banner_path ? 'Ada' : 'Belum' }}</dd>
                    <dt>Rekening</dt><dd>{{ $shop->hasBankInfo() ? $shop->bank_name.' · '.$shop->bank_account.' a.n. '.$shop->bank_holder : 'Belum diisi' }}</dd>
                    <dt>Ongkir</dt><dd>@rp($shop->shipping_cost)</dd>
                </dl>
            </section>

            <section class="panel">
                <h3>Pesanan terakhir</h3>
                @if($recentOrders->isEmpty())
                    <p class="muted" style="margin:0">Belum ada pesanan.</p>
                @else
                    <div class="table-wrap" style="border:0">
                        <table>
                            <thead><tr><th>Pesanan</th><th>Pembeli</th><th>Total</th><th>Status</th></tr></thead>
                            <tbody>
                            @foreach($recentOrders as $o)
                                <tr>
                                    <td><a href="{{ route('admin.orders.show', $o->code) }}" style="font-weight:600;color:var(--primary)">{{ $o->code }}</a></td>
                                    <td>{{ $o->user->name }}</td>
                                    <td>@rp($o->total)</td>
                                    <td><span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>

    <div>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Tindakan</h3>

            @if($partner->status === 'pending')
                <form method="POST" action="{{ route('admin.partners.approve', $partner->id) }}">@csrf
                    <button class="btn block" type="submit"><x-icon name="check" :size="16" /> Setujui mitra</button>
                </form>
                <hr class="divider">
                <form method="POST" action="{{ route('admin.partners.reject', $partner->id) }}">@csrf
                    <div class="field"><label for="rn">Alasan penolakan</label>
                        <input id="rn" type="text" name="review_note" required maxlength="500" placeholder="Data apa yang perlu diperbaiki?"></div>
                    <button class="btn danger block" type="submit">Tolak pendaftaran</button>
                </form>

            @elseif($partner->status === 'approved')
                <form method="POST" action="{{ route('admin.partners.suspend', $partner->id) }}" onsubmit="return confirm('Tangguhkan mitra ini? Toko dan produknya akan hilang dari katalog.')">@csrf
                    <div class="field"><label for="rn">Alasan penangguhan</label>
                        <input id="rn" type="text" name="review_note" required maxlength="500" placeholder="Mis. banyak keluhan pembeli"></div>
                    <button class="btn danger block" type="submit"><x-icon name="shield" :size="16" /> Tangguhkan mitra</button>
                </form>
                <p class="muted small" style="margin:.7rem 0 0">Pesanan yang sedang berjalan tidak otomatis dibatalkan. Tinjau lewat menu Pesanan bila perlu.</p>

            @elseif($partner->status === 'suspended')
                <form method="POST" action="{{ route('admin.partners.reactivate', $partner->id) }}">@csrf
                    <button class="btn block" type="submit"><x-icon name="check" :size="16" /> Aktifkan kembali</button>
                </form>
                <p class="muted small" style="margin:.7rem 0 0">Toko dan produk akan tampil lagi di katalog.</p>

            @else
                <form method="POST" action="{{ route('admin.partners.approve', $partner->id) }}">@csrf
                    <button class="btn block" type="submit"><x-icon name="check" :size="16" /> Setujui (tinjau ulang)</button>
                </form>
                <p class="muted small" style="margin:.7rem 0 0">Pendaftaran ini sebelumnya ditolak. Menyetujui akan mengaktifkan mitra.</p>
            @endif
            @if($partner->user->hasTwoFactor())
                <hr class="divider">
                <form method="POST" action="{{ route('admin.users.reset2fa', $partner->user->id) }}" onsubmit="return confirm('Reset verifikasi 2 langkah pengguna ini? Semua sesinya dikeluarkan.')">@csrf
                    <button class="btn outline block" type="submit"><x-icon name="shield" :size="16" /> Reset 2FA</button>
                    <p class="muted small" style="margin:.6rem 0 0">Untuk pengguna yang kehilangan ponsel dan kode pemulihan. Akan diminta konfirmasi kata sandi Anda.</p>
                </form>
            @endif        </section>

        @if($logs->isNotEmpty())
            <section class="panel">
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
