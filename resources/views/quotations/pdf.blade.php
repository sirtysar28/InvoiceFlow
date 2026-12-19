<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penawaran {{ $quotation->quote_number }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 14px; color: #1e293b; margin: 0; padding: 40px; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 20px; margin-bottom: 30px; }
        .header .title { font-size: 28px; font-weight: 800; color: #4f46e5; }
        .header .quote-number { font-size: 16px; color: #64748b; margin-top: 4px; }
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
        .summary .total { font-size: 22px; font-weight: 800; color: #4f46e5; }
        .footer { position: fixed; bottom: 40px; left: 40px; right: 40px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 15px; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 12px; color: #fff; font-weight: 600; font-size: 12px; }
        .badge-draft     { background: #64748b; }
        .badge-sent      { background: #3b82f6; }
        .badge-accepted  { background: #22c55e; }
        .badge-rejected  { background: #ef4444; }
        .badge-converted { background: #06b6d4; }
        .valid-box { background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px; padding: 12px 18px; margin: 20px 0; }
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
                <div class="label">Surat Penawaran</div>
                <div class="value" style="font-weight:800; font-size:20px; color:#4f46e5;">PENAWARAN HARGA</div>
                <span class="badge badge-{{ $quotation->status }}">{{ strtoupper($quotation->statusLabel()) }}</span>
            </div>
        </div>
    </div>
    @endif

    <div class="row">
        <div class="col">
            <div class="label">Nomor Penawaran</div>
            <div class="value">{{ $quotation->quote_number }}</div>
        </div>
        <div class="col" style="text-align:right;">
            <div class="label">Tanggal</div>
            <div class="value">{{ optional($quotation->created_at)->format('d M Y') ?? now()->format('d M Y') }}</div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <div class="label">Diterbitkan Oleh</div>
            <div class="value">{{ $businessProfile?->business_name ?? 'Bisnis Anda' }}</div>
            @if($businessProfile?->address)<div style="font-size:12px;color:#64748b;">{!! nl2br(e($businessProfile->address)) !!}</div>@endif
            @if($businessProfile?->phone)<div style="font-size:12px;color:#64748b;">{{ $businessProfile->phone }}</div>@endif
        </div>
        <div class="col" style="text-align:right;">
            <div class="label">Kepada</div>
            <div class="value">{{ $quotation->client_name }}</div>
            @if($quotation->client_email)<div style="font-size:12px;color:#64748b;">{{ $quotation->client_email }}</div>@endif
            @if($quotation->client_phone)<div style="font-size:12px;color:#64748b;">{{ $quotation->client_phone }}</div>@endif
        </div>
    </div>

    @if($quotation->valid_until)
    <div class="valid-box">
        <strong>Berlaku Sampai:</strong> {{ $quotation->valid_until->format('d M Y') }}
        <span style="color:#64748b;">({{ $quotation->valid_until->diffForHumans() }})</span>
    </div>
    @endif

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
            @foreach($quotation->items as $item)
            <tr>
                <td>{{ $item['description'] ?? '—' }}</td>
                <td class="text-right">{{ $item['quantity'] ?? 0 }}</td>
                <td class="text-right">Rp {{ number_format($item['unit_price'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format(($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0), 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Subtotal</td>
            <td class="text-right">Rp {{ number_format($quotation->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if($quotation->discount_amount > 0)
        <tr>
            <td>Diskon ({{ $quotation->discount }}%)</td>
            <td class="text-right">-Rp {{ number_format($quotation->discount_amount, 0, ',', '.') }}</td>
        </tr>
        @endif
        @if($quotation->tax_amount > 0)
        <tr>
            <td>Pajak ({{ $quotation->tax }}%)</td>
            <td class="text-right">Rp {{ number_format($quotation->tax_amount, 0, ',', '.') }}</td>
        </tr>
        @endif
        <tr style="border-top:2px solid #4f46e5;">
            <td class="total">TOTAL</td>
            <td class="text-right total">Rp {{ number_format($quotation->total, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if($quotation->notes)
    <div style="margin-top:30px; padding:15px; background:#fef9c3; border-radius:8px;">
        <div class="label">Catatan</div>
        <div style="margin-top:4px;">{{ $quotation->notes }}</div>
    </div>
    @endif

    <div style="margin-top:40px;">
        <div class="label">Hormat Kami,</div>
        @if($businessProfile && $businessProfile->signature)
            <img src="{{ storage_path('app/public/' . $businessProfile->signature) }}" style="max-height:70px; margin-top:6px;"><br>
        @else
            <div style="height:60px;"></div>
        @endif
        <div style="border-top:1px solid #94a3b8; display:inline-block; padding-top:5px; min-width:200px;">
            {{ $businessProfile?->business_name ?? '—' }}
        </div>
    </div>

    <div class="footer">
        Penawaran ini dibuat oleh InvoiceFlow &middot; {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
