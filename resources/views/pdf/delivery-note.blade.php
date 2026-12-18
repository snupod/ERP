@extends('pdf.layout')

@section('content')
    <table class="meta">
        <tr>
            <td class="label">Pelanggan</td>
            <td>: {{ $document->salesOrder->customer->name }}</td>
        </tr>
        <tr>
            <td class="label">Referensi SO</td>
            <td>: {{ $document->salesOrder->code }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Kirim</td>
            <td>: {{ $document->shipped_at->format('d-m-Y') }}</td>
        </tr>
        @if ($document->courier)
            <tr>
                <td class="label">Kurir</td>
                <td>: {{ $document->courier }}@if($document->tracking_number) — {{ $document->tracking_number }}@endif</td>
            </tr>
        @endif
    </table>

    <table class="items">
        <tr>
            <th style="width: 30px;">No</th>
            <th>Produk</th>
            <th class="right" style="width: 80px;">Qty</th>
            <th style="width: 70px;">Satuan</th>
        </tr>
        @php
            $items = $document->picking?->items ?? $document->salesOrder->items;
        @endphp
        @foreach ($items as $i => $item)
            @php
                $product = $item->product;
                $qty = $item->picked_qty > 0 ? $item->picked_qty : $item->qty;
            @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $product->name }} <span style="color:#9ca3af;">({{ $product->sku }})</span></td>
                <td class="right">{{ number_format((float) $qty, 2, ',', '.') }}</td>
                <td>{{ $product->unit?->code ?? '-' }}</td>
            </tr>
        @endforeach
    </table>

    @if ($document->notes)
        <div class="notes"><b>Catatan:</b> {{ $document->notes }}</div>
    @endif

    <div style="margin-top: 40px; width: 100%;">
        <table style="width: 100%;">
            <tr>
                <td style="text-align: center; width: 50%;">Penerima</td>
                <td style="text-align: center; width: 50%;">Pengirim</td>
            </tr>
            <tr>
                <td style="text-align: center;">&nbsp;<br>&nbsp;<br>&nbsp;</td>
                <td style="text-align: center;"></td>
            </tr>
            <tr>
                <td style="text-align: center; border-top: 1px solid #9ca3af;">(_____________________)</td>
                <td style="text-align: center; border-top: 1px solid #9ca3af;">(_____________________)</td>
            </tr>
        </table>
    </div>
@endsection()
