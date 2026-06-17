<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi Pembayaran - {{ $receipt['receipt_number'] }}</title>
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
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            border-bottom: 2px solid #10b981;
            padding-bottom: 10px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .brand-title {
            font-size: 20px;
            font-weight: bold;
            color: #10b981;
            margin: 0 0 3px 0;
            text-transform: uppercase;
        }
        .brand-subtitle {
            font-size: 10px;
            color: #666666;
            margin: 0;
        }
        .doc-title {
            font-size: 18px;
            font-weight: bold;
            color: #1e293b;
            text-align: right;
            margin: 0;
            text-transform: uppercase;
        }
        .receipt-body {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .receipt-body td {
            padding: 8px 10px;
            vertical-align: top;
            border-bottom: 1px solid #f1f5f9;
        }
        .receipt-body td.label {
            width: 30%;
            color: #64748b;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
        }
        .receipt-body td.value {
            width: 70%;
            color: #1e293b;
            font-size: 13px;
        }
        .amount-box {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            font-size: 20px;
            font-weight: bold;
            padding: 12px;
            text-align: center;
            margin-bottom: 25px;
            border-radius: 6px;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 35px;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .signature-title {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 60px;
            text-transform: uppercase;
            font-weight: bold;
        }
        .signature-name {
            font-weight: bold;
            color: #1e293b;
            text-decoration: underline;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <table class="header-table">
            <tr>
                <td style="padding-bottom: 10px;">
                    <div class="brand-title">CV. MASMAN SEJAHTERA</div>
                    <div class="brand-subtitle">Jl. Raya Masman No. 45, Jakarta | Telp: (021) 555-0199</div>
                </td>
                <td style="text-align: right; padding-bottom: 10px;">
                    <div class="doc-title">KUITANSI PEMBAYARAN</div>
                </td>
            </tr>
        </table>

        <!-- Receipt Content -->
        <table class="receipt-body">
            <tr>
                <td class="label">No. Kuitansi</td>
                <td class="value"><strong>{{ $receipt['receipt_number'] }}</strong></td>
            </tr>
            <tr>
                <td class="label">Tanggal Bayar</td>
                <td class="value">{{ \Carbon\Carbon::parse($receipt['date'])->format('d M Y, H:i') }}</td>
            </tr>
            <tr>
                <td class="label">No. Work Order (WO)</td>
                <td class="value"><strong>{{ $receipt['wo_number'] }}</strong></td>
            </tr>
            <tr>
                <td class="label">Diterima Dari</td>
                <td class="value">{{ $receipt['customer_name'] }} ({{ $receipt['customer_phone'] }})</td>
            </tr>
            <tr>
                <td class="label">Metode Pembayaran</td>
                <td class="value" style="text-transform: uppercase;">{{ $receipt['method'] }}</td>
            </tr>
            <tr>
                <td class="label">Diterima Oleh</td>
                <td class="value">{{ $receipt['received_by'] }}</td>
            </tr>
        </table>

        <!-- Amount Box -->
        <div class="amount-box">
            Rp {{ number_format($receipt['amount_paid'], 0, ',', '.') }}
        </div>

        <!-- Signature -->
        <table class="signature-table">
            <tr>
                <td>
                    <!-- Left empty for alignment or customer side -->
                </td>
                <td>
                    <div class="signature-title">Kasir Penerima,</div>
                    <div class="signature-name">{{ $receipt['received_by'] }}</div>
                    <div style="font-size: 10px; color: #64748b; margin-top: 3px;">CV. Masman Sejahtera</div>
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <div class="footer">
            Kuitansi ini adalah bukti pembayaran yang sah dan resmi menerangkan transaksi kas masuk.<br>
            Tercetak secara otomatis oleh Sistem Admin CV Masman Sejahtera.
        </div>
    </div>
</body>
</html>
