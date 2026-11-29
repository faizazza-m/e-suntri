<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Santri;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Resolve rentang tanggal dan label berdasarkan pilihan periode (minggu, bulan, semester).
     */
    private function resolvePeriod(string $periode): array
    {
        $now = Carbon::now();
        $endDate = $now->copy()->endOfDay();

        switch ($periode) {
            case 'minggu':
                $startDate = $now->copy()->startOfWeek()->startOfDay();
                $title = 'Laporan Mingguan';
                $slug = 'Mingguan';
                break;

            case 'bulan':
                $startDate = $now->copy()->startOfMonth()->startOfDay();
                $title = 'Laporan Bulanan';
                $slug = 'Bulanan';
                break;

            case 'semester':
            default:
                // Semester Ganjil: Juli - Desember, Semester Genap: Januari - Juni
                if ($now->month >= 7) {
                    $startDate = Carbon::create($now->year, 7, 1)->startOfDay();
                    $title = 'Laporan Semester Ganjil';
                } else {
                    $startDate = Carbon::create($now->year, 1, 1)->startOfDay();
                    $title = 'Laporan Semester Genap';
                }
                $slug = 'Semester';
                break;
        }

        $label = $startDate->locale('id')->isoFormat('D MMMM YYYY') . ' s/d ' . $endDate->locale('id')->isoFormat('D MMMM YYYY');

        return [
            'start' => $startDate->format('Y-m-d'),
            'end'   => $endDate->format('Y-m-d'),
            'title' => $title,
            'label' => $label,
            'slug'  => $slug,
        ];
    }

    public function index(string $periode = 'semester')
    {
        $periodInfo = $this->resolvePeriod($periode);
        $startStr = $periodInfo['start'];
        $endStr = $periodInfo['end'];

        $santris = Santri::with([
                'kehadirans' => fn ($q) => $q->whereBetween('tanggal', [$startStr, $endStr]),
                'setoran' => fn ($q) => $q->whereBetween('tanggal', [$startStr, $endStr]),
                'halaqoh',
                'hafalan',
            ])
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        $data = [];
        foreach ($santris as $santri) {
            $hadir = $santri->kehadirans->where('status', 'hadir')->count();
            $sakit = $santri->kehadirans->where('status', 'sakit')->count();
            $izin  = $santri->kehadirans->where('status', 'izin')->count();
            $alpha = $santri->kehadirans->where('status', 'alpha')->count();
            $totalPresensi = $hadir + $sakit + $izin + $alpha;

            $hafalanBaru = $santri->setoran->where('jenis', 'hafalan_baru')->count();
            $murojaah    = $santri->setoran->whereIn('jenis', ['murajaah', 'tasmi'])->count();
            $totalSetoran = $hafalanBaru + $murojaah;

            $data[] = [
                'nama'             => $santri->nama,
                'nis'              => $santri->nis,
                'halaqoh'          => $santri->halaqoh->nama ?? '-',
                'juz_selesai'      => $santri->hafalan->juz_selesai ?? 0,
                'hadir'            => $hadir,
                'sakit'            => $sakit,
                'izin'             => $izin,
                'alpha'            => $alpha,
                'persen_kehadiran' => $totalPresensi > 0 ? round(($hadir / $totalPresensi) * 100, 1) : 100,
                'hafalan_baru'     => $hafalanBaru,
                'murojaah'         => $murojaah,
                'total_setoran'    => $totalSetoran,
            ];
        }

        return [
            'rows'       => $data,
            'periodInfo' => $periodInfo,
        ];
    }

    public function downloadPdf(Request $request)
    {
        $periode = $request->query('periode', 'semester');
        if (!in_array($periode, ['minggu', 'bulan', 'semester'], true)) {
            $periode = 'semester';
        }

        $result = $this->index($periode);
        $data = $result['rows'];
        $periodInfo = $result['periodInfo'];

        $pdf = Pdf::loadView('admin.reports.santri_pdf', compact('data', 'periodInfo'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Laporan_Rekapitulasi_Santri_' . $periodInfo['slug'] . '_' . date('Ymd_His') . '.pdf');
    }
}
