@extends('pdf.layout')

@section('content')
    <table class="meta">
        <tr>
            <td class="label">Nomor Bukti</td>
            <td>: {{ $document->code }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal</td>
            <td>: {{ $document->payment_date->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td class="label">Arah</td>
            <td>: {{ $document->direction->label() }}</td>
        </tr>
        <tr>
            <td class="label">Pihak</td>
            <td>: {{ $document->party_name }}</td>
        </tr>
        <tr>
            <td class="label">Metode</td>
            <td>: {{ $document->method->label() }} — {{ $document->account?->name }}</td>
        </tr>
        <tr>
            <td class="label">Referensi</td>
            <td>: {{ $document->reference_type }} #{{ $document->reference_id }}</td>
        </tr>
    </table>

    <table class="totals" style="width: 50%;">
        <tr class="grand">
            <td>NOMINAL</td>
            <td class="right">Rp {{ number_format((float) $document->amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div style="margin-top: 40px; width: 100%;">
        <table style="width: 100%;">
            <tr>
                <td style="text-align: center; width: 50%;">Diterima oleh</td>
                <td style="text-align: center; width: 50%;">Dibayarkan oleh</td>
            </tr>
            <tr>
                <td style="text-align: center;">&nbsp;<br>&nbsp;<br>&nbsp;</td>
                <td style="text-align: center;"></td>
            </tr>
            <tr>
                <td style="text-align: center; border-top: 1px solid #9ca3af; margin: 0 60px;">(_____________________)</td>
                <td style="text-align: center; border-top: 1px solid #9ca3af;">(_____________________)</td>
            </tr>
        </table>
    </div>

    @if ($document->notes)
        <div class="notes"><b>Catatan:</b> {{ $document->notes }}</div>
    @endif
@endsection()
