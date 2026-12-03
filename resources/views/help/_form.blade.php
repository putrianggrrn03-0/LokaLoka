<section class="panel" style="max-width:720px">
    <p class="muted" style="margin-top:0">Ceritakan kendalanya dengan jelas. Admin Lokaloka akan menangani, dan bila perlu menghubungi toko atau kurir yang bersangkutan.</p>
    <form method="POST" action="{{ route('help.store') }}">
        @csrf
        <div class="row">
            <div class="field"><label for="category">Jenis kendala</label>
                <select id="category" name="category" required>
                    @foreach($categories as $k => $l)<option value="{{ $k }}" @selected(old('category', request('kategori')) === $k)>{{ $l }}</option>@endforeach
                </select></div>
            @if($orders->isNotEmpty())
            <div class="field"><label for="order">Pesanan terkait (opsional)</label>
                <select id="order" name="order">
                    <option value="">Tidak terkait pesanan</option>
                    @foreach($orders as $o)<option value="{{ $o->code }}" @selected(old('order', $selectedOrder) === $o->code)>{{ $o->code }} · {{ $o->status_label }} · {{ $o->created_at->translatedFormat('d M') }}</option>@endforeach
                </select></div>
            @endif
        </div>
        <div class="field"><label for="subject">Judul singkat</label><input id="subject" type="text" name="subject" value="{{ old('subject') }}" required minlength="5" maxlength="150" placeholder="Mis. Paket belum sampai padahal status terkirim"></div>
        <div class="field"><label for="message">Ceritakan kendalanya</label><textarea id="message" name="message" required minlength="10" maxlength="3000" style="min-height:140px">{{ old('message') }}</textarea>
            <div class="hint">Jangan menulis kata sandi atau kode OTP. Tautan tidak diperbolehkan.</div></div>
        <button class="btn" type="submit">Kirim laporan</button>
    </form>
</section>
