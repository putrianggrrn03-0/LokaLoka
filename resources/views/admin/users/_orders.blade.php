<div class="table-wrap" style="border:0"><table>
    <thead><tr><th>Pesanan</th><th>Tanggal</th><th>Total</th><th>Resi</th><th>Status</th></tr></thead>
    <tbody>@foreach($rows as $o)
        <tr>
            <td><a href="{{ route('admin.orders.show', $o->code) }}" style="color:var(--primary);font-weight:600">{{ $o->code }}</a></td>
            <td class="small">{{ $o->created_at->translatedFormat('d M Y') }}</td>
            <td>@rp($o->total)</td>
            <td class="small">{{ $o->tracking_number ?: '-' }}</td>
            <td><span class="badge {{ $o->status_class }}">{{ $o->status_label }}</span></td>
        </tr>
    @endforeach</tbody>
</table></div>
