@extends('layouts.account')
@section('title', 'Ajukan Komplain')

@section('account')
<x-back :href="route('orders.show', $order->code)" label="Kembali ke pesanan" />
<h1 class="page-title" style="margin-top:.6rem">Ajukan komplain</h1>
<p class="muted">Pesanan <b>{{ $order->code }}</b> dari {{ $order->shop->name }}. Selama komplain berjalan, dana Anda tetap ditahan Lokaloka dan tidak diteruskan ke penjual.</p>

@if ($errors->any())
    <div class="flash error" style="margin-bottom:1rem"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<section class="panel">
    <form method="POST" action="{{ route('complaints.store', $order->code) }}" enctype="multipart/form-data">@csrf
        <div class="field"><label for="reason">Masalahnya apa?</label>
            <select id="reason" name="reason" required>
                <option value="">Pilih alasan</option>
                @foreach(\App\Models\Complaint::REASONS as $k => $l)<option value="{{ $k }}" @selected(old('reason') === $k)>{{ $l }}</option>@endforeach
            </select>
        </div>
        <div class="field"><label for="description">Ceritakan kejadiannya</label>
            <textarea id="description" name="description" rows="5" minlength="15" maxlength="2000" required placeholder="Contoh: kemasan penyok dan botol di dalamnya pecah saat paket dibuka.">{{ old('description') }}</textarea>
        </div>
        <div class="field"><label for="photo">Foto bukti (opsional, maks. 3 MB)</label>
            <input id="photo" type="file" name="photo" accept="image/*">
        </div>
        <div class="notice info" style="margin-bottom:1rem"><x-icon name="shield" :size="18" /><span>Penjual akan menanggapi. Jika tidak sepakat, admin Lokaloka yang memutuskan. Bila disetujui, pesanan dibatalkan dan dana dikembalikan ke Anda.</span></div>
        <button class="btn lg" type="submit">Kirim komplain</button>
    </form>
</section>
@endsection
