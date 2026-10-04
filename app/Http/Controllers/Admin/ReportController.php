<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Santri;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        $santris = Santri::with(['kehadiran', 'setoran'])->where('status', 'aktif')->get();

        $data = [];
        foreach ($santris as $santri) {
            $hadir = $santri->kehadiran->where('status', 'hadir')->count();
            $sakit = $santri->kehadiran->where('status', 'sakit')->count();
            $izin = $santri->kehadiran->where('status', 'izin')->count();
            $alpha = $santri->kehadiran->where('status', 'alpha')->count();

            $hafalanBaru = $santri->setoran->where('jenis', 'hafalan_baru')->count();
            $murojaah = $santri->setoran->whereIn('jenis', ['murajaah', 'tasmi'])->count();
            $totalSetoran = $hafalanBaru + $murojaah;

            $data[] = [
                'nama' => $santri->nama,
                'nis' => $santri->nis,
                'hadir' => $hadir,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpha' => $alpha,
                'hafalan_baru' => $hafalanBaru,
                'murojaah' => $murojaah,
                'total_setoran' => $totalSetoran,
            ];
        }

        return $data;
    }

    public function downloadMd()
    {
        $data = $this->index();
        $md = "# Laporan Rekapitulasi Santri\n\n";
        $md .= "| NIS | Nama Santri | Hadir | Sakit | Izin | Alpha | Hafalan Baru (Halaman/Kali) | Murojaah (Halaman/Kali) | Total Setoran |\n";
        $md .= "|---|---|---|---|---|---|---|---|---|\n";
        
        foreach ($data as $row) {
            $md .= "| {$row['nis']} | {$row['nama']} | {$row['hadir']} | {$row['sakit']} | {$row['izin']} | {$row['alpha']} | {$row['hafalan_baru']} | {$row['murojaah']} | {$row['total_setoran']} |\n";
        }

        return response($md)
            ->header('Content-Type', 'text/markdown')
            ->header('Content-Disposition', 'attachment; filename="readmi.md"');
    }

    public function downloadPdf()
    {
        $data = $this->index();
        
        $html = '<h1 style="text-align:center;">Laporan Rekapitulasi Santri</h1>';
        $html .= '<table border="1" cellpadding="5" cellspacing="0" style="width:100%; border-collapse:collapse; font-family:sans-serif; font-size:12px;">';
        $html .= '<tr style="background-color:#f2f2f2;">
            <th>NIS</th>
            <th>Nama Santri</th>
            <th>Hadir</th>
            <th>Sakit</th>
            <th>Izin</th>
            <th>Alpha</th>
            <th>Hafalan Baru</th>
            <th>Murojaah</th>
            <th>Total Setoran</th>
        </tr>';

        foreach ($data as $row) {
            $html .= "<tr>
                <td>{$row['nis']}</td>
                <td>{$row['nama']}</td>
                <td style='text-align:center;'>{$row['hadir']}</td>
                <td style='text-align:center;'>{$row['sakit']}</td>
                <td style='text-align:center;'>{$row['izin']}</td>
                <td style='text-align:center;'>{$row['alpha']}</td>
                <td style='text-align:center;'>{$row['hafalan_baru']}</td>
                <td style='text-align:center;'>{$row['murojaah']}</td>
                <td style='text-align:center;'>{$row['total_setoran']}</td>
            </tr>";
        }
        $html .= '</table>';

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'landscape');
        return $pdf->download('laporan_santri.pdf');
    }
}
