<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Models\Santri;
use App\Models\User;
use App\Models\Setoran;
use App\Models\Kehadiran;
use App\Models\LaporanGuru;

class UpdateNov2026DummySeeder extends Seeder
{
    /**
     * Tambah data dummy lanjutan dari tanggal terakhir (2026-10-20) hingga 2026-11-14.
     */
    public function run(): void
    {
        $endDate = Carbon::parse('2026-11-14');

        // Ambil santri beserta halaqoh untuk mengetahui musyrif pengampunya
        $santris = Santri::with('halaqoh')->where('status', 'aktif')->get();
        $musyrifIds = User::where('role_id', 2)->pluck('id')->toArray();
        if (empty($musyrifIds)) {
            $musyrifIds = [User::first()->id];
        }

        // 1. Kehadiran: mulai dari max(tanggal) + 1 hari sampai 2026-11-14
        $lastKehadiran = Kehadiran::max('tanggal');
        $startKehadiran = $lastKehadiran
            ? Carbon::parse($lastKehadiran)->addDay()
            : Carbon::parse('2026-10-21');

        if ($startKehadiran->lte($endDate)) {
            $periodKehadiran = CarbonPeriod::create($startKehadiran, $endDate);
            $statusWeights = [
                'hadir', 'hadir', 'hadir', 'hadir', 'hadir', 'hadir', 'hadir', 'hadir',
                'izin',
                'sakit',
                'alpha',
            ];
            $keteranganMap = [
                'hadir' => [
                    'Hadir halaqoh Al-Qur\'an dan sholat berjamaah tepat waktu.',
                    'Mengikuti KBM dan setoran pagi dengan tertib.',
                    'Hadir penuh pada seluruh kegiatan pesantren hari ini.',
                ],
                'izin' => [
                    'Izin urusan keluarga (diketahui wali dan musyrif).',
                    'Izin mengikuti perwakilan lomba pesantren.',
                ],
                'sakit' => [
                    'Istirahat di posko kesehatan (demam & flu).',
                    'Kurang enak badan, dirawat di asrama.',
                ],
                'alpha' => [
                    'Tidak hadir tanpa keterangan saat apel pagi.',
                ],
            ];

            foreach ($periodKehadiran as $date) {
                $tglStr = $date->format('Y-m-d');
                foreach ($santris as $santri) {
                    $exists = Kehadiran::where('santri_id', $santri->id)
                        ->where('tanggal', $tglStr)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $status = $statusWeights[array_rand($statusWeights)];
                    $ketList = $keteranganMap[$status];
                    $musyrifId = $santri->halaqoh->musyrif_id ?? $musyrifIds[array_rand($musyrifIds)];

                    DB::table('kehadiran')->insert([
                        'santri_id' => $santri->id,
                        'tanggal' => $tglStr,
                        'status' => $status,
                        'keterangan' => $ketList[array_rand($ketList)],
                        'dicatat_oleh' => $musyrifId,
                        'created_at' => $tglStr . ' 06:00:00',
                    ]);
                }
            }
        }

        // 2. Setoran Tahfizh: mulai dari max(tanggal) + 1 hari sampai 2026-11-14
        $lastSetoran = Setoran::max('tanggal');
        $startSetoran = $lastSetoran
            ? Carbon::parse($lastSetoran)->addDay()
            : Carbon::parse('2026-10-21');

        if ($startSetoran->lte($endDate)) {
            $periodSetoran = CarbonPeriod::create($startSetoran, $endDate);
            $surahList = [
                ['surah' => 'Al-Baqarah', 'juz' => 1],
                ['surah' => 'Ali Imran', 'juz' => 3],
                ['surah' => 'An-Nisa', 'juz' => 5],
                ['surah' => 'Al-Maidah', 'juz' => 6],
                ['surah' => 'Al-Anfal', 'juz' => 9],
                ['surah' => 'Yusuf', 'juz' => 12],
                ['surah' => 'Al-Kahfi', 'juz' => 15],
                ['surah' => 'Maryam', 'juz' => 16],
                ['surah' => 'Al-Anbiya', 'juz' => 17],
                ['surah' => 'Luqman', 'juz' => 21],
                ['surah' => 'Ya-Sin', 'juz' => 22],
                ['surah' => 'Al-Mulk', 'juz' => 29],
                ['surah' => 'An-Naba', 'juz' => 30],
            ];
            $jenisPool = ['hafalan_baru', 'hafalan_baru', 'murajaah', 'murajaah', 'tasmi'];
            $nilaiPool = ['Mumtaz', 'Mumtaz', 'Jayyid Jiddan', 'Jayyid Jiddan', 'Jayyid', 'Maqbul'];
            $catatanMap = [
                'Mumtaz' => 'Alhamdulillah bacaan sangat lancar, tajwid fashohah mutqin.',
                'Jayyid Jiddan' => 'Sangat baik, lanjutkan hafalan ke lembar berikutnya.',
                'Jayyid' => 'Lancar, perhatikan kembali panjang pendek mad dan ghunnah.',
                'Maqbul' => 'Cukup baik, perlu murojaah ulang sebelum menambah ayat baru.',
            ];

            foreach ($periodSetoran as $date) {
                // Hari Jumat libur setoran rutin
                if ($date->isFriday()) {
                    continue;
                }
                $tglStr = $date->format('Y-m-d');

                foreach ($santris as $santri) {
                    // ~80% santri menyetor tiap hari aktif
                    if (rand(1, 10) > 8) {
                        continue;
                    }

                    $picked = $surahList[array_rand($surahList)];
                    $ayatDari = rand(1, 40);
                    $ayatSampai = $ayatDari + rand(6, 15);
                    $nilai = $nilaiPool[array_rand($nilaiPool)];
                    $musyrifId = $santri->halaqoh->musyrif_id ?? $musyrifIds[array_rand($musyrifIds)];

                    DB::table('setoran')->insert([
                        'santri_id' => $santri->id,
                        'musyrif_id' => $musyrifId,
                        'tanggal' => $tglStr,
                        'jenis' => $jenisPool[array_rand($jenisPool)],
                        'surah' => $picked['surah'],
                        'juz' => $picked['juz'],
                        'ayat_dari' => $ayatDari,
                        'ayat_sampai' => $ayatSampai,
                        'nilai' => $nilai,
                        'catatan' => $catatanMap[$nilai],
                        'created_at' => $tglStr . ' 07:00:00',
                    ]);
                }
            }
        }

        // 3. Laporan Guru: mulai dari max(tanggal) + 1 hari sampai 2026-11-14
        $lastLaporan = LaporanGuru::max('tanggal');
        $startLaporan = $lastLaporan
            ? Carbon::parse($lastLaporan)->addDay()
            : Carbon::parse('2026-10-20');

        if ($startLaporan->lte($endDate)) {
            $periodLaporan = CarbonPeriod::create($startLaporan, $endDate);
            $guruPairs = DB::table('laporan_gurus')
                ->select('guru_id', 'kelas', 'mata_pelajaran')
                ->distinct()
                ->get()
                ->toArray();

            $materiTemplates = [
                'Nahwu' => ['I\'rab Isim dan Fi\'il', 'Pembahasan Mubtada dan Khabar', 'Kaedah Isim Inna wa Akhwatuha'],
                'Matematika' => ['Persamaan Linear Satu Variabel', 'Perbandingan Senilai dan Berbalik Nilai', 'Aritmatika Sosial'],
                'Fiqih' => ['Tata Cara Thaharah & Wudhu', 'Syarat Sah dan Rukun Sholat', 'Fiqih Zakat Fitrah dan Mal'],
                'Bahasa Arab' => ['Muhadatsah Yaumiyyah di Asrama', 'Latihan Qira\'ah dan Kosakata Baru', 'Penyusunan Jumlah Mufidah'],
                'Hadist' => ['Hadist Arba\'in ke-1: Niat', 'Adab Menuntut Ilmu dalam Hadist', 'Keutamaan Akhlak Mulia'],
                'Aqidah' => ['Makna Dua Kalimat Syahadat', 'Beriman kepada Kitab-Kitab Allah', 'Mengenal Sifat Wajib bagi Allah'],
                'Adab & Akhlak' => ['Adab Santri Terhadap Guru dan Orang Tua', 'Menjaga Lisan dan Pergaulan', 'Kedisiplinan Waktu di Pesantren'],
                'Bahasa Inggris' => ['Daily Conversation & Vocabulary', 'Simple Present Tense Practice', 'Reading Comprehension'],
                'IPTEK' => ['Pengenalan Dasar Logika Algoritma', 'Pemanfaatan Teknologi untuk Edukasi', 'Dasar-Dasar Sains Terapan'],
            ];

            $isiPool = [
                'Pembelajaran berjalan tertib dan khidmat. Seluruh santri menyimak penjelasan dengan seksama dan aktif menjawab kuis.',
                'Penyampaian materi pokok bab ini tuntas. Dilanjutkan dengan latihan soal mandiri dan diskusi antar kelompok santri.',
                'Antusiasme santri sangat baik. Evaluasi pemahaman di akhir sesi menunjukkan mayoritas santri telah menguasai materi.',
            ];

            if (!empty($guruPairs)) {
                foreach ($periodLaporan as $date) {
                    if ($date->isFriday()) {
                        continue;
                    }
                    $tglStr = $date->format('Y-m-d');

                    // Ambil 2-3 laporan guru acak per hari aktif
                    $countToday = rand(2, 3);
                    for ($i = 0; $i < $countToday; $i++) {
                        $pair = $guruPairs[array_rand($guruPairs)];
                        $mapel = $pair->mata_pelajaran;
                        $materiOptions = $materiTemplates[$mapel] ?? ['Pendalaman Materi ' . $mapel];

                        LaporanGuru::create([
                            'guru_id' => $pair->guru_id,
                            'tanggal' => $tglStr,
                            'kelas' => $pair->kelas,
                            'mata_pelajaran' => $mapel,
                            'materi' => $materiOptions[array_rand($materiOptions)],
                            'isi_laporan' => $isiPool[array_rand($isiPool)],
                            'status' => $date->gte(Carbon::parse('2026-11-12')) ? 'menunggu' : 'dibaca',
                            'created_at' => $tglStr . ' 13:00:00',
                            'updated_at' => $tglStr . ' 13:00:00',
                        ]);
                    }
                }
            }
        }
    }
}
