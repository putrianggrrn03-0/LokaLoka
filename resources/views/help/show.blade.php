@extends(auth()->user()->role === 'buyer' ? 'layouts.account' : 'layouts.panel')
@section('title', 'Tiket '.$ticket->code)

@section('account')
<x-back :href="route('help.index')" label="Pusat bantuan" />
@include('help._thread')
@endsection

@section('panel')
<x-back :href="route('help.index')" label="Pusat bantuan" />
@include('help._thread')
@endsection
