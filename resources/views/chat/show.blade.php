@extends($me->role === 'buyer' ? 'layouts.account' : 'layouts.panel')
@section('title', 'Chat')

@section('account')
<x-back :href="route('chat.index')" label="Semua chat" />
@include('chat._thread')
@endsection

@section('panel')
<x-back :href="route('chat.index')" label="Semua chat" />
@include('chat._thread')
@endsection
