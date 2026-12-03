@extends('layouts.panel')
@section('title', 'Pendapatan per periode')

@section('panel')
<div class="main-head">
    <div><span class="eyebrow">Utama</span><h1>Pendapatan &amp; pesanan per periode</h1></div>
    <a class="btn outline sm" href="{{ route('admin.report') }}">Laporan platform</a>
</div>
@include('reports._periodic', ['route' => 'admin.report.periodic'])

@include('admin.report._full')
@endsection
