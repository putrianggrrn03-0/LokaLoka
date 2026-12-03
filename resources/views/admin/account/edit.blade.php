@extends('layouts.panel')
@section('title', 'Akun saya')

@section('panel')
<div class="main-head"><div><span class="eyebrow">Sistem</span><h1>Akun saya</h1></div></div>

<x-profile-score :score="$score" title="Kelengkapan & keamanan akun" />

<div class="two-col">
    <form class="panel" method="POST" action="{{ route('admin.account.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <h3>Profil</h3>
        <div class="upload-row">
            <x-avatar :src="$user->avatar_url" :name="$user->name" :size="64" />
            <div class="field" style="flex:1;margin:0"><label for="avatar">Foto profil</label><input id="avatar" type="file" name="avatar" accept="image/*"></div>
        </div>
        <div class="field"><label for="name">Nama</label><input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="120"></div>
        <div class="field"><label for="phone">Telepon</label><input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30"></div>
        <div class="field"><label>Email</label><input type="email" value="{{ $user->email }}" disabled></div>
        <button class="btn" type="submit">Simpan profil</button>
    </form>

    <form class="panel" method="POST" action="{{ route('admin.account.password') }}">
        @csrf @method('PUT')
        <h3>Ganti kata sandi</h3>
        <div class="field"><label for="current_password">Kata sandi saat ini</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="field"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
        <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
        <button class="btn" type="submit">Ganti kata sandi</button>
    </form>
</div>

<section class="panel" style="margin-top:1.2rem">
    <h3 style="margin-top:0">Aktivitas terakhir saya</h3>
    @if($activity->isEmpty())
        <p class="muted" style="margin:0">Belum ada aktivitas admin tercatat.</p>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Hari, tanggal &amp; jam</th><th>Aktivitas</th></tr></thead>
            <tbody>
            @foreach($activity as $a)
                <tr><td>{{ $a->created_at->translatedFormat('l, d M Y') }} · {{ $a->created_at->format('H:i:s') }}</td><td>{{ $a->description }}</td></tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    <p class="muted small" style="margin:.8rem 0 0">Terakhir masuk: {{ $user->last_login_at ? $user->last_login_at->translatedFormat('l, d M Y H:i') : '-' }}</p>
</section>
@endsection
