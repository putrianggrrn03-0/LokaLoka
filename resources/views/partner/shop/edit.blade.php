@extends('layouts.panel')
@section('title', 'Profil Toko')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Pengaturan</span><h1>Profil toko</h1></div>
    @if(auth()->user()->partner->isApproved())
        <a class="btn outline" href="{{ route('shop.show', $shop->slug) }}" target="_blank" rel="noopener"><x-icon name="external" :size="15" /> Lihat tampilan toko</a>
    @endif
</div>

<x-profile-score :score="$score" title="Kelengkapan profil toko" />

<form method="POST" action="{{ route('partner.shop.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')

    <section class="panel" style="margin-bottom:1.2rem">
        <h3>Tampilan toko</h3>

        <div class="shop-edit-banner">
            <div class="preview-banner">@if($shop->banner_url)<img src="{{ $shop->banner_url }}" alt="Banner toko">@endif</div>
            <x-avatar :src="$shop->logo_url" :name="$shop->name" :size="84" />
        </div>

        <div class="row">
            <div class="field">
                <label for="logo">Logo / foto profil toko</label>
                <input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
                <div class="hint">Persegi lebih baik. JPG, PNG, atau WebP, maksimal 2 MB.</div>
            </div>
            <div class="field">
                <label for="banner">Banner toko</label>
                <input id="banner" type="file" name="banner" accept="image/jpeg,image/png,image/webp">
                <div class="hint">Disarankan lebar. Maksimal 3 MB.</div>
            </div>
        </div>
    </section>

    <section class="panel" style="margin-bottom:1.2rem">
        <h3>Informasi toko</h3>
        <div class="field">
            <label for="name">Nama toko</label>
            <input id="name" type="text" name="name" value="{{ old('name', $shop->name) }}" required maxlength="150">
        </div>
        <div class="field">
            <label for="tagline">Tagline</label>
            <input id="tagline" type="text" name="tagline" value="{{ old('tagline', $shop->tagline) }}" maxlength="160" placeholder="Satu kalimat yang menggambarkan toko Anda">
        </div>
        <div class="field">
            <label for="description">Cerita &amp; deskripsi toko</label>
            <textarea id="description" name="description" maxlength="2000">{{ old('description', $shop->description) }}</textarea>
        </div>
        <div class="row">
            <div class="field">
                <label for="city">Kota / kabupaten</label>
                <input id="city" type="text" name="city" value="{{ old('city', $shop->city) }}" required>
            </div>
            <div class="field">
                <label for="address">Alamat toko / gudang (opsional)</label>
                <input id="address" type="text" name="address" value="{{ old('address', $shop->address) }}">
            </div>
        </div>
        <div class="row-3">
            <div class="field">
                <label for="opening_hours">Jam operasional</label>
                <input id="opening_hours" type="text" name="opening_hours" maxlength="120" value="{{ old('opening_hours', $shop->opening_hours) }}" placeholder="Senin–Sabtu 08.00–17.00">
                @error('opening_hours')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="whatsapp">WhatsApp toko</label>
                <input id="whatsapp" type="text" name="whatsapp" maxlength="20" value="{{ old('whatsapp', $shop->whatsapp) }}" placeholder="0812xxxxxxx">
                @error('whatsapp')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="instagram">Instagram (tanpa @)</label>
                <input id="instagram" type="text" name="instagram" maxlength="30" value="{{ old('instagram', $shop->instagram) }}" placeholder="namatoko">
                @error('instagram')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>
    </section>

    <section class="panel" style="margin-bottom:1.2rem">
        <h3>Pembayaran &amp; pengiriman</h3>
        <p class="muted small">Pembayaran pembeli diterima Lokaloka lebih dulu (dana ditahan sampai pesanan selesai), lalu saldo Anda dicairkan ke rekening ini. Rekening wajib diisi sebelum mencairkan saldo.</p>
        <div class="row-3">
            <div class="field">
                <label for="bank_name">Nama bank</label>
                <input id="bank_name" type="text" name="bank_name" value="{{ old('bank_name', $shop->bank_name) }}" placeholder="BCA, BRI, Mandiri, ...">
            </div>
            <div class="field">
                <label for="bank_account">Nomor rekening</label>
                <input id="bank_account" type="text" name="bank_account" value="{{ old('bank_account', $shop->bank_account) }}" inputmode="numeric">
            </div>
            <div class="field">
                <label for="bank_holder">Atas nama</label>
                <input id="bank_holder" type="text" name="bank_holder" value="{{ old('bank_holder', $shop->bank_holder) }}">
            </div>
        </div>
        <div class="field" style="max-width:420px">
            <label for="ship_mode">Cara menghitung ongkir</label>
            <select id="ship_mode" name="ship_mode">
                <option value="distance" @selected(old('ship_mode', $shop->ship_mode) === 'distance')>Otomatis berdasarkan jarak</option>
                <option value="flat" @selected(old('ship_mode', $shop->ship_mode) === 'flat')>Tarif tetap</option>
            </select>
        </div>
        <div class="row">
            <div class="field">
                <label for="ship_base">Tarif dasar (Rp)</label>
                <input id="ship_base" type="number" name="ship_base" min="0" value="{{ old('ship_base', $shop->ship_base) }}" placeholder="Bawaan platform: {{ number_format((int) config('lokaloka.shipping.base'), 0, ',', '.') }}">
            </div>
            <div class="field">
                <label for="ship_per_km">Tarif per km (Rp)</label>
                <input id="ship_per_km" type="number" name="ship_per_km" min="0" value="{{ old('ship_per_km', $shop->ship_per_km) }}" placeholder="Bawaan platform: {{ number_format((int) config('lokaloka.shipping.per_km'), 0, ',', '.') }}">
            </div>
        </div>
        <div class="field" style="max-width:420px">
            <label for="free_ship_min">Gratis ongkir untuk belanja di atas (Rp)</label>
            <input id="free_ship_min" type="number" name="free_ship_min" min="0" value="{{ old('free_ship_min', $shop->free_ship_min) }}" placeholder="Kosongkan bila tidak ada">
            <span class="muted small">Berlaku untuk layanan Hemat dan Reguler; ongkirnya Anda tanggung. Ongkir dihitung dari jarak, berat produk, dan layanan yang dipilih pembeli.</span>
        </div>
        <div class="field" style="max-width:280px">
            <label for="shipping_cost">Tarif tetap / cadangan (Rp)</label>
            <input id="shipping_cost" type="number" name="shipping_cost" value="{{ old('shipping_cost', $shop->shipping_cost) }}" min="0" required>
            <div class="hint">Dipakai bila memilih "Tarif tetap", atau bila lokasi tujuan tidak dikenali. Jarak dihitung dari kota toko ke kota alamat pembeli (perkiraan jarak jalan).</div>
        </div>
        <div class="field check" style="margin-top:.4rem">
            <input id="cod_enabled" type="checkbox" name="cod_enabled" value="1" @checked(old('cod_enabled', $shop->cod_enabled))>
            <label for="cod_enabled" style="margin:0;font-weight:400">Layani bayar di tempat (COD) — maks. Rp {{ number_format((int) config('lokaloka.payment.cod_max_amount'), 0, ',', '.') }} per pesanan</label>
        </div>
    </section>

    <button class="btn lg" type="submit">Simpan profil toko</button>
</form>
@endsection
