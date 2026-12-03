{{-- Pelacakan paket. Variabel: $shipment (dengan events). Dipakai pembeli, penjual, admin. --}}
@if($shipment)
    <section class="panel" style="margin-bottom:1.2rem">
        <div class="section-head" style="margin-bottom:.8rem">
            <h3 style="margin:0"><x-icon name="truck" :size="18" /> Pelacakan paket</h3>
            <span class="badge {{ $shipment->status_class }}">{{ $shipment->status_label }}</span>
        </div>
        <dl class="kv">
            <dt>Kurir</dt><dd>{{ $shipment->courier_name }}@if($shipment->courier_partner_id) <span class="badge approved">Mitra Lokaloka</span>@endif</dd>
            <dt>No. resi</dt><dd><b style="font-family:ui-monospace,Menlo,Consolas,monospace">{{ $shipment->tracking_number }}</b></dd>
            @if($shipment->delivered_at)<dt>Tiba</dt><dd>{{ $shipment->delivered_at->translatedFormat('d M Y, H:i') }}</dd>@endif
        </dl>
        @if($shipment->events->isNotEmpty())
            <ol class="track-list">
                @foreach($shipment->events as $e)
                    <li class="{{ $loop->first ? 'now' : '' }}">
                        <b>{{ $e->label }}</b>@if($e->note) <span>· {{ $e->note }}</span>@endif
                        <small>{{ $e->created_at?->translatedFormat('d M Y, H:i') }}@if($e->location) · {{ $e->location }}@endif</small>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
@endif
