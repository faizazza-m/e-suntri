<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SpkKriteria;
use App\Models\SpkPenilaian;
use App\Models\SpkNilaiCustom;
use App\Models\Santri;

class SpkController extends Controller
{
    private function ensureDefaultKriterias(): void
    {
        $defaults = [
            ['kode' => 'C1', 'nama' => 'Hafalan Baru (Ziyadah)', 'bobot' => 20, 'sifat' => 'benefit'],
            ['kode' => 'C2', 'nama' => 'Pengulangan (Muroja\'ah)', 'bobot' => 15, 'sifat' => 'benefit'],
            ['kode' => 'C3', 'nama' => 'Kualitas Tajwid & Kelancaran', 'bobot' => 15, 'sifat' => 'benefit'],
            ['kode' => 'C4', 'nama' => 'Nilai Akademik / Rapor', 'bobot' => 15, 'sifat' => 'benefit'],
            ['kode' => 'C5', 'nama' => 'Prestasi Santri (Lomba)', 'bobot' => 10, 'sifat' => 'benefit'],
            ['kode' => 'C6', 'nama' => 'Kehadiran / Absensi Santri', 'bobot' => 15, 'sifat' => 'benefit'],
            ['kode' => 'C7', 'nama' => 'Pelanggaran Kedisiplinan', 'bobot' => 10, 'sifat' => 'cost'],
        ];

        foreach ($defaults as $d) {
            SpkKriteria::firstOrCreate(['kode' => $d['kode']], $d);
        }
    }

    private function normalizeCost(float $value, float $min): float
    {
        if ($value == 0) {
            return 1.0;
        }

        $effectiveMin = $min > 0 ? $min : 1;

        return $effectiveMin / ($value + ($min == 0 ? 1 : 0));
    }

