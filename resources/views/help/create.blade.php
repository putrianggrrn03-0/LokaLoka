@extends(auth()->user()->role === 'buyer' ? 'layouts.account' : 'layouts.panel')
@section('title', 'Laporkan kendala')

@section('account')
<x-back :href="route('help.index')" label="Pusat bantuan" />
<h1 class="page-title">Laporkan kendala</h1>
@include('help._form')
@endsection

@section('panel')
<x-back :href="route('help.index')" label="Pusat bantuan" />
<div class="main-head"><div><span class="eyebrow">Layanan pelanggan</span><h1>Laporkan kendala</h1></div></div>
@include('help._form')
@endsection
