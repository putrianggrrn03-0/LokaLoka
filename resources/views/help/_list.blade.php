<div class="chips" style="margin-bottom:1rem">
    <a class="chip {{ $tab === 'saya' ? 'active' : '' }}" href="{{ route('help.index') }}">Laporan saya @if($mineCount)({{ $mineCount }})@endif</a>
    <a class="chip {{ $tab === 'terkait' ? 'active' : '' }}" href="{{ route('help.index', ['tab' => 'terkait']) }}">Keluhan untuk saya @if($involvedCount)({{ $involvedCount }})@endif</a>
</div>
@if($tab === 'terkait')
    <div class="notice" style="margin-bottom:1rem"><x-icon name="shield" :size="18" /><span>Daftar ini berisi keluhan yang diteruskan admin Lokaloka kepada Anda. Tanggapi agar kendala cepat selesai.</span></div>
@endif
@if($tickets->isEmpty())
    <div class="empty">{{ $tab === 'saya' ? 'Belum ada laporan. Ada kendala pesanan, pengiriman, pembayaran, atau sistem? Laporkan dan admin akan membantu.' : 'Tidak ada keluhan yang diteruskan kepada Anda.' }}</div>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tiket</th><th>Kategori</th><th>Status</th><th>Aktivitas</th><th></th></tr></thead>
            <tbody>
            @foreach($tickets as $t)
                <tr>
                    <td><b style="color:var(--ink)">{{ $t->subject }}</b><br><span class="muted small">{{ $t->code }}@if($t->order) · {{ $t->order->code }}@endif</span></td>
                    <td class="small">{{ $t->category_label }}</td>
                    <td><span class="badge {{ $t->status_class }}">{{ $t->status_label }}</span></td>
                    <td class="small">{{ $t->last_activity_at?->diffForHumans() }}</td>
                    <td><a class="btn outline sm" href="{{ route('help.show', $t->code) }}">Buka</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $tickets->links() }}
@endif
