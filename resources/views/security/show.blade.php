@extends(auth()->user()->isBuyer() ? 'layouts.account' : 'layouts.panel')
@section('title', 'Keamanan akun')

@section('account')
<h1 class="page-title">Keamanan akun</h1>
@include('security._content')
@endsection

@section('panel')
<div class="main-head"><div><span class="eyebrow">Pengaturan</span><h1>Keamanan akun</h1></div></div>
@include('security._content')
@endsection
