@extends('layouts.panel')
@section('title', 'Ulasan')

@section('panel')
<div class="main-head">
    <div>
        <span class="eyebrow">Katalog</span>
        <h1>Ulasan</h1>
        <span class="muted small">{{ $total }} ulasan · rata-rata {{ $total ? number_format($avg, 1) : '-' }}</span>
    </div>
</div>

<form class="filter-row" method="GET" action="{{ route('admin.reviews.index') }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari isi ulasan, produk, atau pembeli…" aria-label="Cari ulasan">
    <select name="rating" aria-label="Rating">
        <option value="">Semua rating</option>
        @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected($rating === $i)>{{ $i }} bintang</option>@endfor
    </select>
    <button class="btn" type="submit"><x-icon name="search" :size="15" /> Cari</button>
</form>

@if($reviews->isEmpty())
    <div class="empty">Tidak ada ulasan.</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Ulasan</th><th>Produk</th><th>Pembeli</th><th>Tanggal</th><th></th></tr></thead>
            <tbody>
            @foreach($reviews as $r)
                <tr>
                    <td style="max-width:320px"><x-stars :value="$r->rating" :size="13" /><br>{{ $r->comment ?: '—' }}<x-review-photos :review="$r" /></td>
                    <td class="small">{{ $r->product?->name ?? 'Produk dihapus' }}</td>
                    <td class="small">{{ $r->user?->name ?? '-' }}</td>
                    <td class="small">{{ $r->created_at->translatedFormat('d M Y') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.reviews.destroy', $r->id) }}" onsubmit="return confirm('Hapus ulasan ini?')">@csrf @method('DELETE')
                            <button class="btn danger sm" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $reviews->links() }}
@endif
@endsection
