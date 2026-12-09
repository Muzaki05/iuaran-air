<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $bulan = $request->input('bulan', (int) date('m'));
        $tahun = $request->input('tahun', (int) date('Y'));
        $periode = (int) $request->input('periode', 6); // 1, 3, 6, atau 12 bulan

        if (!in_array($periode, [1, 3, 6, 12], true)) {
            $periode = 6;
        }

        $query = $this->filteredPayments($request);

        $pembayarans = (clone $query)
            ->latest('pembayaran.waktu_bayar')
            ->paginate(10)
            ->withQueryString();

        // Statistik kartu atas
        $totalPemasukan = (clone $query)->sum('pembayaran.jumlah_bayar');

        $sudahBayarKK = Pembayaran::join('tagihan', 'pembayaran.tagihan_id', '=', 'tagihan.id')
            ->where('pembayaran.status', 'berhasil')
            ->when(!empty($bulan) && $bulan !== 'all', fn ($q) => $q->whereMonth('pembayaran.waktu_bayar', (int) $bulan))
            ->when(!empty($tahun), fn ($q) => $q->whereYear('pembayaran.waktu_bayar', (int) $tahun))
            ->distinct('tagihan.warga_id')
            ->count('tagihan.warga_id');

        $tagihanPeriodeQuery = Tagihan::query()
            ->when(!empty($bulan) && $bulan !== 'all', fn ($q) => $q->whereMonth('created_at', (int) $bulan))
            ->when(!empty($tahun), fn ($q) => $q->whereYear('created_at', (int) $tahun));

        $totalTagihanBulanIni = (clone $tagihanPeriodeQuery)->sum('nominal');

        $belumBayarTagihanCount = (clone $tagihanPeriodeQuery)
            ->whereIn('status', ['belum_bayar', 'terlambat'])
            ->count();

        $totalTagihanCount = (clone $tagihanPeriodeQuery)->count();

        $persentaseLunas = $totalTagihanCount > 0
            ? min(100, round(($sudahBayarKK / $totalTagihanCount) * 100))
            : 0;

        // Data grafik Pemasukan vs Tunggakan sesuai filter tahun & bulan
        $anchorBulan = (!empty($bulan) && $bulan !== 'all') ? (int) $bulan : (int) date('m');
        $anchorTahun = !empty($tahun) ? (int) $tahun : (int) date('Y');

        $grafikBulan = [];
        $grafikPemasukan = [];
        $grafikTunggakan = [];

        for ($i = $periode - 1; $i >= 0; $i--) {
            $tanggal = \Carbon\Carbon::createFromDate($anchorTahun, $anchorBulan, 1)->subMonths($i);
            $grafikBulan[] = $tanggal->translatedFormat('M');

            $pemasukanBulan = Pembayaran::where('status', 'berhasil')
                ->whereYear('waktu_bayar', $tanggal->year)
                ->whereMonth('waktu_bayar', $tanggal->month)
                ->sum('jumlah_bayar');

            $tunggakanBulan = Tagihan::whereIn('status', ['belum_bayar', 'terlambat'])
                ->whereYear('created_at', $tanggal->year)
                ->whereMonth('created_at', $tanggal->month)
                ->sum('nominal');

            $grafikPemasukan[] = (float) $pemasukanBulan;
            $grafikTunggakan[] = (float) $tunggakanBulan;
        }

        return view('laporan.index', compact(
            'pembayarans',
            'totalPemasukan',
            'sudahBayarKK',
            'belumBayarTagihanCount',
            'totalTagihanBulanIni',
            'persentaseLunas',
            'bulan',
            'tahun',
            'periode',
            'grafikBulan',
            'grafikPemasukan',
            'grafikTunggakan'
        ));
    }

    public function exportExcel(Request $request)
    {
        $report = $this->reportExportData($request);
        $spreadsheet = new Spreadsheet();
        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Ringkasan');
        $summary->mergeCells('A1:B1');
        $summary->setCellValue('A1', 'LAPORAN KEUANGAN IURAN AIR');
        $summary->setCellValue('A2', 'Periode');
        $summary->setCellValue('B2', $report['periodeLabel'].' '.$report['tahun']);
        $summary->setCellValue('A4', 'Total pemasukan');
        $summary->setCellValue('B4', $report['totalPemasukan']);
        $summary->setCellValue('A5', 'Jumlah transaksi');
        $summary->setCellValue('B5', $report['pembayarans']->count());
        $summary->setCellValue('A6', 'Warga yang membayar');
        $summary->setCellValue('B6', $report['sudahBayarKK']);
        $summary->getStyle('A1:B1')->getFont()->setBold(true)->setSize(14);
        $summary->getStyle('A4:A6')->getFont()->setBold(true);
        $summary->getStyle('B4')->getNumberFormat()->setFormatCode('#,##0');
        $summary->getColumnDimension('A')->setWidth(26);
        $summary->getColumnDimension('B')->setWidth(24);

        $details = $spreadsheet->createSheet();
        $details->setTitle('Rincian Transaksi');
        $details->fromArray([[
            'No',
            'Tanggal Bayar',
            'Nama Warga',
            'NIK',
            'Bulan / Periode',
            'Tahun',
            'Jumlah (Rp)',
            'Metode',
            'Status',
        ]], null, 'A1');

        foreach ($report['pembayarans'] as $index => $pembayaran) {
            $warga = $pembayaran->tagihan?->warga;
            $row = $index + 2;
            $details->fromArray([[
                $index + 1,
                $pembayaran->waktu_bayar
                    ? \Carbon\Carbon::parse($pembayaran->waktu_bayar)->format('d-m-Y')
                    : '-',
                $warga?->nama_kepala_keluarga ?? '-',
                $warga?->nik ?? '-',
                $pembayaran->tagihan?->bulan_label ?? '-',
                $pembayaran->tagihan?->tahun ?? '-',
                (float) $pembayaran->jumlah_bayar,
                $pembayaran->metode === 'cash' ? 'Tunai' : 'QRIS',
                'Lunas',
            ]], null, 'A'.$row);
            $details->setCellValueExplicit('D'.$row, $warga?->nik ?? '-', DataType::TYPE_STRING);
        }

        $lastRow = max(1, $report['pembayarans']->count() + 1);
        $details->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $details->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1D4ED8');
        $details->getStyle('A1:I'.$lastRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $details->getStyle('G2:G'.$lastRow)->getNumberFormat()->setFormatCode('#,##0');
        $details->getColumnDimension('A')->setWidth(8);
        $details->getColumnDimension('B')->setWidth(18);
        $details->getColumnDimension('C')->setWidth(28);
        $details->getColumnDimension('D')->setWidth(20);
        $details->getColumnDimension('E')->setWidth(20);
        $details->getColumnDimension('F')->setWidth(12);
        $details->getColumnDimension('G')->setWidth(20);
        $details->getColumnDimension('H')->setWidth(15);
        $details->getColumnDimension('I')->setWidth(15);
        $details->freezePane('A2');
        $details->setAutoFilter('A1:I'.$lastRow);
        $details->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
        $details->getPageSetup()->setFitToPage(true);

        $filename = $this->exportFilename($request, 'xlsx');

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $report = $this->reportExportData($request);
        $options = new Options;
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('laporan.pdf', $report)->render());
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->exportFilename($request, 'pdf').'"',
        ]);
    }

    private function filteredPayments(Request $request): Builder
    {
        $query = Pembayaran::with(['tagihan.warga', 'petugas'])
            ->where('pembayaran.status', 'berhasil');
        $bulan = $request->input('bulan', (int) date('m'));
        $tahun = $request->input('tahun', (int) date('Y'));

        if (! empty($bulan) && $bulan !== 'all') {
            $query->whereMonth('pembayaran.waktu_bayar', (int) $bulan);
        }

        if (! empty($tahun)) {
            $query->whereYear('pembayaran.waktu_bayar', (int) $tahun);
        }

        return $query;
    }

    private function reportExportData(Request $request): array
    {
        $pembayarans = $this->filteredPayments($request)
            ->latest('pembayaran.waktu_bayar')
            ->get();

        return [
            'pembayarans' => $pembayarans,
            'totalPemasukan' => $pembayarans->sum('jumlah_bayar'),
            'sudahBayarKK' => $pembayarans
                ->pluck('tagihan.warga_id')
                ->filter()
                ->unique()
                ->count(),
            'periodeLabel' => $this->periodeLabel($request->input('bulan', (int) date('m'))),
            'tahun' => $request->input('tahun', (int) date('Y')),
            'tanggalCetak' => now()->translatedFormat('d F Y H:i'),
        ];
    }

    private function periodeLabel(string|int $bulan): string
    {
        return (string) $bulan === 'all'
            ? 'Semua bulan'
            : \Carbon\Carbon::create()->month((int) $bulan)->translatedFormat('F');
    }

    private function exportFilename(Request $request, string $extension): string
    {
        $bulan = $request->input('bulan', (int) date('m'));
        $periode = (string) $bulan === 'all'
            ? 'semua-bulan'
            : sprintf('%02d', (int) $bulan);
        $tahun = $request->input('tahun', (int) date('Y'));

        return "laporan-keuangan-{$periode}-{$tahun}.{$extension}";
    }
}