<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Santri;
use App\Models\User;
use App\Models\Setoran;
use App\Models\Kehadiran;
use App\Models\NilaiAkademik;
use App\Models\MataPelajaran;
use Faker\Factory as Faker;
use Carbon\Carbon;

class AdditionalDataSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('id_ID');
        $santris = Santri::all();
        
        $musyrifs = User::where('role_id', 2)->get();
        if($musyrifs->isEmpty()) {
            $musyrif = User::first();
        } else {
            $musyrif = $musyrifs->first();
        }
        
        $mapels = MataPelajaran::all();

        foreach ($santris as $santri) {
            // Setoran
            for ($i = 1; $i <= 5; $i++) {
                Setoran::create([
                    'santri_id' => $santri->id,
                    'musyrif_id' => $musyrifs->isNotEmpty() ? $musyrifs->random()->id : $musyrif->id,
                    'tanggal' => Carbon::now()->subDays($i),
                    'jenis' => $faker->randomElement(['hafalan_baru', 'murajaah', 'tasmi']),
                    'surah' => $faker->randomElement(['Al-Baqarah', 'Ali Imran', 'An-Nisa', 'Al-Maidah', 'Al-Kahf', 'Ya-Sin', 'Al-Mulk', 'An-Naba']),
                    'juz' => (string) $faker->numberBetween(1, 30),
                    'ayat_dari' => $faker->numberBetween(1, 10),
                    'ayat_sampai' => $faker->numberBetween(11, 20),
                    'nilai' => $faker->randomElement(['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Maqbul', 'Rosib']),
                    'catatan' => 'Lancar',
                ]);
            }

            // Kehadiran
            for ($i = 1; $i <= 5; $i++) {
                Kehadiran::create([
                    'santri_id' => $santri->id,
                    'tanggal' => Carbon::now()->subDays($i),
                    'status' => $faker->randomElement(['hadir', 'sakit', 'izin', 'alpha']),
                    'keterangan' => 'Keterangan ' . $faker->word,
                    'dicatat_oleh' => $musyrif->id,
                ]);
            }

            // Nilai Akademik
            if ($mapels->isNotEmpty()) {
                foreach ($mapels as $mapel) {
                    $nilai_harian = $faker->numberBetween(70, 100);
                    $nilai_uas = $faker->numberBetween(70, 100);
                    $nilai_akhir = ($nilai_harian + $nilai_uas) / 2;
                    
                    if ($nilai_akhir >= 90) $predikat = 'A';
                    elseif ($nilai_akhir >= 80) $predikat = 'B';
                    elseif ($nilai_akhir >= 70) $predikat = 'C';
                    else $predikat = 'D';

                    NilaiAkademik::create([
                        'santri_id' => $santri->id,
                        'mapel_id' => $mapel->id,
                        'semester' => 1,
                        'tahun_ajaran' => '2025/2026',
                        'nilai_harian' => $nilai_harian,
                        'nilai_uas' => $nilai_uas,
                        'nilai_akhir' => $nilai_akhir,
                        'predikat' => $predikat,
                        'created_at' => now(),
                    ]);
                }
            }
        }
    }
}
