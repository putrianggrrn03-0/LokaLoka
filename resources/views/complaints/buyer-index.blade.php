@extends('layouts.account')
@section('title', 'Komplain Saya')

@section('account')
<h1 class="page-title">Komplain saya</h1>
@if($complaints->isEmpty())
    <div class="empty">Belum ada komplain. Bila ada masalah dengan pesanan yang sudah tiba, buka pesanannya lalu pilih "Ajukan komplain".</div>
@else
    @foreach($complaints as $c)
        <a class="panel" href="{{ route('complaints.show', $c->code) }}" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;margin-bottom:.8rem;text-decoration:none;color:inherit">
            <div><b style="color:var(--ink)">{{ $c->code }}</b> <span class="muted small">· pesanan {{ $c->order->code }} · {{ $c->shop->name }}</span><br><span class="muted small">{{ $c->reason_label }} · {{ $c->created_at->translatedFormat('d M Y') }}</span></div>
            <span class="badge {{ $c->status_class }}">{{ $c->status_label }}</span>
        </a>
    @endforeach
    {{ $complaints->links() }}
@endif
@endsection
