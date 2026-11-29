@extends('layouts.app')

@section('title', 'SPK Santri Teladan (7 Kriteria SAW)')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                <span>🏆</span> SPK Santri Teladan (Metode SAW)
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                Sistem Pendukung Keputusan Pemilihan Santri Teladan berbasis 7 Kriteria Multi-Faktor (*Simple Additive Weighting*).
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $totalBobot == 100 ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400' }}">
                Total Bobot: {{ $totalBobot }}% {{ $totalBobot == 100 ? '✓ (Valid)' : '⚠️ (Wajib 100%)' }}
            </span>
        </div>
    </div>

    @if(session('success'))
    <div class="p-4 text-sm text-green-800 rounded-xl bg-green-50 dark:bg-green-900/30 dark:text-green-400 border border-green-200 dark:border-green-800 flex items-center gap-2" role="alert">
        <span class="material-symbols-outlined text-[20px]">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 text-sm text-red-800 rounded-xl bg-red-50 dark:bg-red-900/30 dark:text-red-400 border border-red-200 dark:border-red-800 flex items-center gap-2" role="alert">
        <span class="material-symbols-outlined text-[20px]">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        
        <!-- Kolom Kiri: Pengaturan Bobot 7 Kriteria -->
        <div class="xl:col-span-4 space-y-6">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-800/60 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-primary">tune</span>
                        Pengaturan Kriteria SAW
                    </h2>
                </div>
                <div class="p-5">
                    <form action="{{ route('admin.spk.kriteria.update') }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs sm:text-sm text-left text-gray-600 dark:text-gray-400">
                                <thead class="text-[11px] text-gray-700 uppercase bg-gray-50 dark:bg-gray-700/50 dark:text-gray-300">
                                    <tr>
                                        <th class="px-3 py-2.5 rounded-l-lg">Kriteria</th>
                                        <th class="px-3 py-2.5 text-center">Sifat</th>
                                        <th class="px-3 py-2.5 rounded-r-lg text-right w-20">Bobot</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                    @foreach($kriterias as $k)
                                    @php $isCustom = !preg_match('/^C[1-7]$/', $k->kode); @endphp
                                    <tr>
                                        <td class="px-3 py-2.5">
                                            <div class="font-medium text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                                                {{ $k->kode }}
                                                @if($isCustom)
                                                <span class="px-1.5 py-0.5 text-[9px] font-semibold rounded bg-indigo-50 text-indigo-700 border border-indigo-200">Tambahan</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-gray-500 leading-snug">{{ $k->nama }}</div>
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            @if($k->sifat === 'benefit')
                                            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                                Benefit
                                            </span>
                                            @else
                                            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-md bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                                                Pengurangan poin
                                            </span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-right">
                                            <div class="flex items-center justify-end gap-1">
                                                <input type="number" step="1" name="bobot[{{ $k->id }}]" class="w-16 px-2 py-1 text-xs text-right border border-gray-300 rounded-lg focus:ring-primary focus:border-primary dark:bg-gray-700 dark:border-gray-600 dark:text-white" value="{{ $k->bobot }}" min="1" max="100" required>
                                                <span class="text-xs text-gray-400">%</span>
                                                @if($isCustom)
                                                <button type="submit" formaction="{{ route('admin.spk.kriteria.destroy', $k->id) }}" formnovalidate
                                                    onclick="return confirm('Hapus kriteria {{ $k->kode }} - {{ addslashes($k->nama) }}? Nilai santri untuk kriteria ini ikut terhapus.')"
                                                    class="ml-1 text-rose-500 hover:text-rose-700" title="Hapus kriteria">
                                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                                </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button type="submit" class="w-full mt-3 px-4 py-2.5 text-xs sm:text-sm font-medium text-white bg-primary hover:bg-primary-container transition-colors rounded-xl shadow-sm flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            Simpan Perubahan Bobot
                        </button>
                    </form>

                    <!-- Tambah Kriteria Baru -->
                    <form action="{{ route('admin.spk.kriteria.store') }}" method="POST" class="mt-5 p-4 rounded-xl border border-dashed border-primary/40 bg-primary/5 space-y-3">
                        @csrf
                        <p class="text-xs font-semibold text-gray-800 dark:text-gray-100 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px] text-primary">add_circle</span>
                            Tambah Kriteria Baru
                        </p>
                        <input type="text" name="nama" required maxlength="100" placeholder="Nama kriteria (contoh: Kebersihan Kamar)"
                            class="w-full px-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-primary focus:border-primary dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <div class="flex items-center gap-2">
                            <select name="sifat" class="flex-1 px-2 py-2 text-xs border border-gray-300 rounded-lg focus:ring-primary focus:border-primary dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="benefit">Benefit (nilai tinggi = baik)</option>
                                <option value="cost">Pengurangan poin (nilai rendah = baik)</option>
                            </select>
                            <div class="flex items-center gap-1">
                                <input type="number" name="bobot" required min="1" max="100" step="1" placeholder="Bobot"
                                    class="w-16 px-2 py-2 text-xs text-right border border-gray-300 rounded-lg focus:ring-primary focus:border-primary dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <span class="text-xs text-gray-400">%</span>
                            </div>
                        </div>
                        <button type="submit" class="w-full px-3 py-2 text-xs font-medium text-primary border border-primary rounded-lg hover:bg-primary hover:text-white transition-colors flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">add</span>
                            Tambah Kriteria
                        </button>
                        <p class="text-[10px] text-gray-500 leading-snug">Kode dibuat otomatis (C8, C9, ...). Setelah ditambah, atur ulang bobot lain agar total tepat 100%. Nilai tiap santri diisi di tabel sebelah kanan.</p>
                    </form>
                    <!-- Informasi Data Sumber -->
                    <div class="mt-5 p-4 bg-slate-50 dark:bg-gray-700/30 rounded-xl text-[11px] text-gray-600 dark:text-gray-300 space-y-1.5 leading-relaxed border border-gray-100 dark:border-gray-700">
                        <p class="font-semibold text-gray-800 dark:text-gray-100 mb-1 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px] text-blue-500">info</span>
                            Sumber Data Kriteria:
                        </p>
                        <p>• <b>C1 (Ziyadah):</b> Total setoran hafalan baru (*setoran*).</p>
                        <p>• <b>C2 (Muroja'ah):</b> Total pengulangan juz lama (*setoran*).</p>
                        <p>• <b>C3 (Tajwid):</b> Skor rata-rata fashohah & tajwid (*setoran*).</p>
                        <p>• <b>C4 (Akademik):</b> Rata-rata nilai rapor (*nilai_akademik*).</p>
                        <p>• <b>C5 (Prestasi):</b> Skor lomba & kejuaraan (*bisa diedit di tabel*).</p>
                        <p>• <b>C6 (Absensi):</b> Persentase kehadiran santri (*kehadiran*).</p>
                        <p>• <b>C7 (Pelanggaran):</b> Jumlah takzir/pelanggaran (*Pengurangan poin, diinput*).</p>
                        @foreach($customKriterias as $ck)
                        <p>• <b>{{ $ck->kode }} ({{ $ck->nama }}):</b> Nilai diinput manual per santri (*{{ $ck->sifat === 'cost' ? 'Pengurangan poin' : 'Benefit' }}*).</p>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Hasil Perankingan & Input C5 & C7 -->
        <div class="xl:col-span-8">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-amber-500">leaderboard</span>
                            Tabel Penilaian & Leaderboard Santri Teladan
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Nilai C1 s/d C4 & C6 tersinkronisasi otomatis dari database; C5 & C7 dapat diisi langsung.</p>
                    </div>
                </div>

                <div class="p-0">
                    <form action="{{ route('admin.spk.penilaian.save') }}" method="POST">
                        @csrf
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left text-gray-600 dark:text-gray-400">
                                <thead class="text-[11px] text-gray-700 uppercase bg-gray-50 dark:bg-gray-700/50 dark:text-gray-300">
                                    <tr>
                                        <th class="px-4 py-3.5 text-center">Rank</th>
                                        <th class="px-4 py-3.5">Santri</th>
                                        <th class="px-2 py-3.5 text-center" title="Hafalan Baru">C1<br><span class="text-[9px] font-normal text-gray-400">Ziyadah</span></th>
                                        <th class="px-2 py-3.5 text-center" title="Pengulangan Murojaah">C2<br><span class="text-[9px] font-normal text-gray-400">Muroja'ah</span></th>
                                        <th class="px-2 py-3.5 text-center" title="Tajwid & Kelancaran">C3<br><span class="text-[9px] font-normal text-gray-400">Tajwid</span></th>
                                        <th class="px-2 py-3.5 text-center" title="Rata-rata Akademik">C4<br><span class="text-[9px] font-normal text-gray-400">Akademik</span></th>
                                        <th class="px-2 py-3.5 text-center w-20" title="Prestasi / Kejuaraan">C5 ✏️<br><span class="text-[9px] font-normal text-gray-400">Prestasi</span></th>
                                        <th class="px-2 py-3.5 text-center" title="Kehadiran / Absensi">C6<br><span class="text-[9px] font-normal text-gray-400">Absensi</span></th>
                                        <th class="px-2 py-3.5 text-center w-20" title="Poin Pelanggaran (Cost)">C7 ✏️<br><span class="text-[9px] font-normal text-rose-500 font-semibold">Pelanggaran</span></th>
                                        @foreach($customKriterias as $ck)
                                        <th class="px-2 py-3.5 text-center w-20" title="{{ $ck->nama }}">{{ $ck->kode }} ✏️<br><span class="text-[9px] font-normal {{ $ck->sifat === 'cost' ? 'text-rose-500 font-semibold' : 'text-gray-400' }}">{{ \Illuminate\Support\Str::limit($ck->nama, 12) }}</span></th>
                                        @endforeach
                                        <th class="px-4 py-3.5 text-right font-bold">Skor (V)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @forelse($rankings as $index => $r)
                                    <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/40 transition-colors {{ $index == 0 ? 'bg-amber-50/40 dark:bg-amber-900/10' : ($index == 1 ? 'bg-slate-50/50 dark:bg-gray-700/20' : ($index == 2 ? 'bg-orange-50/30 dark:bg-orange-900/10' : '')) }}">
                                        <!-- Rank -->
                                        <td class="px-4 py-3 text-center font-medium">
                                            @if($index == 0)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 font-bold text-sm shadow-xs" title="Juara 1 Teladan">🥇</span>
                                            @elseif($index == 1)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-200 dark:bg-gray-700 text-slate-700 dark:text-gray-200 font-bold text-sm shadow-xs" title="Juara 2">🥈</span>
                                            @elseif($index == 2)
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-orange-100 dark:bg-orange-900/40 text-orange-800 dark:text-orange-300 font-bold text-sm shadow-xs" title="Juara 3">🥉</span>
                                            @else
                                            <span class="text-gray-500 font-semibold">{{ $index + 1 }}</span>
                                            @endif
                                        </td>

                                        <!-- Nama & NIS -->
                                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                            <div class="font-semibold text-xs text-gray-800 dark:text-gray-100">{{ $r['nama'] }}</div>
                                            <div class="text-[10px] text-gray-400">NIS: {{ $r['nis'] ?? '-' }}</div>
                                        </td>

                                        <!-- C1: Ziyadah -->
                                        <td class="px-2 py-3 text-center font-medium text-gray-700 dark:text-gray-300">
                                            {{ $r['c1'] }}
                                        </td>

                                        <!-- C2: Murojaah -->
                                        <td class="px-2 py-3 text-center font-medium text-gray-700 dark:text-gray-300">
                                            {{ $r['c2'] }}
                                        </td>

                                        <!-- C3: Tajwid -->
                                        <td class="px-2 py-3 text-center font-medium text-gray-700 dark:text-gray-300">
                                            {{ $r['c3'] }}
                                        </td>

                                        <!-- C4: Akademik -->
                                        <td class="px-2 py-3 text-center font-medium text-gray-700 dark:text-gray-300">
                                            {{ $r['c4'] }}
                                        </td>

                                        <!-- C5: Prestasi (Editable) -->
                                        <td class="px-2 py-3 text-center">
                                            <input type="number" step="1" name="penilaian[{{ $r['id'] }}][c5]" class="w-14 px-1.5 py-1 text-xs text-center border border-gray-300 rounded-lg focus:ring-primary focus:border-primary dark:bg-gray-700 dark:border-gray-600 dark:text-white" value="{{ $r['c5'] }}" min="0">
                                        </td>

                                        <!-- C6: Absensi -->
                                        <td class="px-2 py-3 text-center font-medium text-gray-700 dark:text-gray-300">
                                            <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $r['c6'] >= 85 ? 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">
                                                {{ $r['c6'] }}%
                                            </span>
                                        </td>

                                        <!-- C7: Pelanggaran (Cost, Editable) -->
                                        <td class="px-2 py-3 text-center">
                                            <input type="number" step="1" name="penilaian[{{ $r['id'] }}][c7]" class="w-14 px-1.5 py-1 text-xs text-center border border-rose-300 dark:border-rose-700 rounded-lg focus:ring-rose-500 focus:border-rose-500 dark:bg-gray-700 dark:text-rose-300 text-rose-700 font-semibold" value="{{ $r['c7'] }}" min="0">
                                        </td>

                                        @foreach($customKriterias as $ck)
                                        <td class="px-2 py-3 text-center">
                                            <input type="number" step="any" min="0" name="penilaian[{{ $r['id'] }}][custom][{{ $ck->id }}]" class="w-14 px-1.5 py-1 text-xs text-center border border-indigo-300 rounded-lg focus:ring-primary focus:border-primary dark:bg-gray-700 dark:border-gray-600 dark:text-white" value="{{ $r['custom'][$ck->id] ?? 0 }}">
                                        </td>
                                        @endforeach

                                        <!-- Skor Akhir SAW (V) -->
                                        <td class="px-4 py-3 text-right">
                                            <span class="text-xs font-bold {{ $index < 3 ? 'text-primary dark:text-primary-fixed text-sm' : 'text-gray-800 dark:text-gray-200' }}">
                                                {{ number_format($r['total'], 4) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="{{ 10 + $customKriterias->count() }}" class="px-6 py-8 text-center text-gray-500">
                                            Belum ada data santri aktif untuk dinilai.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Footer Form Button -->
                        <div class="p-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50 flex flex-col sm:flex-row items-center justify-between gap-3">
                            <span class="text-[11px] text-gray-500">
                                💡 Ubah nilai <b>C5 (Prestasi)</b>, <b>C7 (Pelanggaran)</b>{{ $customKriterias->count() ? ' atau kriteria tambahan' : '' }} lalu tekan tombol simpan untuk menghitung ulang perankingan.
                            </span>
                            <button type="submit" class="w-full sm:w-auto px-5 py-2 text-xs sm:text-sm font-semibold text-white bg-primary hover:bg-primary-container transition-all rounded-xl shadow-sm flex items-center justify-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px]">sync</span>
                                Simpan Nilai & Hitung Ulang SAW
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
