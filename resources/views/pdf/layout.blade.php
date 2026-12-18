{{-- Layout dasar dokumen PDF (dompdf, CSS2 inline) --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .header { border-bottom: 2px solid #312e81; padding-bottom: 8px; margin-bottom: 14px; }
        .header table { width: 100%; }
        .company-name { font-size: 18px; font-weight: bold; color: #312e81; }
        .company-info { font-size: 10px; color: #6b7280; }
        .doc-title { text-align: right; }
        .doc-title .t { font-size: 16px; font-weight: bold; letter-spacing: 1px; }
        .doc-title .n { font-size: 11px; color: #6b7280; }
        .meta { width: 100%; margin-bottom: 12px; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta .label { color: #6b7280; width: 130px; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.items th { background: #312e81; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
        table.items td { border-bottom: 1px solid #e5e7eb; padding: 6px 8px; }
        .right { text-align: right; }
        .totals { width: 40%; margin-left: auto; border-collapse: collapse; }
        .totals td { padding: 4px 8px; }
        .totals .grand { background: #312e81; color: #fff; font-weight: bold; font-size: 12px; }
        .notes { margin-top: 12px; font-size: 10px; color: #6b7280; }
        .footer { margin-top: 30px; font-size: 9px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 6px; }
        .badge { display: inline-block; padding: 2px 8px; border: 1px solid #312e81; color: #312e81; border-radius: 4px; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    @if ($logoPath = \App\Models\Setting::get('company_logo'))
                        <img src="{{ public_path('storage/' . $logoPath) }}" style="height: 40px; margin-bottom: 4px;">
                    @endif
                    <div class="company-name">{{ \App\Models\Setting::get('company_name', 'FRP ERP') }}</div>
                    <div class="company-info">
                        {{ \App\Models\Setting::get('company_address') }}<br>
                        @if (\App\Models\Setting::get('company_phone'))
                            Telp: {{ \App\Models\Setting::get('company_phone') }} &nbsp;&nbsp;
                        @endif
                        @if (\App\Models\Setting::get('company_email'))
                            Email: {{ \App\Models\Setting::get('company_email') }}
                        @endif
                    </div>
                </td>
                <td class="doc-title">
                    <div class="t">{{ $title }}</div>
                    <div class="n">{{ $document->code ?? '-' }}</div>
                    <div class="badge">{{ $statusLabel }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="content">
        @yield('content')
    </div>

    <div class="footer">
        Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()?->name ?? 'Sistem' }} — FRP ERP
    </div>
</body>
</html>
