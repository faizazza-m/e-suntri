<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Santri - SUNTRI</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.5cm 1.5cm 1.5cm 1.5cm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #222;
            line-height: 1.3;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #065f46;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-title {
            text-align: center;
        }
        .header-title h2 {
            margin: 0;
            font-size: 15px;
            color: #065f46;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header-title h1 {
            margin: 2px 0;
            font-size: 18px;
            color: #111;
            text-transform: uppercase;
        }
        .header-title p {
            margin: 0;
            font-size: 9px;
            color: #555;
        }
        .doc-title {
            text-align: center;
            margin: 12px 0 14px 0;
        }
        .doc-title h3 {
            margin: 0;
            font-size: 13px;
            text-transform: uppercase;
            color: #111;
            text-decoration: underline;
        }
        .doc-title p {
            margin: 3px 0 0 0;
            font-size: 9px;
            color: #666;
        }
        .info-bar {
            width: 100%;
            margin-bottom: 10px;
            font-size: 9px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
        }
        .data-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
            text-align: center;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .font-bold {
            font-weight: bold;
        }
        .bg-total {
            background-color: #e2e8f0 !important;
            font-weight: bold;
        }
        .signatures {
            width: 100%;
            margin-top: 25px;
            page-break-inside: avoid;
        }
        .signatures td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 9.5px;
        }
        .sign-space {
            height: 55px;
        }
        .badge-hadir {
            color: #047857;
            font-weight: bold;
        }
        .badge-alpha {
            color: #b91c1c;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <!-- KOP RESMI MA'HAD -->
    <table class="header-table">
        <tr>
            <td style="width: 100%;" class="header-title">
                <h2>Yayasan Rijaalul Qur'an Lil Hifdzi Wattasmi</h2>
                <h1>Ma'had Tahfidz Rijaalul Qur'an Kota Bogor</h1>
                <p>Kpp IPB, Baranang 3 Blok No.14, RT.05/RW.08, Tegallega, Kec. Bogor Utara, Kota Bogor, Jawa Barat 16154</p>
                <p>Website: ponpes.inpidi.com | Email: info@rijaalulquran.com | Portal Sistem Informasi Santri</p>
            </td>
        </tr>
    </table>

    <!-- JUDUL DOKUMEN -->
    <div class="doc-title">
        <h3>Laporan Rekapitulasi Presensi & Setoran Tahfizh Santri ({{ $periodInfo['title'] ?? 'Semester' }})</h3>
        <p>Periode: {{ $periodInfo['label'] ?? ('01 Agustus 2026 s/d ' . now()->locale('id')->isoFormat('D MMMM YYYY')) }}</p>
    </div>

    <!-- METADATA -->
    <table class="info-bar">
        <tr>
            <td style="width: 60%;">
                <b>Dicetak Oleh:</b> Administrator SUNTRI ({{ auth()->user()->name ?? 'Admin' }})<br>
                <b>Unit Pendidikan:</b> Ma'had Tahfidz Al-Qur'an
            </td>
            <td style="width: 40%; text-align: right;">
                <b>Tanggal Unduh:</b> {{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm') }} WIB<br>
                <b>Total Santri Aktif:</b> {{ count($data) }} Santri
            </td>
        </tr>
    </table>

    <!-- TABEL DATA REKAPITULASI -->
    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 25px;">No</th>
                <th rowspan="2" style="width: 70px;">NIS</th>
                <th rowspan="2">Nama Santri</th>
                <th rowspan="2" style="width: 80px;">Halaqoh</th>
                <th rowspan="2" style="width: 55px;">Capaian<br>Hafalan</th>
                <th colspan="5">Rekapitulasi Kehadiran</th>
                <th colspan="3">Rekapitulasi Setoran</th>
            </tr>
            <tr>
                <th style="width: 35px;" title="Hadir">Hadir</th>
                <th style="width: 35px;" title="Sakit">Sakit</th>
                <th style="width: 35px;" title="Izin">Izin</th>
                <th style="width: 35px;" title="Alpha">Alpha</th>
                <th style="width: 45px;" title="Persentase Presensi">% Hadir</th>
                <th style="width: 55px;" title="Setoran Baru">Ziyadah</th>
                <th style="width: 55px;" title="Setoran Murojaah">Muroja'ah</th>
                <th style="width: 55px;" title="Total Setoran">Total</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totHadir = 0; $totSakit = 0; $totIzin = 0; $totAlpha = 0;
                $totZiyadah = 0; $totMurojaah = 0; $totAllSetoran = 0;
            @endphp
            @forelse($data as $index => $row)
            @php
                $totHadir += $row['hadir'];
                $totSakit += $row['sakit'];
                $totIzin += $row['izin'];
                $totAlpha += $row['alpha'];
                $totZiyadah += $row['hafalan_baru'];
                $totMurojaah += $row['murojaah'];
                $totAllSetoran += $row['total_setoran'];
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="text-center">{{ $row['nis'] }}</td>
                <td class="font-bold">{{ $row['nama'] }}</td>
                <td class="text-center">{{ $row['halaqoh'] }}</td>
                <td class="text-center font-bold" style="color: #065f46;">{{ $row['juz_selesai'] }} Juz</td>
                <td class="text-center badge-hadir">{{ $row['hadir'] }}</td>
                <td class="text-center">{{ $row['sakit'] }}</td>
                <td class="text-center">{{ $row['izin'] }}</td>
                <td class="text-center {{ $row['alpha'] > 0 ? 'badge-alpha' : '' }}">{{ $row['alpha'] }}</td>
                <td class="text-center font-bold">{{ $row['persen_kehadiran'] }}%</td>
                <td class="text-center">{{ $row['hafalan_baru'] }}</td>
                <td class="text-center">{{ $row['murojaah'] }}</td>
                <td class="text-center font-bold" style="color: #065f46;">{{ $row['total_setoran'] }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="13" class="text-center py-4">Tidak ada data santri aktif.</td>
            </tr>
            @endforelse
            <tr class="bg-total">
                <td colspan="4" class="text-center font-bold">TOTAL KESELURUHAN</td>
                <td class="text-center font-bold">-</td>
                <td class="text-center">{{ $totHadir }}</td>
                <td class="text-center">{{ $totSakit }}</td>
                <td class="text-center">{{ $totIzin }}</td>
                <td class="text-center">{{ $totAlpha }}</td>
                <td class="text-center">-</td>
                <td class="text-center">{{ $totZiyadah }}</td>
                <td class="text-center">{{ $totMurojaah }}</td>
                <td class="text-center">{{ $totAllSetoran }}</td>
            </tr>
        </tbody>
    </table>

    <!-- LEMBAR PENGESAHAN -->
    <table class="signatures">
        <tr>
            <td>
                Mengetahui,<br>
                <b>Mudir Ma'had Tahfidz Rijaalul Qur'an</b>
                <div class="sign-space"></div>
                <b>( Ust. DR (hc) Ilham Waliyudin M.A, M.Pd )</b><br>
                <span>Pimpinan Pondok Pesantren</span>
            </td>
            <td>
                Kota Bogor, {{ now()->locale('id')->isoFormat('D MMMM YYYY') }}<br>
                <b>Musyrif/ Administrator</b>
                <div class="sign-space"></div>
                <b>( {{ auth()->user()->name ?? 'Administrator SUNTRI' }} )</b><br>
                <span>Pengelola Sistem Informasi</span>
            </td>
        </tr>
    </table>

</body>
</html>
