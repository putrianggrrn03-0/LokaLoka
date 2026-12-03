@extends('layouts.app')

@section('content')
@php $me = auth()->user(); @endphp
<div class="container acc">
    <aside class="acc-side">
        <div class="acc-who">
            <x-avatar :src="$me->avatar_url" :name="$me->name" :size="48" />
            <div><b>{{ $me->name }}</b><span>{{ $me->email }}</span></div>
        </div>
        <a class="{{ request()->routeIs('account.index') ? 'active' : '' }}" href="{{ route('account.index') }}"><x-icon name="grid" :size="18" /> Ringkasan</a>
        <a class="{{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}"><x-icon name="receipt" :size="18" /> Pesanan saya</a>
        <a class="{{ request()->routeIs('complaints.*') ? 'active' : '' }}" href="{{ route('complaints.index') }}"><x-icon name="shield" :size="18" /> Komplain saya</a>
        <a class="{{ request()->routeIs('chat.*') ? 'active' : '' }}" href="{{ route('chat.index') }}"><x-icon name="message" :size="18" /> Chat @if(($cu = \App\Services\ChatService::unread($me)) > 0)<span class="count">{{ $cu }}</span>@endif</a>
        <a class="{{ request()->routeIs('platform.reviews') ? 'active' : '' }}" href="{{ route('platform.reviews') }}"><x-icon name="star" :size="18" /> Ulasan platform</a>
        <a class="{{ request()->routeIs('help.*') ? 'active' : '' }}" href="{{ route('help.index') }}"><x-icon name="shield" :size="18" /> Pusat bantuan</a>
        <a class="{{ request()->routeIs('wishlist.*') ? 'active' : '' }}" href="{{ route('wishlist.index') }}"><x-icon name="heart" :size="18" /> Wishlist</a>
        <a class="{{ request()->routeIs('account.reviews') ? 'active' : '' }}" href="{{ route('account.reviews') }}"><x-icon name="star" :size="18" /> Ulasan saya</a>
        <a class="{{ request()->routeIs('addresses.*') ? 'active' : '' }}" href="{{ route('addresses.index') }}"><x-icon name="pin" :size="18" /> Alamat</a>
        <a class="{{ request()->routeIs('account.profile', 'account.profile.update') ? 'active' : '' }}" href="{{ route('account.profile') }}"><x-icon name="settings" :size="18" /> Profil</a>
        <a class="{{ request()->routeIs('security.*') ? 'active' : '' }}" href="{{ route('security.show') }}"><x-icon name="shield" :size="18" /> Keamanan akun</a>
    </aside>
    <div>@yield('account')</div>
</div>
@endsection
