<div class="main-head" style="margin-bottom:1rem">
    <div><span class="eyebrow">{{ $ticket->category_label }}</span><h1 style="font-size:1.5rem">{{ $ticket->subject }}</h1>
        <span class="muted small">{{ $ticket->code }} · dibuat {{ $ticket->created_at->translatedFormat('d M Y, H:i') }}@if($ticket->order) · pesanan {{ $ticket->order->code }}@endif</span></div>
    <span class="badge {{ $ticket->status_class }}" style="font-size:.85rem;padding:.4rem 1rem">{{ $ticket->status_label }}</span>
</div>

@if($side === 'other')
    <div class="notice" style="margin-bottom:1rem"><x-icon name="shield" :size="18" /><span>Admin Lokaloka meneruskan keluhan ini kepada Anda. Mohon tanggapi di bawah. Pelapor tidak melihat percakapan ini, hanya admin.</span></div>
@endif
@if($ticket->status === 'resolved' && $ticket->resolution_note)
    <div class="notice ok" style="margin-bottom:1rem"><x-icon name="check" :size="18" /><span><b>Diselesaikan:</b> {{ $ticket->resolution_note }}</span></div>
@endif

<div class="tk-thread">
    @foreach($messages as $m)
        <div class="tk-bubble {{ $m->is_staff ? 'staff' : '' }} {{ $m->user_id === auth()->id() ? 'mine' : '' }}">
            <x-avatar :src="$m->is_staff ? null : $m->user->avatar_url" :name="$m->is_staff ? 'Admin Lokaloka' : $m->user->display_name" :size="36" />
            <div class="tk-bd">
                <div class="tk-meta"><b>{{ $m->is_staff ? 'Admin Lokaloka' : $m->user->display_name }}</b>@if($m->is_staff)<span class="tk-role">Admin</span>@endif<small>{{ $m->created_at?->translatedFormat('d M Y, H:i') }}</small></div>
                <div class="tk-txt">{{ $m->body }}</div>
            </div>
        </div>
    @endforeach
</div>

@if($ticket->status !== 'closed')
    <section class="panel">
        <form method="POST" action="{{ route('help.reply', $ticket->code) }}">
            @csrf
            <div class="field"><label for="body">Balas</label><textarea id="body" name="body" required maxlength="3000" style="min-height:100px"></textarea></div>
            <div class="actions"><button class="btn" type="submit">Kirim balasan</button></div>
        </form>
        @if($side === 'reporter')
            <form method="POST" action="{{ route('help.close', $ticket->code) }}" style="margin-top:.8rem" onsubmit="return confirm('Tutup tiket ini? Anda masih bisa membuat laporan baru.')">@csrf
                <button class="link-danger" type="submit">Kendala sudah beres, tutup tiket</button></form>
        @endif
    </section>
@else
    <p class="muted">Tiket ini sudah ditutup.</p>
@endif
