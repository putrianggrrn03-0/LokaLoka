@extends('layouts.panel')
@section('title', 'Ubah kategori')

@section('panel')
<x-back :href="route('admin.categories.index')" label="Kembali ke kategori" />
<div class="main-head"><div><span class="eyebrow">Kategori</span><h1>Ubah {{ $category->name }}</h1></div></div>

<form class="panel" method="POST" action="{{ route('admin.categories.update', $category->id) }}" style="max-width:520px">
    @csrf @method('PUT')
    <div class="field"><label for="name">Nama</label><input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required maxlength="80"></div>
    <div class="field"><label for="description">Deskripsi</label><input id="description" type="text" name="description" value="{{ old('description', $category->description) }}" maxlength="200"></div>
    <button class="btn" type="submit">Simpan</button>
</form>
@endsection
