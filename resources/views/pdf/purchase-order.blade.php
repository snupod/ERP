@extends('pdf.layout')

@section('content')
    <table class="meta">
        <tr>
            <td class="label">Pemasok</td>
            <td>: {{ $document->supplier->name }}</td>
        </tr>
        <tr>
            <td class="label">Gudang Tujuan</td>
            <td>: {{ $document->warehouse->name }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal PO</td>
            <td>: {{ $document->order_date->format('d-m-Y') }}</td>
        </tr>
        @if ($document->expected_date)
            <tr>
                <td class="label">Perkiraan Terima</td>
                <td>: {{ $document->expected_date->format('d-m-Y') }}</td>
            </tr>
        @endif
    </table>

    <table class="items">
        <tr>
            <th style="width: 30px;">No</th>
            <th>Produk</th>
            <th class="right" style="width: 60px;">Qty</th>
            <th style="width: 60px;">Satuan</th>
            <th class="right" style="width: 90px;">Harga</th>
            <th class="right" style="width: 70px;">Diskon</th>
            <th class="right" style="width: 100px;">Subtotal</th>
        </tr>
        @foreach ($document->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $item->product->name }} <span style="color:#9ca3af;">({{ $item->product->sku }})</span></td>
                <td class="right">{{ number_format((float) $item->qty, 2, ',', '.') }}</td>
                <td>{{ $item->uom?->code ?? $item->product->unit?->code ?? '-' }}</td>
                <td class="right">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format((float) $item->discount, 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="right">Rp {{ number_format((float) $document->subtotal, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Diskon</td>
            <td class="right">- Rp {{ number_format((float) $document->discount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>PPN {{ \App\Models\Setting::get('default_tax_rate', '11') }}%</td>
            <td class="right">Rp {{ number_format((float) $document->tax, 0, ',', '.') }}</td>
        </tr>
        <tr class="grand">
            <td>TOTAL</td>
            <td class="right">Rp {{ number_format((float) $document->total, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if ($document->notes)
        <div class="notes"><b>Catatan:</b> {{ $document->notes }}</div>
    @endif
@endsection()
