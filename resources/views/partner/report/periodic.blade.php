@extends('layouts.panel')
@section('title', 'Laporan & pendapatan')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">{{ $partner->type_label }}</span><h1>Laporan &amp; pendapatan per periode</h1></div>
    @if($partner->type === 'seller')<a class="btn outline sm" href="{{ route('partner.report') }}">Laporan penjualan</a>@endif
</div>
@include('reports._periodic', ['route' => 'partner.report.periodic'])
@endsection
