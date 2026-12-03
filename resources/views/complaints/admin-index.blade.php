@extends('layouts.panel')
@section('title', 'Komplain')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Transaksi</span><h1>Komplain pembeli</h1></div></div>

<div class="chips" style="margin-bottom:1rem">
    <a class="chip {{ ! $status ? 'active' : '' }}" href="{{ route('admin.complaints.index') }}">Semua</a>
    @foreach(\App\Models\Complaint::STATUS as $k => $l)
        <a class="chip {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.complaints.index', ['status' => $k]) }}">{{ $l[0] }} ({{ $counts[$k] ?? 0 }})</a>
    @endforeach
</div>

@if($complaints->isEmpty())
    <div class="empty">Tidak ada komplain pada filter ini.</div>
@else
    @foreach($complaints as $c)
        <a class="panel" href="{{ route('admin.complaints.show', $c->code) }}" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;margin-bottom:.8rem;text-decoration:none;color:inherit">
            <div><b style="color:var(--ink)">{{ $c->code }}</b> <span class="muted small">· pesanan {{ $c->order->code }} · {{ $c->user->name.' · '.$c->shop->name }}</span><br><span class="muted small">{{ $c->reason_label }} · {{ $c->created_at->translatedFormat('d M Y, H:i') }}</span></div>
            <span class="badge {{ $c->status_class }}">{{ $c->status_label }}</span>
        </a>
    @endforeach
    {{ $complaints->links() }}
@endif
@endsection
