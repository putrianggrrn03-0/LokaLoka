@extends(auth()->user()->role === 'buyer' ? 'layouts.app' : 'layouts.panel')
@section('title', 'Notifikasi')

@php
    $isBuyerView = auth()->user()->role === 'buyer';
@endphp

@section('content')
<div class="container" style="padding:1.5rem 0 3rem;max-width:820px">
    @include('notifications._list')
</div>
@endsection

@section('panel')
    @include('notifications._list')
@endsection
