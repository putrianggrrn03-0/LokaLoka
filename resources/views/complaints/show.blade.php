@extends($viewer === 'buyer' ? 'layouts.account' : 'layouts.panel')
@section('title', 'Komplain '.$complaint->code)

@section('account')
    @include('complaints._body')
@endsection

@section('panel')
    @include('complaints._body')
@endsection
