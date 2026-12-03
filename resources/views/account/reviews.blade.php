@extends('layouts.account')
@section('title', 'Ulasan Saya')

@section('account')
<h1 class="page-title">Ulasan saya</h1>

<h3>Menunggu ulasan</h3>
@if($pending->isEmpty())
    <div class="empty" style="margin-bottom:1.6rem">Tidak ada produk yang menunggu ulasan.</div>
@else
    <div style="margin-bottom:1.6rem">
        @foreach($pending as $row)
            <section class="panel order-card">
                <div class="order-body" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap">
                    <div class="order-line" style="margin:0">
                        <div class="order-thumb">
                            @if($row->item->image_url)<img src="{{ $row->item->image_url }}" alt="">@else<div class="ph ph-{{ $row->item->id % 4 }}"><x-icon name="package" :size="20" /></div>@endif
                        </div>
                        <div>
                            <b style="color:var(--ink)">{{ $row->item->product_name }}</b>
                            <div class="small muted">Pesanan {{ $row->order->code }}</div>
                        </div>
                    </div>
                    <a class="btn sm" href="{{ route('orders.show', $row->order->code) }}"><x-icon name="star" :size="14" /> Tulis ulasan</a>
                </div>
            </section>
        @endforeach
    </div>
@endif

<h3>Ulasan yang sudah ditulis</h3>
@if($written->isEmpty())
    <div class="empty">Anda belum menulis ulasan.</div>
@else
    <div class="panel review-list">
        @foreach($written as $r)
            <div class="review">
                <div style="flex:1">
                    @if($r->product)
                        <a href="{{ route('product.show', $r->product->slug) }}" style="font-weight:600;color:var(--ink);text-decoration:none">{{ $r->product->name }}</a>
                    @endif
                    <span class="muted small"> · {{ $r->created_at->diffForHumans() }}</span><br>
                    <x-stars :value="$r->rating" :size="14" />
                    @if($r->comment)<p>{{ $r->comment }}</p>@endif
                    <x-review-photos :review="$r" />
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
