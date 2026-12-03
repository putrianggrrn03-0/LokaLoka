@extends(auth()->user()->role === 'buyer' ? 'layouts.account' : 'layouts.panel')
@section('title', 'Chat')

@section('account')
<h1 class="page-title">Chat</h1>
@include('chat._list')
@endsection

@section('panel')
<div class="main-head"><div><span class="eyebrow">{{ auth()->user()->isAdmin() ? 'Pemantauan' : 'Pesan' }}</span><h1>{{ auth()->user()->isAdmin() ? 'Semua percakapan' : 'Chat' }}</h1></div></div>
@include('chat._list')
@endsection
