<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\WaliSantri;
use App\Models\Santri;
use Illuminate\Support\Facades\Auth;

class WaliController extends Controller
{
    public function dashboard()
    {
        // Ambil data wali santri dari user yang login
        $wali = WaliSantri::where('user_id', Auth::id())->first();

        // Jika tidak ditemukan record wali santri, berikan error
        if (!$wali) {
            abort(403, 'Anda belum terdaftar sebagai wali santri.');
        }

        // Ambil data santri yang terhubung dengan wali ini
        // Asumsi: wali bisa punya lebih dari 1 anak, tapi di database saat ini `wali_santri` punya `santri_id`.
        // Idealnya wali bisa banyak anak, tapi struktur DB: wali_santri belongsTo santri.
        // Cek struktur DB: CREATE TABLE wali_santri ( id, user_id, santri_id, ... )
        // Berarti satu record wali_santri berelasi ke 1 santri.
        // Jika 1 user wali punya 2 anak, dia punya 2 record wali_santri?
        // Mari kita query semua wali_santri milik user ini untuk ambil santri-santrinya.
        $waliRecords = WaliSantri::where('user_id', Auth::id())->get();
        $santriIds = $waliRecords->pluck('santri_id');

        $santris = Santri::with(['kelas', 'halaqoh.musyrif', 'hafalan'])
            ->whereIn('id', $santriIds)
            ->get();

        $stats = [];
        foreach ($santris as $s) {
            // Tagihan
            $totalTagihan = \App\Models\Tagihan::where('santri_id', $s->id)
                ->where('status', 'belum')
                ->sum('nominal');

            // Hafalan
            $juzSelesai = $s->hafalan->juz_selesai ?? 0;

            // Kehadiran (Bulan Ini)
            $totalHari = \App\Models\Kehadiran::where('santri_id', $s->id)
                ->whereMonth('tanggal', now()->month)
                ->count();
            
            $hadir = \App\Models\Kehadiran::where('santri_id', $s->id)
                ->whereMonth('tanggal', now()->month)
                ->where('status', 'hadir')
                ->count();
            
            $persentaseHadir = $totalHari > 0 ? round(($hadir / $totalHari) * 100) : 100;

            $stats[$s->id] = [
                'tagihan' => $totalTagihan,
                'juz' => $juzSelesai,
                'kehadiran' => $persentaseHadir
            ];
        }

        // Data dinamis untuk santri pertama (sebagai default view)
        $activeSantri = $santris->first();
        $jadwals = collect();
        $jadwalSeminggu = collect();
        $notifs = collect();

        if ($activeSantri) {
            $hariMap = [0=>'Minggu', 1=>'Senin', 2=>'Selasa', 3=>'Rabu', 4=>'Kamis', 5=>'Jumat', 6=>'Sabtu'];
            $hariIni = $hariMap[now()->dayOfWeek];

            if ($activeSantri->kelas_id) {
                $jadwals = \App\Models\JadwalPelajaran::with('mapel')
                    ->where('kelas_id', $activeSantri->kelas_id)
                    ->where('hari', $hariIni)
                    ->orderBy('jam_mulai')
                    ->get();
                    
                $jadwalSeminggu = \App\Models\JadwalPelajaran::with('mapel')
                    ->where('kelas_id', $activeSantri->kelas_id)
                    ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 END")
                    ->orderBy('jam_mulai')
                    ->get()
                    ->groupBy('hari');
            }

            // Notifikasi: Gabungan Setoran Terakhir, Tagihan Belum Lunas, & Pengumuman Terbaru
            $latestSetorans = \App\Models\Setoran::where('santri_id', $activeSantri->id)
                ->where('created_at', '>=', now()->subMonth())
                ->orderBy('created_at', 'desc')
                ->take(2)->get()->map(function($item) {
                    return [
                        'icon' => 'check_circle',
                        'iconClass' => 'text-primary bg-primary-container',
                        'title' => 'Sudah Setoran Hafalan/Murojaah',
                        'desc' => "Telah menyetorkan Surat {$item->surah} (Nilai: {$item->nilai}).",
                        'time' => optional($item->created_at)->diffForHumans() ?? 'Baru saja',
                        'read' => false,
                        'timestamp' => optional($item->created_at)->timestamp ?? 0
                    ];
                });

            $latestTagihans = \App\Models\Tagihan::with('jenisTagihan')
                ->where('santri_id', $activeSantri->id)
                ->where('status', 'belum')
                ->orderBy('created_at', 'desc')
                ->take(1)->get()->map(function($item) {
                    return [
                        'icon' => 'payments',
                        'iconClass' => 'text-error bg-error-container',
                        'title' => 'Tagihan Belum Lunas',
                        'desc' => "Tagihan {$item->jenisTagihan->nama} sebesar Rp " . number_format($item->nominal, 0, ',', '.') . ".",
                        'time' => optional($item->created_at)->diffForHumans() ?? '-',
                        'read' => true,
                        'timestamp' => optional($item->created_at)->timestamp ?? 0
                    ];
                });

            $latestPengumumans = \App\Models\Pengumuman::whereIn('target', ['semua', 'wali'])
                ->where('published_at', '>=', now()->subMonth())
                ->orderBy('published_at', 'desc')
                ->take(2)->get()->map(function($item) {
                    return [
                        'icon' => 'campaign',
                        'iconClass' => 'text-secondary bg-secondary-container',
                        'title' => $item->judul,
                        'desc' => \Illuminate\Support\Str::limit($item->isi, 60),
                        'time' => $item->published_at ? \Carbon\Carbon::parse($item->published_at)->diffForHumans() : '-',
                        'read' => true,
                        'timestamp' => $item->published_at ? \Carbon\Carbon::parse($item->published_at)->timestamp : 0
                    ];
                });

            $latestIzin = \App\Models\Perizinan::where('santri_id', $activeSantri->id)
                ->whereIn('status', ['disetujui', 'ditolak'])
                ->where('updated_at', '>=', now()->subMonth())
                ->orderBy('updated_at', 'desc')
                ->take(1)->get()->map(function($item) {
                    $statusText = $item->status == 'disetujui' ? 'Disetujui' : 'Ditolak';
                    $iconClass = $item->status == 'disetujui' ? 'text-primary bg-primary-container' : 'text-error bg-error-container';
                    $icon = $item->status == 'disetujui' ? 'check_circle' : 'cancel';
                    return [
                        'icon' => $icon,
                        'iconClass' => $iconClass,
                        'title' => 'Izin ' . $statusText,
                        'desc' => 'Pengajuan izin ' . str_replace('_', ' ', $item->jenis) . ' telah ' . strtolower($statusText) . ' oleh admin.',
                        'time' => optional($item->updated_at)->diffForHumans() ?? '-',
                        'read' => false,
                        'timestamp' => optional($item->updated_at)->timestamp ?? 0
                    ];
                });

            $notifs = collect()
                ->merge($latestSetorans)
                ->merge($latestTagihans)
                ->merge($latestPengumumans)
                ->merge($latestIzin)
                ->sortByDesc('timestamp')
                ->values()
                ->take(4);
        }

        return view('wali.dashboard', compact('santris', 'wali', 'stats', 'jadwals', 'jadwalSeminggu', 'notifs'));
    }

