@extends('layouts.account')
@section('title', 'Alamat')

@section('account')
<div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.2rem">
    <h1 class="page-title" style="margin:0">Alamat pengiriman</h1>
    <a class="btn" href="{{ route('addresses.create') }}"><x-icon name="plus" :size="16" /> Tambah alamat</a>
</div>

@if($addresses->isEmpty())
    <div class="empty">
        <x-icon name="pin" :size="40" />
        <p style="margin:.8rem 0 0">Belum ada alamat tersimpan.</p>
    </div>
@else
    @foreach($addresses as $a)
        <section class="panel addr-card">
            <div>
                <b style="color:var(--ink)">{{ $a->label }}</b>
                @if($a->is_default)<span class="badge approved" style="margin-left:.4rem">Utama</span>@endif
                <p style="margin:.4rem 0 0">{{ $a->recipient_name }} · {{ $a->phone }}<br>
                    <span class="muted">{{ $a->one_line }}</span></p>
            </div>
            <div class="actions">
                @unless($a->is_default)
                    <form method="POST" action="{{ route('addresses.default', $a->id) }}">@csrf
                        <button class="btn outline sm" type="submit">Jadikan utama</button>
                    </form>
                @endunless
                <a class="btn outline sm" href="{{ route('addresses.edit', $a->id) }}"><x-icon name="edit" :size="14" /> Ubah</a>
                <form method="POST" action="{{ route('addresses.destroy', $a->id) }}" onsubmit="return confirm('Hapus alamat ini?')">
                    @csrf @method('DELETE')
                    <button class="btn danger sm" type="submit">Hapus</button>
                </form>
            </div>
        </section>
    @endforeach
@endif
@endsection
