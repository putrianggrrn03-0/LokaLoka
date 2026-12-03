@extends(auth()->user()->role === 'buyer' ? 'layouts.account' : 'layouts.panel')
@section('title', 'Pusat bantuan')

@section('account')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;margin-bottom:1rem">
    <h1 class="page-title" style="margin:0">Pusat bantuan</h1>
    <a class="btn" href="{{ route('help.create') }}"><x-icon name="plus" :size="16" /> Laporkan kendala</a>
</div>
@include('help._list')
@endsection

@section('panel')
<div class="main-head"><div><span class="eyebrow">Layanan pelanggan</span><h1>Pusat bantuan</h1></div>
    <a class="btn" href="{{ route('help.create') }}"><x-icon name="plus" :size="16" /> Laporkan kendala</a></div>
@include('help._list')
@endsection
