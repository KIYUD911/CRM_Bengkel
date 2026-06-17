<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice - {{ $invoice['invoice_number'] }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333333;
            font-size: 13px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 100%;
            padding: 20px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .header-table td {
            vertical-align: top;
        }
        .brand-title {
            font-size: 24px;
            font-weight: bold;
            color: #10b981;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }
        .brand-subtitle {
            font-size: 11px;
            color: #666666;
            margin: 0;
        }
        .doc-title {
            font-size: 20px;
            font-weight: bold;
            color: #1e293b;
            text-align: right;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }
        .doc-meta {
            text-align: right;
            font-size: 12px;
            color: #475569;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .meta-table td {
            width: 50%;
            vertical-align: top;
            padding: 10px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .meta-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 5px;
            display: block;
        }
        .meta-content {
            font-size: 13px;
            color: #1e293b;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .items-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 11px;
            padding: 10px;
            text-align: left;
            border: 1px solid #0f172a;
        }
        .items-table td {
            padding: 10px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .items-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-right {
            text-align: right !important;
        }
        .text-center {
            text-align: center !important;
        }
        .summary-table {
            width: 40%;
            margin-left: 60%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .summary-table td {
            padding: 8px 10px;
            font-size: 13px;
        }
        .summary-table .label {
            color: #64748b;
            text-align: right;
        }
        .summary-table .value {
            text-align: right;
            font-weight: bold;
            color: #1e293b;
        }
        .summary-table .total-row td {
            border-top: 1px solid #cbd5e1;
            padding-top: 12px;
        }
        .summary-table .total-row .value {
            font-size: 16px;
            color: #10b981;
        }
        .summary-table .due-row td {
            border-top: 1px dashed #cbd5e1;
            padding-top: 8px;
        }
        .summary-table .due-row .value {
            font-size: 15px;
            color: #ef4444;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand-title">CV. MASMAN SEJAHTERA</div>
                    <div class="brand-subtitle">Bengkel Motor & Penyedia Spare Part Berkualitas</div>
                    <div class="brand-subtitle">Jl. Raya Masman No. 45, Jakarta, Indonesia</div>
                    <div class="brand-subtitle">Telp: (021) 555-0199 | Email: info@masmansejahtera.com</div>
                </td>
                <td>
                    <div class="doc-title">INVOICE</div>
                    <div class="doc-meta">
                        <strong>No. Invoice:</strong> {{ $invoice['invoice_number'] }}<br>
                        <strong>No. WO:</strong> {{ $invoice['wo_number'] }}<br>
                        <strong>Tanggal:</strong> {{ \Carbon\Carbon::parse($invoice['date'])->format('d/m/Y') }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Metadata Section (Customer & Vehicle) -->
        <table class="meta-table">
            <tr>
                <td>
                    <span class="meta-title">INFORMASI PELANGGAN</span>
                    <div class="meta-content">
                        <strong>{{ $invoice['customer']->name }}</strong><br>
                        Telepon: {{ $invoice['customer']->phone }}<br>
                        Alamat: {{ $invoice['customer']->address }}
                    </div>
                </td>
                <td>
                    <span class="meta-title">INFORMASI KENDARAAN</span>
                    <div class="meta-content">
                        <strong>{{ $invoice['vehicle']->brand }} {{ $invoice['vehicle']->model }}</strong><br>
                        No. Polisi: {{ $invoice['vehicle']->plate_number }}<br>
                        Tahun: {{ $invoice['vehicle']->year ?? '-' }} | Warna: {{ $invoice['vehicle']->color ?? '-' }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Deskripsi Spare Part / Jasa</th>
                    <th class="text-center" style="width: 10%;">Qty</th>
                    <th class="text-right" style="width: 15%;">Harga Satuan</th>
                    <th class="text-right" style="width: 15%;">Biaya Jasa</th>
                    <th class="text-right" style="width: 20%;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice['items'] as $item)
                <tr>
                    <td>{{ $item->inventory->part_name }}</td>
                    <td class="text-center">{{ $item->quantity_used }}</td>
                    <td class="text-right">Rp {{ number_format($item->unit_price_at_time, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->labor_cost, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Summary -->
        <table class="summary-table">
            <tr>
                <td class="label">Total Spare Parts:</td>
                <td class="value">Rp {{ number_format($invoice['parts_cost'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Total Jasa Pasang:</td>
                <td class="value">Rp {{ number_format($invoice['labor_cost'], 0, ',', '.') }}</td>
            </tr>
            <tr class="total-row">
                <td class="label">Total Tagihan:</td>
                <td class="value">Rp {{ number_format($invoice['total_cost'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Telah Dibayar:</td>
                <td class="value" style="color: #10b981;">Rp {{ number_format($invoice['amount_paid'], 0, ',', '.') }}</td>
            </tr>
            <tr class="due-row">
                <td class="label">Sisa Tagihan:</td>
                <td class="value">Rp {{ number_format($invoice['balance_due'], 0, ',', '.') }}</td>
            </tr>
        </table>

        <!-- Footer -->
        <div class="footer">
            Terima kasih atas kepercayaan Anda mempercayakan service kendaraan Anda di CV Masman Sejahtera.<br>
            Harap simpan invoice ini sebagai bukti pengerjaan resmi.
        </div>
    </div>
</body>
</html>
