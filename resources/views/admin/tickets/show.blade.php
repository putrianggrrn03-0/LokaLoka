@extends('layouts.panel')
@section('title', 'Tiket '.$ticket->code)

@section('panel')
<x-back :href="route('admin.tickets.index')" label="Semua tiket" />
<div class="main-head">
    <div><span class="eyebrow">{{ $ticket->category_label }} · {{ $ticket->code }}</span><h1 style="font-size:1.6rem">{{ $ticket->subject }}</h1>
        <span class="muted small">Dibuat {{ $ticket->created_at->translatedFormat('d M Y, H:i') }} · aktivitas terakhir {{ $ticket->last_activity_at?->diffForHumans() }}</span></div>
    <span class="badge {{ $ticket->status_class }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $ticket->status_label }}</span>
</div>

@if($ticket->status === 'resolved')
    <div class="notice ok" style="margin-bottom:1rem"><x-icon name="check" :size="18" /><span><b>Diselesaikan</b> {{ $ticket->resolved_at?->translatedFormat('d M Y, H:i') }}: {{ $ticket->resolution_note }}</span></div>
@endif

<div class="two-col">
    <div>
        {{-- Percakapan dengan pelapor --}}
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Percakapan dengan pelapor ({{ $ticket->user->name }})</h3>
            <div class="tk-thread">
                @foreach($reporterMsgs as $m)
                    <div class="tk-msg {{ $m->is_staff ? 'staff' : '' }}"><small>{{ $m->is_staff ? 'Admin · '.$m->user->name : $m->user->name }} · {{ $m->created_at?->translatedFormat('d M, H:i') }}</small>{{ $m->body }}</div>
                @endforeach
            </div>
            <form method="POST" action="{{ route('admin.tickets.reply', $ticket->code) }}">@csrf
                <input type="hidden" name="channel" value="reporter">
                <div class="field"><label for="rb">Balas pelapor</label><textarea id="rb" name="body" required maxlength="3000" style="min-height:90px"></textarea></div>
                <button class="btn" type="submit">Kirim ke pelapor</button>
            </form>
        </section>

        {{-- Pihak terkait --}}
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Pihak terkait @if($ticket->against)({{ $ticket->against->name }}, {{ $ticket->against->role }})@endif</h3>
            @if($ticket->against)
                <div class="tk-thread">
                    @forelse($otherMsgs as $m)
                        <div class="tk-msg {{ $m->is_staff ? 'staff' : '' }}"><small>{{ $m->is_staff ? 'Admin · '.$m->user->name : $m->user->name }} · {{ $m->created_at?->translatedFormat('d M, H:i') }}</small>{{ $m->body }}</div>
                    @empty
                        <p class="muted small">Belum ada percakapan.</p>
                    @endforelse
                </div>
                <form method="POST" action="{{ route('admin.tickets.reply', $ticket->code) }}">@csrf
                    <input type="hidden" name="channel" value="other">
                    <div class="field"><label for="ob">Pesan untuk {{ $ticket->against->name }}</label><textarea id="ob" name="body" required maxlength="3000" style="min-height:80px"></textarea></div>
                    <button class="btn outline" type="submit">Kirim ke pihak terkait</button>
                </form>
                <hr class="divider">
            @endif
            <h4 style="margin:.2rem 0 .6rem">{{ $ticket->against ? 'Teruskan ke pihak lain' : 'Teruskan keluhan ke pihak terkait' }}</h4>
            <form method="POST" action="{{ route('admin.tickets.forward', $ticket->code) }}">@csrf
                @if($parties->isNotEmpty())
                    <div class="field"><label for="tg">Pilih dari peserta pesanan</label>
                        <select id="tg" name="target_id"><option value="">-</option>
                            @foreach($parties as $p)<option value="{{ $p['user']->id }}">{{ $p['role'] }} · {{ $p['user']->name }}</option>@endforeach</select></div>
                @endif
                <div class="field"><label for="te">Atau email pengguna</label><input id="te" type="email" name="target_email" placeholder="email@contoh.com"></div>
                <div class="field"><label for="fb">Isi keluhan untuk mereka</label><textarea id="fb" name="body" required maxlength="3000" style="min-height:90px" placeholder="Jelaskan kendalanya dan apa yang perlu mereka lakukan."></textarea></div>
                <button class="btn" type="submit"><x-icon name="message" :size="16" /> Teruskan keluhan</button>
            </form>
        </section>

        {{-- Catatan internal --}}
        <section class="panel">
            <h3>Catatan internal <span class="muted small">(hanya admin)</span></h3>
            <div class="tk-thread">
                @foreach($internalMsgs as $m)<div class="tk-msg internal"><small>{{ $m->user->name }} · {{ $m->created_at?->translatedFormat('d M, H:i') }}</small>{{ $m->body }}</div>@endforeach
            </div>
            <form method="POST" action="{{ route('admin.tickets.reply', $ticket->code) }}">@csrf
                <input type="hidden" name="channel" value="internal">
                <div class="field"><textarea name="body" required maxlength="3000" style="min-height:70px" placeholder="Catatan untuk tim admin"></textarea></div>
                <button class="btn outline sm" type="submit">Simpan catatan</button>
            </form>
        </section>
    </div>

    <div>
        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Penanganan</h3>
            @if($ticket->assigned_to !== auth()->id())
                <form method="POST" action="{{ route('admin.tickets.assign', $ticket->code) }}" style="margin-bottom:.8rem">@csrf<button class="btn block" type="submit">Saya yang tangani</button></form>
            @endif
            <p class="small muted" style="margin:0 0 .8rem">Penangan: <b style="color:var(--ink)">{{ $ticket->assignee?->name ?? 'belum ada' }}</b></p>
            <form method="POST" action="{{ route('admin.tickets.update', $ticket->code) }}">@csrf
                <div class="field"><label for="st">Status</label><select id="st" name="status">@foreach(\App\Models\Ticket::STATUS as $k => [$l])<option value="{{ $k }}" @selected($ticket->status === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="field"><label for="pr">Prioritas</label><select id="pr" name="priority">@foreach(\App\Models\Ticket::PRIORITY as $k => $l)<option value="{{ $k }}" @selected($ticket->priority === $k)>{{ $l }}</option>@endforeach</select></div>
                <button class="btn outline block" type="submit">Simpan</button>
            </form>
        </section>

        @if($ticket->isOpen())
            <section class="panel" style="margin-bottom:1.2rem">
                <h3>Selesaikan kendala</h3>
                <form method="POST" action="{{ route('admin.tickets.resolve', $ticket->code) }}">@csrf
                    <div class="field"><textarea name="note" required minlength="5" maxlength="1000" style="min-height:90px" placeholder="Ringkasan penyelesaian (dikirim ke pelapor dan pihak terkait)"></textarea></div>
                    <button class="btn block" type="submit"><x-icon name="check" :size="16" /> Tandai selesai</button>
                </form>
            </section>
        @else
            <form method="POST" action="{{ route('admin.tickets.reopen', $ticket->code) }}" style="margin-bottom:1.2rem">@csrf<button class="btn outline block" type="submit">Buka kembali tiket</button></form>
        @endif

        <section class="panel" style="margin-bottom:1.2rem">
            <h3>Data terkait</h3>
            <dl class="kv">
                <dt>Pelapor</dt><dd><a href="{{ route('admin.users.show', $ticket->user->id) }}" style="color:var(--primary);font-weight:600">{{ $ticket->user->name }}</a><br><span class="muted small">{{ $ticket->user->email }} · {{ $ticket->user->phone ?: '-' }}</span></dd>
                @if($ticket->against)<dt>Pihak terkait</dt><dd><a href="{{ route('admin.users.show', $ticket->against->id) }}" style="color:var(--primary);font-weight:600">{{ $ticket->against->name }}</a></dd>@endif
                @if($ticket->order)
                    <dt>Pesanan</dt><dd><a href="{{ route('admin.orders.show', $ticket->order->code) }}" style="color:var(--primary);font-weight:600">{{ $ticket->order->code }}</a> <span class="badge {{ $ticket->order->status_class }}">{{ $ticket->order->status_label }}</span></dd>
                    <dt>Total</dt><dd>@rp($ticket->order->total)</dd>
                    @if($ticket->order->shipment)<dt>Resi</dt><dd>{{ $ticket->order->shipment->courier_name }} · {{ $ticket->order->shipment->tracking_number }}<br><span class="badge {{ $ticket->order->shipment->status_class }}">{{ $ticket->order->shipment->status_label }}</span></dd>@endif
                @endif
            </dl>
        </section>
    </div>
</div>
@endsection
