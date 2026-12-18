@extends('pdf.layout')

@section('content')
    <table class="meta">
        <tr>
            <td class="label">Pemasok</td>
            <td>: {{ $document->supplier->name }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Tagihan</td>
            <td>: {{ $document->bill_date->format('d-m-Y') }}</td>
        </tr>
        @if ($document->due_date)
            <tr>
                <td class="label">Jatuh Tempo</td>
                <td>: {{ $document->due_date->format('d-m-Y') }}</td>
            </tr>
        @endif
        @if ($document->purchaseOrder)
            <tr>
                <td class="label">Referensi PO</td>
                <td>: {{ $document->purchaseOrder->code }}</td>
            </tr>
        @endif
    </table>

    <table class="totals" style="width: 50%;">
        <tr>
            <td>Nilai Tagihan</td>
            <td class="right">Rp {{ number_format((float) $document->total, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Sudah Dibayar</td>
            <td class="right">- Rp {{ number_format((float) $document->paid_amount, 0, ',', '.') }}</td>
        </tr>
        <tr class="grand">
            <td>SISA</td>
            <td class="right">Rp {{ number_format($document->outstandingAmount(), 0, ',', '.') }}</td>
        </tr>
    </table>

    @if ($document->notes)
        <div class="notes"><b>Catatan:</b> {{ $document->notes }}</div>
    @endif
@endsection()