    public function izin()
    {
        $wali = WaliSantri::where('user_id', Auth::id())->first();
        if (!$wali) abort(403, 'Akses ditolak.');

        $waliRecords = WaliSantri::where('user_id', Auth::id())->get();
        $santriIds = $waliRecords->pluck('santri_id');
        $santris = Santri::whereIn('id', $santriIds)->get();

        $perizinans = \App\Models\Perizinan::with('santri')
            ->whereIn('santri_id', $santriIds)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('wali.izin', compact('perizinans', 'santris'));
    }

    public function storeIzin(Request $request)
    {
        $request->validate([
            'santri_id' => 'required|exists:santri,id',
            'jenis' => 'required|in:pulang,sakit,kegiatan_luar,lainnya',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'alasan' => 'required|string|max:500',
        ]);

        // Verifikasi bahwa santri ini memang milik wali yang login
        $isMyChild = WaliSantri::where('user_id', Auth::id())
            ->where('santri_id', $request->santri_id)
            ->exists();

        if (!$isMyChild) {
            abort(403, 'Akses ditolak.');
        }

        \App\Models\Perizinan::create([
            'santri_id' => $request->santri_id,
            'jenis' => $request->jenis,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'alasan' => $request->alasan,
            'status' => 'pending', // Perlu persetujuan admin
        ]);

        return back()->with('success', 'Pengajuan izin berhasil dikirim dan sedang menunggu persetujuan.');
    }

