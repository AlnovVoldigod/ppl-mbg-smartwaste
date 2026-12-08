<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Resmi MBG SmartWaste</title>
    <style>
        @page {
            margin: 20mm 15mm 20mm 15mm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.3;
            color: #1e293b;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-title {
            text-align: center;
        }
        .header-title h2 {
            margin: 0;
            font-size: 14pt;
            color: #064e3b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-title h3 {
            margin: 3px 0 0 0;
            font-size: 11pt;
            color: #047857;
            font-weight: bold;
        }
        .header-title p {
            margin: 2px 0 0 0;
            font-size: 8pt;
            color: #64748b;
        }
        .kpi-table {
            width: 100%;
            margin-bottom: 14px;
            border-collapse: collapse;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            padding: 8px;
            text-align: center;
            background-color: #f8fafc;
        }
        .kpi-title {
            font-size: 7.5pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
        }
        .kpi-val {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        .data-table th {
            background-color: #047857;
            color: #ffffff;
            font-weight: bold;
            padding: 6px 5px;
            text-align: left;
            border: 1px solid #047857;
        }
        .data-table td {
            padding: 5px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .badge {
            display: inline-block;
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: bold;
        }
        .badge-danger { background-color: #ffe4e6; color: #9f1239; }
        .badge-success { background-color: #d1fae5; color: #065f46; }
        .signature-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
        }
        .sign-space {
            height: 55px;
        }
    </style>
</head>
<body>

    <!-- Header Letterhead -->
    <table class="header-table">
        <tr>
            <td class="header-title">
                <h2>Program Makan Bergizi Gratis (MBG) Nasional</h2>
                <h3>Sistem Monitoring & Tata Kelola Sisa Pangan (MBG SmartWaste)</h3>
                <p>Dokumen Laporan Rekapitulasi Rantai Pasok, Distribusi, dan Audit Limbah Makanan</p>
            </td>
        </tr>
    </table>

    <!-- Metadata & Summary Table -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-box">
                <div class="kpi-title">Periode Pengamatan</div>
                <div class="kpi-val" style="font-size: 9.5pt;">{{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-title">Total Porsi Dikirim</div>
                <div class="kpi-val">{{ number_format($totalSent, 0, ',', '.') }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-title">Total Porsi Diterima</div>
                <div class="kpi-val" style="color: #047857;">{{ number_format($totalReceived, 0, ',', '.') }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-title">Total Sisa Pangan</div>
                <div class="kpi-val" style="color: #be123c;">{{ number_format($totalWastedPortions, 0, ',', '.') }} <span style="font-size: 8pt; font-weight: normal;">({{ number_format($totalWastedKg, 1) }} kg)</span></div>
            </td>
            <td class="kpi-box">
                <div class="kpi-title">Indeks Waste (%)</div>
                <div class="kpi-val" style="color: {{ $wasteRate > 10 ? '#be123c' : '#047857' }};">{{ $wasteRate }}%</div>
            </td>
        </tr>
    </table>

    <!-- Tabular Data -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 8%;">Tanggal</th>
                <th style="width: 15%;">SPPG Pengirim</th>
                <th style="width: 17%;">Sekolah Sasaran</th>
                <th style="width: 20%;">Menu Makanan</th>
                <th class="text-center" style="width: 7%;">Kirim</th>
                <th class="text-center" style="width: 7%;">Terima</th>
                <th class="text-center" style="width: 8%;">Sisa Porsi</th>
                <th class="text-center" style="width: 10%;">Penyebab</th>
                <th class="text-center" style="width: 8%;">Wadah</th>
            </tr>
        </thead>
        <tbody>
            @forelse($distributions as $d)
            <tr>
                <td>{{ $d->production->production_date ? $d->production->production_date->format('d/m/Y') : '-' }}</td>
                <td>{{ $d->production->sppg->name ?? '-' }}</td>
                <td class="font-bold">{{ $d->school->name ?? '-' }}</td>
                <td>{{ $d->production->menu->name ?? '-' }}</td>
                <td class="text-center font-bold">{{ $d->sent_portions }}</td>
                <td class="text-center">{{ $d->received_portions ?? '-' }}</td>
                <td class="text-center font-bold" style="color: {{ $d->foodWaste ? '#be123c' : '#64748b' }};">
                    {{ $d->foodWaste ? $d->foodWaste->wasted_portions . ' porsi' : '-' }}
                </td>
                <td class="text-center">
                    {{ $d->foodWaste ? $d->foodWaste->cause_category : '-' }}
                </td>
                <td class="text-center">
                    {{ $d->packagingWaste ? $d->packagingWaste->return_status : '-' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center" style="padding: 15px; color: #94a3b8;">
                    Tidak ada data catatan distribusi pada periode ini.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Signatures Block -->
    <table class="signature-table">
        <tr>
            <td>
                Dicetak pada: {{ \Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }} WIB<br>
                <strong>Petugas Administrator Sistem MBG</strong>
                <div class="sign-space"></div>
                <strong>( ____________________________ )</strong><br>
                NIP/ID: {{ Auth::id() }}-ADM-MBG
            </td>
            <td>
                Mengetahui & Menyetujui,<br>
                <strong>Koordinator Wilayah Satuan Pelayanan (SPPG)</strong>
                <div class="sign-space"></div>
                <strong>( ____________________________ )</strong><br>
                Penanggung Jawab MBG SmartWaste
            </td>
        </tr>
    </table>

</body>
</html>