    public function index()
    {
        $this->ensureDefaultKriterias();

        $kriterias = SpkKriteria::orderBy('id')->get();

        // Kriteria tambahan (di luar C1-C7) -> nilai diinput manual per santri
        $customKriterias = $kriterias->filter(fn ($k) => !preg_match('/^C[1-7]$/', $k->kode))->values();
        $customDB = SpkNilaiCustom::all()->groupBy('santri_id');
        $maxCustom = [];
        $minCustom = [];
        foreach ($customKriterias as $ck) {
            $maxCustom[$ck->id] = 0;
            $minCustom[$ck->id] = PHP_INT_MAX;
        }
        
        // 2. Ambil data seluruh santri aktif beserta relasi pendukung
        $santris = Santri::with(['setoran', 'kehadirans', 'nilaiAkademik', 'prestasi'])->get();
        $penilaiansDB = SpkPenilaian::all()->keyBy('santri_id');
        
        // Peta konversi nilai huruf/kualitas setoran ke angka
        $nilaiMap = [
            'Mumtaz' => 95,
            'Jayyid Jiddan' => 85,
            'Jayyid' => 75,
            'Maqbul' => 65,
            'Rosib' => 50,
        ];

        // 3. Pengumpulan Data Mentah (X) & Pencarian Min / Max
        $penilaians = [];
        $maxC1 = 0; $maxC2 = 0; $maxC3 = 0; $maxC4 = 0; $maxC5 = 0; $maxC6 = 0;
        $minC7 = 99999;
        
        foreach($santris as $santri) {
            $spkVal = $penilaiansDB->get($santri->id);

            // C1: Capaian Hafalan Baru (Ziyadah)
            $c1_raw = $santri->setoran->where('jenis', 'hafalan_baru')->count();
            if ($spkVal && !is_null($spkVal->c1_nilai)) {
                $c1_raw = (float)$spkVal->c1_nilai;
            }

            // C2: Capaian Muroja'ah
            $c2_raw = $santri->setoran->where('jenis', 'murajaah')->count();
            if ($spkVal && !is_null($spkVal->c2_nilai)) {
                $c2_raw = (float)$spkVal->c2_nilai;
            }

            // C3: Kualitas Tajwid & Kelancaran
            $setoranWithNilai = $santri->setoran->whereNotNull('nilai');
            if ($setoranWithNilai->count() > 0) {
                $totalNilaiSetoran = 0;
                foreach ($setoranWithNilai as $s) {
                    $totalNilaiSetoran += $nilaiMap[$s->nilai] ?? 75;
                }
                $c3_raw = round($totalNilaiSetoran / $setoranWithNilai->count(), 1);
            } else {
                $c3_raw = $spkVal && !is_null($spkVal->c3_nilai) ? (float)$spkVal->c3_nilai : 75;
            }

            // C4: Rata-rata Nilai Akademik
            $avgAkademik = $santri->nilaiAkademik->avg('nilai_akhir');
            $c4_raw = $avgAkademik ? round($avgAkademik, 1) : ($spkVal && !is_null($spkVal->c4_nilai) ? (float)$spkVal->c4_nilai : 0);

            // C5: Prestasi Santri (Lomba/Kejuaraan)
            $prestasiCount = $santri->prestasi ? $santri->prestasi->count() : 0;
            $c5_raw = $spkVal && !is_null($spkVal->c5_nilai) ? (float)$spkVal->c5_nilai : $prestasiCount;

            // C6: Kehadiran / Absensi Santri (%)
            $total_hadir = $santri->kehadirans->where('status', 'hadir')->count();
            $total_absen = $santri->kehadirans->count();
            $c6_calculated = $total_absen > 0 ? round(($total_hadir / $total_absen) * 100, 1) : 100;
            $c6_raw = $spkVal && !is_null($spkVal->c6_nilai) ? (float)$spkVal->c6_nilai : $c6_calculated;

            // C7: Catatan Pelanggaran Kedisiplinan (Cost)
            $c7_raw = $spkVal && !is_null($spkVal->c7_nilai) ? (float)$spkVal->c7_nilai : 0;

            // Update Max Benefit & Min Cost
            if ($c1_raw > $maxC1) $maxC1 = $c1_raw;
            if ($c2_raw > $maxC2) $maxC2 = $c2_raw;
            if ($c3_raw > $maxC3) $maxC3 = $c3_raw;
            if ($c4_raw > $maxC4) $maxC4 = $c4_raw;
            if ($c5_raw > $maxC5) $maxC5 = $c5_raw;
            if ($c6_raw > $maxC6) $maxC6 = $c6_raw;
            if ($c7_raw < $minC7) $minC7 = $c7_raw;

            // Kriteria tambahan
            $customRaw = [];
            $santriCustom = ($customDB->get($santri->id) ?? collect())->keyBy('kriteria_id');
            foreach ($customKriterias as $ck) {
                $val = (float) ($santriCustom->get($ck->id)->nilai ?? 0);
                $customRaw[$ck->id] = $val;
                if ($val > $maxCustom[$ck->id]) $maxCustom[$ck->id] = $val;
                if ($val < $minCustom[$ck->id]) $minCustom[$ck->id] = $val;
            }

            $penilaians[$santri->id] = [
                'nama' => $santri->nama,
                'nis'  => $santri->nis,
                'custom' => $customRaw,
                'c1'   => $c1_raw,
                'c2'   => $c2_raw,
                'c3'   => $c3_raw,
                'c4'   => $c4_raw,
                'c5'   => $c5_raw,
                'c6'   => $c6_raw,
                'c7'   => $c7_raw,
            ];
        }

        // Penanganan anti-division by zero untuk Benefit
        $maxBenefits = [
            'c1' => $maxC1 ?: 1,
            'c2' => $maxC2 ?: 1,
            'c3' => $maxC3 ?: 1,
            'c4' => $maxC4 ?: 1,
            'c5' => $maxC5 ?: 1,
            'c6' => $maxC6 ?: 1,
        ];

        // 4. Normalisasi Matriks (R) & Perhitungan Nilai Preferensi SAW (V)
        $rankings = [];
        $sumBobot = (float) $kriterias->sum('bobot');
        $sumBobot = $sumBobot > 0 ? $sumBobot : 100;

        $defaultWeights = ['C1' => 20, 'C2' => 15, 'C3' => 15, 'C4' => 15, 'C5' => 10, 'C6' => 15, 'C7' => 10];
        $weights = [];
        foreach ($defaultWeights as $kode => $fallback) {
            $weights[$kode] = ($kriterias->firstWhere('kode', $kode)->bobot ?? $fallback) / $sumBobot;
        }

        foreach ($penilaians as $id => $p) {
            $total_skor = 0.0;
            foreach ($maxBenefits as $key => $maxVal) {
                $total_skor += ($p[$key] / $maxVal) * $weights[strtoupper($key)];
            }
            $total_skor += $this->normalizeCost((float) $p['c7'], (float) $minC7) * $weights['C7'];

            foreach ($customKriterias as $ck) {
                $x = (float) ($p['custom'][$ck->id] ?? 0);
                if ($ck->sifat === 'cost') {
                    $min = $minCustom[$ck->id] === PHP_INT_MAX ? 0.0 : (float) $minCustom[$ck->id];
                    $norm = $this->normalizeCost($x, $min);
                } else {
                    $max = $maxCustom[$ck->id] > 0 ? $maxCustom[$ck->id] : 1;
                    $norm = $x / $max;
                }
                $total_skor += $norm * ($ck->bobot / $sumBobot);
            }

            $rankings[] = [
                'id'    => $id,
                'nama'  => $p['nama'],
                'nis'   => $p['nis'],
                'c1'    => $p['c1'],
                'c2'    => $p['c2'],
                'c3'    => $p['c3'],
                'c4'    => $p['c4'],
                'c5'    => $p['c5'],
                'c6'    => $p['c6'],
                'c7'    => $p['c7'],
                'custom' => $p['custom'],
                'total' => round($total_skor, 4)
            ];
        }

        // Urutkan perankingan dari total preferensi tertinggi ke terendah
        usort($rankings, function($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        $totalBobot = $kriterias->sum('bobot');

        return view('admin.spk.index', compact('kriterias', 'customKriterias', 'rankings', 'santris', 'totalBobot'));
    }

    public function updateKriteria(Request $request)
    {
        if ($request->has('bobot')) {
            $total = array_sum($request->bobot);
            if ($total != 100) {
                return back()->with('error', "Total bobot kriteria harus pas 100%. Saat ini berjumlah {$total}%.");
            }

            foreach ($request->bobot as $id => $bobot) {
                SpkKriteria::where('id', $id)->update(['bobot' => (float)$bobot]);
            }
        }
        return back()->with('success', 'Bobot kriteria SPK berhasil diperbarui!');
    }

    public function storeKriteria(Request $request)
    {
        $data = $request->validate([
            'nama'  => 'required|string|max:100',
            'sifat' => 'required|in:benefit,cost',
            'bobot' => 'required|numeric|min:1|max:100',
        ]);

        // Kode otomatis: lanjut dari nomor terbesar (C8, C9, ...)
        $maxNo = SpkKriteria::pluck('kode')
            ->map(fn ($k) => (int) preg_replace('/\D/', '', $k))
            ->max() ?? 7;
        $kode = 'C' . (max($maxNo, 7) + 1);

        SpkKriteria::create([
            'kode'  => $kode,
            'nama'  => $data['nama'],
            'sifat' => $data['sifat'],
            'bobot' => (float) $data['bobot'],
        ]);

        $total = SpkKriteria::sum('bobot');
        $msg = "Kriteria {$kode} ({$data['nama']}) berhasil ditambahkan.";
        if ($total != 100) {
            return back()->with('success', $msg . " Total bobot sekarang {$total}%, sesuaikan bobot agar pas 100%.");
        }
        return back()->with('success', $msg);
    }

    public function destroyKriteria($id)
    {
        $k = SpkKriteria::findOrFail($id);
        if (preg_match('/^C[1-7]$/', $k->kode)) {
            return back()->with('error', "Kriteria bawaan {$k->kode} tidak dapat dihapus.");
        }

        $k->delete(); // nilai custom ikut terhapus (cascade)

        $total = SpkKriteria::sum('bobot');
        $msg = "Kriteria {$k->kode} berhasil dihapus.";
        if ($total != 100) {
            $msg .= " Total bobot sekarang {$total}%, sesuaikan agar pas 100%.";
        }
        return back()->with('success', $msg);
    }

    public function savePenilaian(Request $request)
    {
        // Simpan penyesuaian nilai manual seperti Prestasi (C5) dan Pelanggaran (C7)
        if ($request->has('penilaian')) {
            foreach ($request->penilaian as $santri_id => $data) {
                SpkPenilaian::updateOrCreate(
                    ['santri_id' => $santri_id],
                    [
                        'c5_nilai' => isset($data['c5']) ? (float)$data['c5'] : 0,
                        'c7_nilai' => isset($data['c7']) ? (float)$data['c7'] : 0,
                    ]
                );

                // Nilai kriteria tambahan
                foreach (($data['custom'] ?? []) as $kriteriaId => $nilai) {
                    SpkNilaiCustom::updateOrCreate(
                        ['santri_id' => $santri_id, 'kriteria_id' => $kriteriaId],
                        ['nilai' => is_numeric($nilai) ? (float) $nilai : 0]
                    );
                }
            }
        }

        return back()->with('success', 'Nilai Evaluasi Santri berhasil disimpan & dihitung ulang!');
    }
}
