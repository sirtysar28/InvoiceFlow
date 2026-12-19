<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Lunas {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 14px; color: #1e293b; margin: 0; padding: 40px; }
        .header { border-bottom: 2px solid #16a34a; padding-bottom: 20px; margin-bottom: 30px; }
        .header .title { font-size: 28px; font-weight: 800; color: #16a34a; }
        .header .invoice-number { font-size: 16px; color: #64748b; margin-top: 4px; }
        .row { display: table; width: 100%; margin-bottom: 25px; }
        .col { display: table-cell; width: 50%; vertical-align: top; }
        .label { font-size: 11px; text-transform: uppercase; color: #94a3b8; letter-spacing: 1px; font-weight: 600; }
        .value { font-size: 15px; font-weight: 500; margin-top: 2px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 25px; margin-bottom: 20px; }
        table.items th { background: #f1f5f9; padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase; }
        table.items td { padding: 12px; border-bottom: 1px solid #e2e8f0; }
        table.items .text-right { text-align: right; }
        .summary { width: 300px; margin-left: auto; }
        .summary td { padding: 6px 0; }
        .summary .total { font-size: 22px; font-weight: 800; color: #16a34a; }
        .footer { position: fixed; bottom: 40px; left: 40px; right: 40px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 15px; }

        /* Stempel LUNAS */
        .stamp {
            position: absolute; top: 220px; right: 60px;
            border: 5px solid #16a34a; border-radius: 12px;
            color: #16a34a; font-size: 42px; font-weight: 900;
            letter-spacing: 8px; padding: 10px 24px;
            transform: rotate(-15deg); opacity: 0.55;
        }
        .stamp small { display: block; font-size: 13px; letter-spacing: 2px; text-align: center; margin-top: 4px; font-weight: 700; }

        /* Kartu info pembayaran diterima */
        .paid-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 18px 22px; margin: 22px 0; }
        .paid-box .big { font-size: 18px; font-weight: 800; color: #166534; }
        .paid-box table { margin-top: 8px; font-size: 13px; }
        .paid-box td { padding: 3px 0; }
        .paid-box td.k { color: #64748b; width: 160px; }
        .paid-box td.v { font-weight: 600; }
    </style>
</head>
<body>
    @if($businessProfile)
    <div class="header">
        <div class="row">
            <div class="col">
                @if($businessProfile->logo)
                    <img src="{{ storage_path('app/public/' . $businessProfile->logo) }}" style="max-height:50px;">
                @endif
                <div class="title">{{ $businessProfile->business_name }}</div>
            </div>
            <div class="col" style="text-align:right;">
                <div class="label">Bukti Pembayaran</div>
                <div class="value" style="color:#16a34a; font-weight:800; font-size:20px;">INVOICE LUNAS</div>
            </div>
        </div>
    </div>
    @endif

    <!-- Stempel LUNAS -->
    <div class="stamp">
        LUNAS
        <small>{{ $invoice->paid_at?->format('d/m/Y') ?? now()->format('d/m/Y') }}</small>
    </div>

    <div class="row">
        <div class="col">
            <div class="label">Nomor Invoice</div>
            <div class="value">{{ $invoice->invoice_number }}</div>
        </div>
        <div class="col" style="text-align:right;">
            <div class="label">Tanggal Invoice</div>
            <div class="value">{{ $invoice->created_at->format('d M Y') }}</div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <div class="label">Diterima Dari</div>
            <div class="value">{{ $invoice->client_name }}</div>
            <div style="font-size:12px;color:#64748b;">{{ $invoice->client_email }}</div>
            @if($invoice->client_phone)<div style="font-size:12px;color:#64748b;">{{ $invoice->client_phone }}</div>@endif
        </div>
        <div class="col" style="text-align:right;">
            <div class="label">Diterbitkan Oleh</div>
            <div class="value">{{ $businessProfile?->business_name ?? 'Bisnis Anda' }}</div>
            @if($businessProfile?->address)<div style="font-size:12px;color:#64748b;">{!! nl2br(e($businessProfile->address)) !!}</div>@endif
        </div>
    </div>

    <!-- Info pembayaran diterima -->
    <div class="paid-box">
        <div class="big">✅ Pembayaran Diterima — Terima Kasih!</div>
        <table>
            <tr>
                <td class="k">Tanggal Lunas</td>
                <td class="v">{{ $invoice->paid_at?->format('d M Y, H:i') ?? '-' }}</td>
            </tr>
            @php $paidPayment = $invoice->payments->where('status', 'success')->first() @endphp
            @if($paidPayment)
            <tr>
                <td class="k">Metode Pembayaran</td>
                <td class="v">{{ $paidPayment->method_label }}</td>
            </tr>
            @if($paidPayment->amount)
            <tr>
                <td class="k">Jumlah Diterima</td>
                <td class="v">Rp {{ number_format($paidPayment->amount, 0, ',', '.') }}</td>
            </tr>
            @endif
            @endif
            <tr>
                <td class="k">Status</td>
                <td class="v" style="color:#16a34a;">LUNAS</td>
            </tr>
        </table>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Deskripsi</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td class="text-right">{{ $item->quantity }}</td>
                <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Subtotal</td>
            <td class="text-right">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if($invoice->tax > 0)
        <tr>
            <td>Pajak ({{ $invoice->tax }}%)</td>
            <td class="text-right">Rp {{ number_format($invoice->tax_amount, 0, ',', '.') }}</td>
        </tr>
        @endif
        @if($invoice->discount > 0)
        <tr>
            <td>Diskon ({{ $invoice->discount }}%)</td>
            <td class="text-right">-Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}</td>
        </tr>
        @endif
        <tr style="border-top:2px solid #16a34a;">
            <td class="total">TOTAL DIBAYAR</td>
            <td class="text-right total">Rp {{ number_format($invoice->total, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if($invoice->notes)
    <div style="margin-top:30px; padding:15px; background:#fef9c3; border-radius:8px;">
        <div class="label">Catatan</div>
        <div style="margin-top:4px;">{{ $invoice->notes }}</div>
    </div>
    @endif

    {{-- Tanda tangan digital pengirim --}}
    <div style="margin-top:35px; text-align:right;">
        <div class="label">Dikonfirmasi Oleh,</div>
        @if($businessProfile && $businessProfile->signature)
            <img src="{{ storage_path('app/public/' . $businessProfile->signature) }}" style="max-height:65px;"><br>
        @else
            <div style="height:55px;"></div>
        @endif
        <div style="border-top:1px solid #94a3b8; display:inline-block; padding-top:4px; min-width:180px; font-weight:600;">
            {{ $businessProfile?->business_name ?? '—' }}
        </div>
    </div>

    <div class="footer">
        Dokumen ini merupakan bukti pelunasan invoice {{ $invoice->invoice_number }} &middot; Diterbitkan oleh InvoiceFlow &middot; {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
