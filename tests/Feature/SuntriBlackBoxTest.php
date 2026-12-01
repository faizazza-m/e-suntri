<?php

namespace Tests\Feature;

use App\Models\Halaqoh;
use App\Models\Kelas;
use App\Models\Santri;
use App\Models\SpkKriteria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuntriBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $musyrif;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insertOrIgnore([
            ['id' => 1, 'name' => 'admin'],
            ['id' => 2, 'name' => 'musyrif'],
            ['id' => 3, 'name' => 'wali'],
            ['id' => 4, 'name' => 'santri'],
            ['id' => 5, 'name' => 'guru'],
            ['id' => 6, 'name' => 'mudir'],
            ['id' => 7, 'name' => 'bendahara'],
        ]);

        $this->admin = User::factory()->create([
            'email' => 'admin@suntri.id',
            'password' => Hash::make('password123'),
            'role_id' => 1,
        ]);

        $this->musyrif = User::factory()->create([
            'email' => 'musyrif@suntri.id',
            'password' => Hash::make('password123'),
            'role_id' => 2,
        ]);
    }

    /** BB-01 & BB-02: Autentikasi login valid & invalid */
    public function test_bb01_bb02_authentication_valid_and_invalid(): void
    {
        // Password salah
        $fail = $this->post('/login', [
            'login_identifier' => 'admin@suntri.id',
            'password' => 'salah123',
        ]);
        $fail->assertSessionHasErrors();
        $this->assertGuest();

        // Kredensial valid
        $ok = $this->post('/login', [
            'login_identifier' => 'admin@suntri.id',
            'password' => 'password123',
        ]);
        $ok->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    /** BB-03: Otorisasi peran (Musyrif dilarang akses halaman SPK Admin) */
    public function test_bb03_role_authorization_blocks_unauthorized_user(): void
    {
        $response = $this->actingAs($this->musyrif)->get('/admin/spk');
        $response->assertStatus(403);
    }

    /** BB-04 & BB-05: Tambah santri valid & validasi NIS duplikat */
    public function test_bb04_bb05_santri_master_data_and_unique_nis(): void
    {
        $kelas = Kelas::create(['nama' => 'Mustawa Awwal', 'kapasitas' => 20]);
        $halaqoh = Halaqoh::create(['nama' => 'Halaqoh 1', 'musyrif_id' => $this->musyrif->id]);

        // Input valid
        $res1 = $this->actingAs($this->admin)->post(route('admin.santri.store'), [
            'nis' => '2026001',
            'nama' => 'Ahmad Fauzi',
            'jenis_kelamin' => 'L',
            'kelas_id' => $kelas->id,
            'halaqoh_id' => $halaqoh->id,
            'status' => 'aktif',
        ]);
        $res1->assertRedirect();
        $this->assertDatabaseHas('santri', ['nis' => '2026001', 'nama' => 'Ahmad Fauzi']);

        // NIS duplikat harus ditolak
        $res2 = $this->actingAs($this->admin)->post(route('admin.santri.store'), [
            'nis' => '2026001',
            'nama' => 'Santri Duplikat',
            'jenis_kelamin' => 'L',
        ]);
        $res2->assertSessionHasErrors('nis');
    }

    /** BB-06 & BB-07: Konfigurasi bobot 7 kriteria SAW (gagal != 100%, sukses == 100%) */
    public function test_bb06_bb07_spk_weight_validation(): void
    {
        $this->actingAs($this->admin)->get('/admin/spk')->assertStatus(200);
        $kriterias = SpkKriteria::orderBy('id')->get();

        // Total 110% -> ditolak
        $invalidWeights = [];
        foreach ($kriterias as $i => $k) {
            $invalidWeights[$k->id] = $i === 0 ? 30 : $k->bobot;
        }
        $this->actingAs($this->admin)
            ->post(route('admin.spk.kriteria.update'), ['bobot' => $invalidWeights])
            ->assertSessionHas('error');

        // Total 100% -> diterima
        $validWeights = [];
        foreach ($kriterias as $k) {
            $validWeights[$k->id] = $k->bobot;
        }
        $this->actingAs($this->admin)
            ->post(route('admin.spk.kriteria.update'), ['bobot' => $validWeights])
            ->assertSessionHas('success');
    }

    /** BB-08 & BB-09: Tambah kriteria baru & proteksi hapus kriteria bawaan */
    public function test_bb08_bb09_spk_add_and_delete_custom_criteria(): void
    {
        $this->actingAs($this->admin)->get('/admin/spk');

        // Tambah C8
        $this->actingAs($this->admin)
            ->post(route('admin.spk.kriteria.store'), [
                'nama' => 'Kebersihan Kamar',
                'sifat' => 'benefit',
                'bobot' => 10,
            ])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('spk_kriterias', ['kode' => 'C8', 'nama' => 'Kebersihan Kamar']);

        // Hapus C1 bawaan harus ditolak
        $c1 = SpkKriteria::where('kode', 'C1')->first();
        $this->actingAs($this->admin)
            ->post(route('admin.spk.kriteria.destroy', $c1->id))
            ->assertSessionHas('error');

        // Hapus C8 tambahan harus berhasil
        $c8 = SpkKriteria::where('kode', 'C8')->first();
        $this->actingAs($this->admin)
            ->post(route('admin.spk.kriteria.destroy', $c8->id))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('spk_kriterias', ['kode' => 'C8']);
    }

    /** BB-10: Simpan penilaian SPK (C5, C7) */
    public function test_bb10_spk_save_evaluation(): void
    {
        $santri = Santri::create([
            'nis' => '2026002',
            'nama' => 'Zaid Al-Khair',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.spk.penilaian.save'), [
                'penilaian' => [
                    $santri->id => ['c5' => 90, 'c7' => 1],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('spk_penilaians', [
            'santri_id' => $santri->id,
            'c5_nilai' => 90,
            'c7_nilai' => 1,
        ]);
    }

    /** BB-11: Cetak laporan PDF (minggu, bulan, semester) */
    public function test_bb11_pdf_export_all_periods(): void
    {
        Santri::create([
            'nis' => '2026003',
            'nama' => 'Umar Faruq',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        foreach (['minggu', 'bulan', 'semester'] as $periode) {
            $res = $this->actingAs($this->admin)->get(route('admin.laporan.pdf', ['periode' => $periode]));
            $res->assertStatus(200);
            $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'));
        }
    }
}
