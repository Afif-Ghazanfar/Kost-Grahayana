<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Periode {{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }} | {{ config('kos.name') }}</title>
    <style>
        @page {
            size: A4;
            margin: 14mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            margin: 0;
            padding: 20px;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            font-size: 9.2pt;
            line-height: 1.45;
            color: #1E293B;
            background: #F1F5F9;
        }
        .sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 18px 22px;
            border-radius: 6px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
        }
        .no-print {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 9pt;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #1F2A44;
        }
        .btn-gold {
            background: #C6A75E;
            border-color: #C6A75E;
            color: #1F2A44;
        }
        .btn-outline {
            background: #FFFFFF;
            color: #1F2A44;
        }
        .letterhead {
            background: #1F2A44;
            color: #FFFFFF;
            padding: 14px 18px;
            border-bottom: 4px solid #C6A75E;
            border-radius: 4px 4px 0 0;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }
        .letterhead h1 {
            margin: 0 0 3px 0;
            font-size: 14pt;
            color: #FFFFFF;
        }
        .letterhead p {
            margin: 0;
            font-size: 8.4pt;
            color: #E2E8F0;
        }
        .meta-right {
            text-align: right;
            font-size: 8.2pt;
            color: #E8DCC8;
            white-space: nowrap;
        }
        .kpi-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 14px;
            break-inside: avoid;
        }
        .kpi-box {
            background: #F7F3EC;
            border: 1px solid #E8DCC8;
            border-top: 3px solid #1F2A44;
            border-radius: 4px;
            padding: 8px 10px;
        }
        .kpi-box span {
            display: block;
            font-size: 7.5pt;
            text-transform: uppercase;
            color: #475569;
            font-weight: 600;
        }
        .kpi-box strong {
            display: block;
            font-size: 11pt;
            color: #1F2A44;
            margin: 2px 0;
        }
        .kpi-box small {
            font-size: 7.6pt;
            color: #64748B;
        }
        h2 {
            font-size: 10.5pt;
            color: #1F2A44;
            border-bottom: 2px solid #C6A75E;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
            break-after: avoid;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.2pt;
        }
        thead {
            display: table-header-group;
        }
        tr {
            break-inside: avoid;
        }
        th {
            background: #1F2A44;
            color: #FFFFFF;
            text-align: left;
            padding: 5.5px 7px;
            border: 1px solid #1F2A44;
            font-weight: 600;
        }
        td {
            padding: 5px 7px;
            border: 1px solid #CBD5E1;
            vertical-align: top;
        }
        tbody tr:nth-child(even) td {
            background: #F8FAFC;
        }
        tfoot td, tfoot th {
            background: #F7F3EC;
            color: #1F2A44;
            font-weight: 700;
            border: 1px solid #CBD5E1;
            padding: 6px 7px;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .nowrap {
            white-space: nowrap;
        }
        .signature {
            margin-top: 22px;
            display: flex;
            justify-content: flex-end;
            break-inside: avoid;
        }
        .signature-box {
            text-align: center;
            min-width: 190px;
            font-size: 8.5pt;
        }
        .signature-line {
            margin-top: 46px;
            border-top: 1px solid #1E293B;
            padding-top: 4px;
            font-weight: 700;
            color: #1F2A44;
        }
        @media print {
            body {
                padding: 0;
                background: #FFFFFF;
            }
            .sheet {
                max-width: none;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body @if ($autoprint) onload="window.print()" @endif>

    <div class="no-print">
        <a class="btn btn-outline" href="{{ route('admin.reports.index', $queryParams) }}">&larr; Kembali ke Laporan</a>
        <div>
            <a class="btn btn-outline" href="{{ route('admin.reports.excel', $queryParams) }}">Unduh Excel (.xlsx)</a>
            <button class="btn btn-gold" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet">
        <header class="letterhead">
            <div>
                <h1>{{ config('kos.name') }} &mdash; Laporan Rekap Periode</h1>
                <p>{{ config('kos.address') }} &middot; WhatsApp {{ config('kos.whatsapp_display') }}</p>
            </div>
            <div class="meta-right">
                <div><strong>Periode:</strong> {{ $startDate->translatedFormat('d M Y') }} s.d. {{ $endDate->translatedFormat('d M Y') }}</div>
                <div><strong>Filter Status:</strong> {{ $paymentStatus ? ($statuses[$paymentStatus] ?? $paymentStatus) : 'Semua Status' }}</div>
                <div><strong>Dicetak:</strong> {{ now()->translatedFormat('d M Y H:i') }}</div>
            </div>
        </header>

        <section class="kpi-row">
            <div class="kpi-box">
                <span>Pendapatan Lunas</span>
                <strong>Rp {{ number_format($summary['lunas_amount'], 0, ',', '.') }}</strong>
                <small>{{ $summary['lunas_count'] }} transaksi lunas</small>
            </div>
            <div class="kpi-box">
                <span>Menunggu Verifikasi</span>
                <strong>Rp {{ number_format($summary['menunggu_amount'], 0, ',', '.') }}</strong>
                <small>{{ $summary['menunggu_count'] }} bukti menunggu</small>
            </div>
            <div class="kpi-box">
                <span>Belum Lunas / Ditolak</span>
                <strong>Rp {{ number_format($summary['belum_lunas_amount'], 0, ',', '.') }}</strong>
                <small>{{ $summary['belum_lunas_count'] }} tagihan periode ini</small>
            </div>
            <div class="kpi-box">
                <span>Reservasi &amp; Kontrak</span>
                <strong>{{ $summary['reservasi_total'] }} ajuan</strong>
                <small>{{ $summary['kontrak_baru'] }} kontrak &middot; {{ $summary['keluhan_masuk'] }} keluhan</small>
            </div>
        </section>

        <h2>1. Rekap Transaksi Pembayaran ({{ $payments->count() }})</h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Jatuh Tempo</th>
                    <th>Tanggal Bayar</th>
                    <th>Periode</th>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Metode</th>
                    <th class="num">Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $index => $payment)
                    @php
                        $methodLabel = $payment->method
                            ? strtoupper((string) $payment->method)
                            : ($payment->proof ? 'Transfer Manual' : '-');
                    @endphp
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="nowrap">{{ $payment->due_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="nowrap">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="nowrap">{{ $payment->periodLabel() }}</td>
                        <td>{{ $payment->user?->name ?? '-' }}</td>
                        <td class="nowrap">{{ $payment->tenancy?->room?->code ?? '-' }}</td>
                        <td class="nowrap">{{ $methodLabel }}</td>
                        <td class="num">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        <td class="nowrap">{{ $payment->statusLabel() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; color: #64748B;">Tidak ada data pembayaran pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7" style="text-align: right;">Total Lunas ({{ $summary['lunas_count'] }} transaksi)</td>
                    <td class="num">Rp {{ number_format($summary['lunas_amount'], 0, ',', '.') }}</td>
                    <td>Lunas</td>
                </tr>
                <tr>
                    <td colspan="7" style="text-align: right;">Total Keseluruhan ({{ $summary['total_pembayaran'] }} transaksi)</td>
                    <td class="num">Rp {{ number_format($summary['total_nominal'], 0, ',', '.') }}</td>
                    <td>Semua Status</td>
                </tr>
            </tfoot>
        </table>

        <h2>2. Rekap Pengajuan Reservasi ({{ $reservations->count() }})</h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Ajuan</th>
                    <th>Kode</th>
                    <th>Calon Penyewa</th>
                    <th>WhatsApp</th>
                    <th>Kamar</th>
                    <th>Mulai Sewa</th>
                    <th>Durasi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservations as $index => $reservation)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="nowrap">{{ $reservation->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td class="nowrap"><strong>{{ $reservation->code }}</strong></td>
                        <td>{{ $reservation->name }}</td>
                        <td class="nowrap">{{ $reservation->phone }}</td>
                        <td class="nowrap">{{ $reservation->room?->code ?? '-' }}</td>
                        <td class="nowrap">{{ $reservation->start_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="nowrap">{{ $reservation->duration_months }} bln</td>
                        <td class="nowrap">{{ $reservation->statusLabel() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; color: #64748B;">Tidak ada pengajuan reservasi pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="signature">
            <div class="signature-box">
                <div>Karawang, {{ now()->translatedFormat('d F Y') }}</div>
                <div>Pengelola {{ config('kos.name') }}</div>
                <div class="signature-line">{{ auth()->user()?->name ?? 'Admin Pengelola' }}</div>
            </div>
        </div>
    </div>

</body>
</html>
