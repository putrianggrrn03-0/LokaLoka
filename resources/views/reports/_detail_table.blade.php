@if(empty($items))
    <p class="muted" style="margin:0">{{ $empty }}</p>
@else
<div class="table-wrap"><table>
    <thead><tr><th>Hari, tanggal &amp; jam</th><th>Kode / item</th><th>Pihak</th><th>Nilai</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach($items as $it)
        <tr>
            <td>{{ $it['at']->translatedFormat('l, d M Y') }} · {{ $it['at']->format('H:i:s') }}</td>
            <td>{{ $it['code'] }}</td>
            <td>{{ $it['who'] }}</td>
            <td>@if($it['amount'] !== null)@rp($it['amount'])@else - @endif</td>
            <td><span class="badge {{ $it['class'] }}">{{ $it['status'] }}</span></td>
            <td>@if($it['invoice'])<a class="btn outline sm" href="{{ route('invoice.show', $it['invoice']) }}" target="_blank" rel="noopener">Faktur</a>@endif</td>
        </tr>
    @endforeach
    </tbody>
</table></div>
@endif