    public function riwayatSetoran()
    {
        $wali = WaliSantri::where('user_id', Auth::id())->first();
        if (!$wali) abort(403, 'Akses ditolak.');

        $activeSantri = Santri::with('kelas')->where('id', $wali->santri_id)->first();
        if (!$activeSantri) abort(404, 'Data Santri tidak ditemukan.');

        // Ambil semua riwayat setoran
        $setorans = \App\Models\Setoran::where('santri_id', $activeSantri->id)
            ->orderBy('tanggal', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('wali.riwayat_setoran', compact('activeSantri', 'setorans'));
    }

    public function progres()
    {
        $wali = WaliSantri::where('user_id', Auth::id())->first();
        if (!$wali) abort(403, 'Akses ditolak.');

        // Get first santri for now
        $activeSantri = Santri::with(['hafalan', 'kelas'])->where('id', $wali->santri_id)->first();
        
        if (!$activeSantri) {
            abort(404, 'Data Santri tidak ditemukan.');
        }

        // 1. Total Hafalan & Target
        $juzSelesai = $activeSantri->hafalan->juz_selesai ?? 0;
        $targetJuz = $activeSantri->hafalan->target_juz ?? 30; // Default 30 jika belum diset
        
        // 2. Setoran Terkini (5 terakhir)
        $setorans = \App\Models\Setoran::where('santri_id', $activeSantri->id)
            ->orderBy('tanggal', 'desc')
            ->take(5)
            ->get();
            
        // Calculate average score if needed, but for now we just show the latest one in the target card
        $latestSetoran = $setorans->first();

        // 3. Konsistensi Kehadiran (Heatmap) - 28 days
        $heatData = [];
        $startDate = now()->subDays(27); // 28 days including today
        
        // Fetch all attendance for the last 28 days
        $kehadirans = \App\Models\Kehadiran::where('santri_id', $activeSantri->id)
            ->where('tanggal', '>=', $startDate->toDateString())
            ->get()
            ->keyBy('tanggal');

        for ($i = 0; $i < 28; $i++) {
            $date = $startDate->copy()->addDays($i)->toDateString();
            $status = $kehadirans->has($date) ? $kehadirans[$date]->status : 'alfa';
            
            $colorClass = match($status) {
                'hadir' => 'bg-primary',
                'sakit', 'izin' => 'bg-primary-fixed-dim',
                default => 'bg-surface-container-highest' // alfa or no record
            };
            
            $heatData[] = [
                'date' => $date,
                'status' => $status,
                'color' => $colorClass
            ];
        }

        return view('wali.progres', compact('activeSantri', 'juzSelesai', 'targetJuz', 'setorans', 'latestSetoran', 'heatData'));
    }

    public function chat()
    {
        $wali = WaliSantri::where('user_id', Auth::id())->first();
        if (!$wali) abort(403, 'Akses ditolak.');

        return view('wali.chat', ['contacts' => $this->chatContactsFor($wali)]);
    }

    /**
     * Daftar user yang sah sebagai kontak chat untuk wali ini:
     * musyrif halaqoh anaknya, wali kelas anaknya, dan admin utama.
     */
    private function chatContactsFor($wali)
    {
        $activeSantri = Santri::with(['halaqoh', 'kelas'])->where('id', $wali->santri_id)->first();

        if (!$activeSantri) {
            abort(404, 'Data Santri tidak ditemukan.');
        }

        $contacts = [];

        // 1. Musyrif
        if ($activeSantri->halaqoh && $activeSantri->halaqoh->musyrif_id) {
            $musyrif = \App\Models\User::find($activeSantri->halaqoh->musyrif_id);
            if ($musyrif) {
                $contacts[] = [
                    'id' => $musyrif->id,
                    'role' => 'Musyrif Halaqoh',
                    'name' => $musyrif->name,
                    'phone' => $musyrif->phone ?? '62800000000',
                    'icon' => 'menu_book',
                    'color' => 'primary'
                ];
            }
        }

        // 2. Wali Kelas
        if ($activeSantri->kelas && $activeSantri->kelas->wali_kelas_id) {
            $waliKelas = \App\Models\User::find($activeSantri->kelas->wali_kelas_id);
            if ($waliKelas && $waliKelas->id != ($activeSantri->halaqoh->musyrif_id ?? -1)) {
                $contacts[] = [
                    'id' => $waliKelas->id,
                    'role' => 'Wali Kelas',
                    'name' => $waliKelas->name,
                    'phone' => $waliKelas->phone ?? '62800000000',
                    'icon' => 'school',
                    'color' => 'secondary'
                ];
            }
        }

        // 3. Admin Utama
        $admin = \App\Models\User::where('role_id', 1)->first();
        if ($admin) {
            $contacts[] = [
                'id' => $admin->id,
                'role' => 'Pusat Informasi (Admin)',
                'name' => 'Admin SUNTRI',
                'phone' => $admin->phone ?? '62800000000',
                'icon' => 'support_agent',
                'color' => 'amber-500'
            ];
        }

        return $contacts;
    }

    public function chatRoom($user_id)
    {
        // Hanya buka room dengan kontak yang memang terhubung ke wali ini
        // (musyrif halaqoh / wali kelas / admin). Tanpa validasi ini, wali
        // bisa menebak user_id dan membuka room dengan user mana pun.
        $wali = WaliSantri::where('user_id', Auth::id())->first();
        if (!$wali) abort(403, 'Akses ditolak.');

        $contact = null;
        foreach ($this->chatContactsFor($wali) as $c) {
            if ((int) $c['id'] === (int) $user_id) {
                $contact = \App\Models\User::find($user_id);
                break;
            }
        }

        if (! $contact) abort(403, 'Kontak ini tidak terhubung dengan Anda.');

        return view('wali.chat_room', compact('contact'));
    }

    public function keuangan()
    {
        $wali = WaliSantri::where('user_id', Auth::id())->first();
        if (!$wali) abort(403, 'Akses ditolak.');

        // Get first santri for now
        $activeSantri = Santri::where('id', $wali->santri_id)->first();
        if (!$activeSantri) {
            abort(404, 'Data Santri tidak ditemukan.');
        }

        // 1. Tagihan Belum Lunas
        $tagihanBelumLunas = \App\Models\Tagihan::with('jenis')
            ->where('santri_id', $activeSantri->id)
            ->where('status', 'belum')
            ->orderBy('jatuh_tempo', 'asc')
            ->get();

        // 2. Riwayat Tagihan Lunas (Terbaru)
        $tagihanLunas = \App\Models\Tagihan::with('jenis')
            ->where('santri_id', $activeSantri->id)
            ->where('status', 'lunas')
            ->orderBy('jatuh_tempo', 'desc')
            ->take(10)
            ->get();

        $totalTunggakan = $tagihanBelumLunas->sum('nominal');

        return view('wali.keuangan', compact('activeSantri', 'tagihanBelumLunas', 'tagihanLunas', 'totalTunggakan'));
    }

    public function storePembayaran(Request $request)
    {
        $request->validate([
            'tagihan_id' => 'required|exists:tagihan,id',
            'nominal' => 'required|numeric|min:1',
            'metode' => 'required|in:tunai,transfer,qris',
            'bukti_foto' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'catatan' => 'nullable|string|max:500',
        ]);

        $wali = WaliSantri::where('user_id', Auth::id())->first();
        if (!$wali) abort(403, 'Akses ditolak.');

        $tagihan = \App\Models\Tagihan::where('id', $request->tagihan_id)
            ->where('santri_id', $wali->santri_id)
            ->firstOrFail();

        $buktiPath = null;
        if ($request->hasFile('bukti_foto')) {
            $file = $request->file('bukti_foto');
            $filename = time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $file->getClientOriginalExtension();
            $buktiPath = $file->storeAs('bukti_pembayaran', $filename, 'public');
        }

        \Illuminate\Support\Facades\DB::table('pembayaran')->insert([
            'tagihan_id' => $tagihan->id,
            'santri_id' => $tagihan->santri_id,
            'tanggal_bayar' => now(),
            'nominal_bayar' => $request->nominal,
            'metode' => $request->metode,
            'bukti_foto' => $buktiPath,
            'no_invoice' => 'INV-' . time() . '-' . rand(100, 999),
            'catatan' => $request->catatan,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Note: Status tagihan will remain "belum_lunas" until Bendahara verifies the payment.
        
        return redirect()->back()->with('success', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi Bendahara.');
    }
}
