@extends('pdf.layout')

@section('content')
    <table class="meta">
        <tr>
            <td class="label">Kepada</td>
            <td>: {{ $document->customer->name }}</td>
        </tr>
        <tr>
            <td class="label">Alamat</td>
            <td>: {{ $document->customer->address ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Invoice</td>
            <td>: {{ $document->invoice_date->format('d-m-Y') }}</td>
        </tr>
        @if ($document->due_date)
            <tr>
                <td class="label">Jatuh Tempo</td>
                <td>: {{ $document->due_date->format('d-m-Y') }}</td>
            </tr>
        @endif
        @if ($document->salesOrder)
            <tr>
                <td class="label">Referensi SO</td>
                <td>: {{ $document->salesOrder->code }}</td>
            </tr>
        @endif
    </table>

    @if ($document->salesOrder && $document->salesOrder->items->isNotEmpty())
        <table class="items">
            <tr>
                <th style="width: 30px;">No</th>
                <th>Produk</th>
                <th class="right" style="width: 60px;">Qty</th>
                <th class="right" style="width: 90px;">Harga</th>
                <th class="right" style="width: 100px;">Subtotal</th>
            </tr>
            @foreach ($document->salesOrder->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->product->name }}</td>
                    <td class="right">{{ number_format((float) $item->qty, 2, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </table>
    @endif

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
            <td>PPN</td>
            <td class="right">Rp {{ number_format((float) $document->tax, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Sudah Dibayar</td>
            <td class="right">- Rp {{ number_format((float) $document->paid_amount, 0, ',', '.') }}</td>
        </tr>
        <tr class="grand">
            <td>SISA TAGIHAN</td>
            <td class="right">Rp {{ number_format($document->outstandingAmount(), 0, ',', '.') }}</td>
        </tr>
    </table>

    @if ($document->notes)
        <div class="notes"><b>Catatan:</b> {{ $document->notes }}</div>
    @endif
@endsection()
