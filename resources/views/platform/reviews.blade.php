@extends('layouts.app')
@section('title', 'Ulasan Lokaloka')

@section('content')
<div class="container page-pad" style="max-width:920px">
    <x-back :href="route('home')" />
    <div class="main-head" style="margin-top:.8rem">
        <div>
            <span class="eyebrow">Kata komunitas</span>
            <h1 style="margin:0">Ulasan tentang Lokaloka</h1>
            <p class="muted" style="margin:.3rem 0 0">Pengalaman pembeli dan mitra memakai platform ini.</p>
        </div>
    </div>

    <div class="pr-top">
        <section class="panel pr-score">
            <div class="pr-avg">{{ $count ? number_format($avg, 1, ',', '') : '–' }}</div>
            <x-stars :value="$avg" :size="20" />
            <div class="muted small" style="margin-top:.3rem">{{ $count }} ulasan</div>
            <div class="pr-bars">
                @foreach($dist as $star => $n)
                    <div class="pr-bar"><span>{{ $star }}</span><i><b style="width:{{ $count ? round($n / $count * 100) : 0 }}%"></b></i><em>{{ $n }}</em></div>
                @endforeach
            </div>
        </section>

        <section class="panel">
            @auth
                @if($canWrite)
                    <h3 style="margin:0 0 .2rem">{{ $mine ? 'Ulasan Anda' : 'Bagikan pengalaman Anda' }}</h3>
                    <p class="muted small" style="margin:0 0 .9rem">Ceritakan apa yang sudah baik dan apa yang bisa kami perbaiki. Tautan dan email tidak diperbolehkan.</p>
                    <form method="POST" action="{{ route('platform.reviews.store') }}">
                        @csrf
                        <div class="rate-pick" role="radiogroup" aria-label="Rating">
                            @for($i = 5; $i >= 1; $i--)
                                <label><input type="radio" name="rating" value="{{ $i }}" @checked((int) old('rating', $mine?->rating ?? 5) === $i) required><span>{{ $i }} <x-icon name="star" :size="13" /></span></label>
                            @endfor
                        </div>
                        @error('rating')<div class="notice bad" style="margin-bottom:.6rem">{{ $message }}</div>@enderror
                        <div class="field">
                            <label for="comment" class="sr-only">Ulasan</label>
                            <textarea id="comment" name="comment" rows="4" maxlength="600" required placeholder="Mis. Belanjanya mudah, pesanan sampai cepat, penjualnya ramah…">{{ old('comment', $mine?->comment) }}</textarea>
                            @error('comment')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <div class="actions">
                            <button class="btn" type="submit">{{ $mine ? 'Perbarui ulasan' : 'Kirim ulasan' }}</button>
                        </div>
                    </form>
                    @if($mine)
                        <form method="POST" action="{{ route('platform.reviews.destroy') }}" onsubmit="return confirm('Hapus ulasan Anda?')" style="margin-top:.6rem">
                            @csrf @method('DELETE')
                            <button class="btn outline sm" type="submit">Hapus ulasan</button>
                        </form>
                        @if($mine->status === 'hidden')<div class="notice bad" style="margin-top:.8rem">Ulasan Anda sedang disembunyikan oleh admin karena tidak sesuai ketentuan.</div>@endif
                    @endif
                @else
                    <h3 style="margin:0 0 .3rem">Ulasan pengguna</h3>
                    <p class="muted small" style="margin:0">Admin dapat memoderasi ulasan di menu <a href="{{ route('admin.platform-reviews.index') }}">Ulasan platform</a>.</p>
                @endif
            @else
                <h3 style="margin:0 0 .3rem">Ingin ikut menulis?</h3>
                <p class="muted small" style="margin:0 0 .9rem">Masuk dengan akun Anda untuk memberi ulasan tentang Lokaloka.</p>
                <a class="btn" href="{{ route('login') }}">Masuk untuk menulis ulasan</a>
            @endauth
        </section>
    </div>

    @if($reviews->isEmpty())
        <div class="empty">Belum ada ulasan. Jadilah yang pertama!</div>
    @else
        <div class="pr-list">
            @foreach($reviews as $r)
                <article class="panel pr-item">
                    <header>
                        <x-avatar :src="$r->user->avatar_url" :name="$r->user->name" :size="40" />
                        <div>
                            <b>{{ $r->user->name }}</b> <span class="badge pending" style="font-size:.66rem">{{ $r->role_label }}</span>
                            @if($r->is_featured)<span class="badge approved" style="font-size:.66rem">Pilihan</span>@endif
                            <div class="muted small">{{ $r->created_at->translatedFormat('d M Y') }}</div>
                        </div>
                        <span style="margin-left:auto"><x-stars :value="$r->rating" /></span>
                    </header>
                    <p>{{ $r->comment }}</p>
                    @if($r->reply)
                        <div class="pr-reply"><b>Tanggapan Lokaloka</b><span>{{ $r->reply }}</span></div>
                    @endif
                </article>
            @endforeach
        </div>
        {{ $reviews->links() }}
    @endif
</div>
@endsection
