<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\MaintenanceTicket;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Tenancy;
use App\Support\SimpleXlsxExporter;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request)
    {
        return view('admin.reports.index', $this->buildReport($request));
    }

    public function printPdf(ReportFilterRequest $request)
    {
        return view('admin.reports.print', $this->buildReport($request) + [
            'autoprint' => $request->boolean('autoprint'),
        ]);
    }

    public function exportExcel(ReportFilterRequest $request): Response
    {
        $report = $this->buildReport($request);
        $start = $report['startDate'];
        $end = $report['endDate'];
        $summary = $report['summary'];
        $periodText = $start->translatedFormat('d M Y').' s.d. '.$end->translatedFormat('d M Y');
        $statusText = $report['paymentStatus']
            ? (Payment::STATUSES[$report['paymentStatus']] ?? $report['paymentStatus'])
            : 'Semua Status';

        $paymentRows = [
            [['value' => config('kos.name').' - Laporan Rekap Pembayaran', 'style' => SimpleXlsxExporter::STYLE_TITLE]],
            [['value' => 'Periode: '.$periodText.' | Filter Status: '.$statusText.' | Dicetak: '.now()->translatedFormat('d M Y H:i'), 'style' => SimpleXlsxExporter::STYLE_META]],
            [],
            [
                ['value' => 'No', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Jatuh Tempo', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Tanggal Bayar', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Periode', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Penghuni', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Kamar', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Metode', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Nominal (Rp)', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Status', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Verifikator', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Catatan', 'style' => SimpleXlsxExporter::STYLE_HEADER],
            ],
        ];

        foreach ($report['payments'] as $index => $payment) {
            $methodLabel = $payment->method
                ? strtoupper((string) $payment->method)
                : ($payment->proof ? 'Transfer Manual' : '-');

            $paymentRows[] = [
                ['value' => $index + 1, 'type' => 'n'],
                $payment->due_date?->format('d/m/Y') ?? '-',
                $payment->paid_at?->format('d/m/Y H:i') ?? '-',
                $payment->periodLabel(),
                $payment->user?->name ?? '-',
                $payment->tenancy?->room?->code ?? '-',
                $methodLabel,
                ['value' => (float) $payment->amount, 'type' => 'n'],
                $payment->statusLabel(),
                $payment->verifier?->name ?? '-',
                $payment->admin_note ?: '-',
            ];
        }

        $paymentRows[] = [];
        $paymentRows[] = [
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => 'Total Lunas ('.$summary['lunas_count'].' transaksi)', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => (float) $summary['lunas_amount'], 'type' => 'n', 'style' => SimpleXlsxExporter::STYLE_TOTAL_NUMBER],
        ];
        $paymentRows[] = [
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => 'Total Menunggu Verifikasi ('.$summary['menunggu_count'].' transaksi)', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => (float) $summary['menunggu_amount'], 'type' => 'n', 'style' => SimpleXlsxExporter::STYLE_TOTAL_NUMBER],
        ];
        $paymentRows[] = [
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => 'Total Belum Lunas / Ditolak ('.$summary['belum_lunas_count'].' transaksi)', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => (float) $summary['belum_lunas_amount'], 'type' => 'n', 'style' => SimpleXlsxExporter::STYLE_TOTAL_NUMBER],
        ];
        $paymentRows[] = [
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => 'Total Keseluruhan ('.$summary['total_pembayaran'].' transaksi)', 'style' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['value' => (float) $summary['total_nominal'], 'type' => 'n', 'style' => SimpleXlsxExporter::STYLE_TOTAL_NUMBER],
        ];

        $reservationRows = [
            [['value' => config('kos.name').' - Laporan Rekap Reservasi', 'style' => SimpleXlsxExporter::STYLE_TITLE]],
            [['value' => 'Periode Pengajuan: '.$periodText.' | Total: '.$summary['reservasi_total'].' pengajuan', 'style' => SimpleXlsxExporter::STYLE_META]],
            [],
            [
                ['value' => 'No', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Tanggal Ajuan', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Kode', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Calon Penyewa', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'WhatsApp', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Kamar', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Mulai Sewa', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Durasi (Bulan)', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Status', 'style' => SimpleXlsxExporter::STYLE_HEADER],
                ['value' => 'Catatan Admin', 'style' => SimpleXlsxExporter::STYLE_HEADER],
            ],
        ];

        foreach ($report['reservations'] as $index => $reservation) {
            $reservationRows[] = [
                ['value' => $index + 1, 'type' => 'n'],
                $reservation->created_at?->format('d/m/Y H:i') ?? '-',
                $reservation->code,
                $reservation->name,
                $reservation->phone,
                $reservation->room?->code ?? '-',
                $reservation->start_date?->format('d/m/Y') ?? '-',
                ['value' => (int) $reservation->duration_months, 'type' => 'n'],
                $reservation->statusLabel(),
                $reservation->admin_note ?: '-',
            ];
        }

        $binary = (new SimpleXlsxExporter)
            ->addSheet('Rekap Pembayaran', $paymentRows, [6, 14, 18, 18, 24, 10, 18, 16, 20, 22, 28])
            ->addSheet('Rekap Reservasi', $reservationRows, [6, 18, 14, 24, 16, 10, 14, 15, 20, 28])
            ->toBinary();

        $filename = sprintf('laporan-kos-grahayana-%s-sd-%s.xlsx', $start->format('Ymd'), $end->format('Ymd'));

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0, no-cache, must-revalidate',
        ]);
    }

    /**
     * Kumpulkan rekap pembayaran, reservasi, kontrak, dan keluhan untuk rentang periode terpilih.
     *
     * @return array<string, mixed>
     */
    private function buildReport(ReportFilterRequest $request): array
    {
        [$start, $end] = $request->dateRange();
        $paymentStatus = $request->paymentStatus();

        $payments = Payment::with(['user', 'tenancy.room', 'verifier'])
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('paid_at', [$start, $end])
                    ->orWhere(function ($unpaid) use ($start, $end) {
                        $unpaid->whereNull('paid_at')
                            ->whereDate('due_date', '>=', $start->toDateString())
                            ->whereDate('due_date', '<=', $end->toDateString());
                    });
            })
            ->when($paymentStatus, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $reservations = Reservation::with(['room', 'user'])
            ->whereBetween('created_at', [$start, $end])
            ->latest()
            ->get();

        $lunas = $payments->where('status', 'lunas');
        $menunggu = $payments->where('status', 'menunggu_verifikasi');
        $belumLunas = $payments->whereIn('status', ['belum_bayar', 'ditolak']);

        $tickets = MaintenanceTicket::whereBetween('created_at', [$start, $end])->get();

        return [
            'startDate' => $start,
            'endDate' => $end,
            'paymentStatus' => $paymentStatus,
            'statuses' => Payment::STATUSES,
            'payments' => $payments,
            'reservations' => $reservations,
            'summary' => [
                'total_pembayaran' => $payments->count(),
                'lunas_count' => $lunas->count(),
                'lunas_amount' => (float) $lunas->sum(fn ($p) => (float) $p->amount),
                'menunggu_count' => $menunggu->count(),
                'menunggu_amount' => (float) $menunggu->sum(fn ($p) => (float) $p->amount),
                'belum_lunas_count' => $belumLunas->count(),
                'belum_lunas_amount' => (float) $belumLunas->sum(fn ($p) => (float) $p->amount),
                'total_nominal' => (float) $payments->sum(fn ($p) => (float) $p->amount),
                'reservasi_total' => $reservations->count(),
                'reservasi_disetujui' => $reservations->where('status', 'disetujui')->count(),
                'reservasi_menunggu' => $reservations->where('status', 'menunggu')->count(),
                'reservasi_ditolak' => $reservations->where('status', 'ditolak')->count(),
                'kontrak_baru' => Tenancy::whereDate('start_date', '>=', $start->toDateString())
                    ->whereDate('start_date', '<=', $end->toDateString())
                    ->count(),
                'keluhan_masuk' => $tickets->count(),
                'keluhan_selesai' => $tickets->where('status', 'selesai')->count(),
            ],
            'queryParams' => array_filter([
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'payment_status' => $paymentStatus,
            ], fn ($v) => filled($v)),
        ];
    }
}
