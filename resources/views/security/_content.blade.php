@php $me = $user; @endphp

@if(session('recovery_codes'))
    <section class="panel sec-card" style="border:2px solid var(--primary)">
        <h3>Simpan kode pemulihan Anda</h3>
        <p class="muted small" style="margin:0">Setiap kode hanya bisa dipakai sekali bila ponsel hilang. Simpan di tempat aman (pengelola kata sandi atau kertas). <b>Kode ini tidak akan ditampilkan lagi.</b></p>
        <div class="rec-codes">@foreach(session('recovery_codes') as $c)<span>{{ $c }}</span>@endforeach</div>
    </section>
@endif

<div class="sec-grid">
    <div>
        <section class="panel sec-card">
            <div class="section-head" style="margin-bottom:.8rem"><h3 style="margin:0">Verifikasi 2 langkah (2FA)</h3>
                <span class="sec-status {{ $me->hasTwoFactor() ? 'on' : 'off' }}">{{ $me->hasTwoFactor() ? 'Aktif' : 'Belum aktif' }}</span></div>
            <p class="muted small" style="margin-top:0">Walau kata sandi Anda dicuri lewat situs palsu (phishing), pelaku tetap tidak bisa masuk tanpa kode dari ponsel Anda.@if($required2fa) <b>Wajib untuk peran Anda.</b>@endif</p>

            @if($me->hasTwoFactor())
                <p class="small">Sisa kode pemulihan: <b>{{ $recoveryLeft }}</b></p>
                <form method="POST" action="{{ route('security.2fa.recovery') }}" style="margin-bottom:1rem">@csrf
                    <div class="field"><label for="rp">Kata sandi (untuk membuat kode pemulihan baru)</label><input id="rp" type="password" name="current_password" required autocomplete="current-password"></div>
                    <button class="btn outline sm" type="submit">Buat kode pemulihan baru</button>
                </form>
                @unless($required2fa)
                    <form method="POST" action="{{ route('security.2fa.disable') }}" onsubmit="return confirm('Nonaktifkan verifikasi 2 langkah? Akun Anda jadi kurang aman.')">@csrf
                        <div class="field"><label for="dp">Kata sandi (untuk menonaktifkan)</label><input id="dp" type="password" name="current_password" required autocomplete="current-password"></div>
                        <button class="btn danger sm" type="submit">Nonaktifkan 2FA</button>
                    </form>
                @endunless
            @elseif($pending)
                <ol class="small" style="padding-left:1.1rem;line-height:1.7">
                    <li>Pasang aplikasi authenticator (Google Authenticator, Microsoft Authenticator, Authy, dsb.).</li>
                    <li>Pilih "tambah akun" lalu <b>masukkan kunci manual</b> berikut (atau buka <a href="{{ $otpUri }}" style="color:var(--primary);font-weight:600">tautan otpauth</a> di ponsel Anda):</li>
                </ol>
                <div class="secret-box">{{ $secretSpaced }}</div>
                <form method="POST" action="{{ route('security.2fa.enable') }}">@csrf
                    <div class="field"><label for="code">3. Masukkan kode 6 digit dari aplikasi</label>
                        <input id="code" type="text" name="code" required inputmode="numeric" maxlength="10" autocomplete="one-time-code" style="letter-spacing:.2em;font-size:1.1rem;max-width:200px"></div>
                    <button class="btn" type="submit">Aktifkan 2FA</button>
                </form>
                <form method="POST" action="{{ route('security.2fa.cancel') }}" style="margin-top:.6rem">@csrf<button class="link-danger" type="submit">Batalkan</button></form>
            @else
                <form method="POST" action="{{ route('security.2fa.start') }}">@csrf<button class="btn" type="submit">Mulai aktifkan 2FA</button></form>
            @endif
        </section>

        <section class="panel sec-card">
            <h3>Perangkat &amp; sesi</h3>
            <p class="muted small" style="margin-top:0">Curiga akun dipakai orang lain, atau lupa keluar di komputer umum? Keluarkan semua perangkat lain. Perangkat ini tetap masuk.</p>
            <form method="POST" action="{{ route('security.logout-others') }}">@csrf
                <div class="field"><label for="lp">Kata sandi</label><input id="lp" type="password" name="current_password" required autocomplete="current-password"></div>
                <button class="btn dark sm" type="submit">Keluarkan semua perangkat lain</button>
            </form>
        </section>
    </div>

    <div>
        <section class="panel sec-card">
            <h3>Kode anti-phishing</h3>
            <p class="muted small" style="margin-top:0">Kode rahasia ini kami cantumkan di <b>setiap email resmi</b> Lokaloka untuk Anda. Email tanpa kode ini = palsu, jangan klik tautannya.</p>
            <p><span class="ap-code">{{ $me->antiphishing_code }}</span></p>
            <form method="POST" action="{{ route('security.phrase') }}">@csrf @method('PUT')
                <div class="field"><label for="apc">Ganti dengan kode pilihan Anda</label>
                    <input id="apc" type="text" name="antiphishing_code" value="{{ old('antiphishing_code') }}" minlength="4" maxlength="30" placeholder="Mis. Kopi Sidikalang 77"></div>
                <button class="btn outline sm" type="submit">Simpan kode</button>
                <button class="btn outline sm" type="submit" name="random" value="1" formnovalidate>Buat acak</button>
            </form>
        </section>

        <section class="panel sec-card">
            <div class="section-head" style="margin-bottom:.8rem"><h3 style="margin:0">Email</h3>
                <span class="sec-status {{ $me->hasVerifiedEmail() ? 'on' : 'off' }}">{{ $me->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum diverifikasi' }}</span></div>
            <p class="small" style="margin:0 0 .6rem">{{ $me->email }}</p>
            @unless($me->hasVerifiedEmail())
                <a class="btn outline sm" href="{{ route('verification.notice') }}">Verifikasi dengan kode 6 digit</a>
            @endunless
        </section>

        <section class="panel sec-card">
            <h3>Kenali penipuan</h3>
            <ul class="small" style="padding-left:1.1rem;line-height:1.7;margin:0">
                <li>Alamat resmi hanya <b>{{ parse_url(config('app.url'), PHP_URL_HOST) }}</b>. Periksa gembok HTTPS dan ejaan domain sebelum mengetik kata sandi.</li>
                <li>Lokaloka <b>tidak pernah</b> meminta kata sandi, kode OTP, atau kode pemulihan lewat email, chat, atau telepon.</li>
                <li>Bayar hanya lewat halaman pesanan di Lokaloka. Tolak ajakan "transfer langsung" atau pindah ke WhatsApp.</li>
                <li>Pembayaran online selalu membuka halaman <b>midtrans.com</b>. Curigai tautan bayar di domain lain.</li>
                <li>Tautan dan email di deskripsi, ulasan, dan pesan sengaja diblokir oleh sistem.</li>
            </ul>
        </section>
    </div>
</div>

<section class="panel">
    <h3>Riwayat keamanan terakhir</h3>
    @if($events->isEmpty())
        <p class="muted" style="margin:0">Belum ada catatan.</p>
    @else
        <div class="table-wrap" style="border:0">
            <table>
                <thead><tr><th>Waktu</th><th>Kejadian</th><th>IP</th><th>Perangkat</th></tr></thead>
                <tbody>
                @foreach($events as $e)
                    <tr>
                        <td class="small">{{ $e->created_at?->translatedFormat('d M Y, H:i') }}</td>
                        <td><span class="badge {{ $e->class }}">{{ $e->label }}</span>@if($e->detail)<br><span class="muted small">{{ $e->detail }}</span>@endif</td>
                        <td class="small">{{ $e->ip }}</td>
                        <td class="small muted">{{ \Illuminate\Support\Str::limit($e->user_agent, 48) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p class="muted small" style="margin:.8rem 0 0">Ada kejadian yang tidak Anda kenali? Segera ganti kata sandi lalu keluarkan semua perangkat lain.</p>
    @endif
</section>
