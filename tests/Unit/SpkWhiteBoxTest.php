<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SpkController;
use App\Http\Middleware\EnsureRole;
use App\Models\Santri;
use App\Models\SpkKriteria;
use App\Models\SpkNilaiCustom;
use App\Models\SpkPenilaian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SpkWhiteBoxTest extends TestCase
{
    use RefreshDatabase;

    private function seedRoles(): void
    {
        DB::table('roles')->insertOrIgnore([
            ['id' => 1, 'name' => 'admin'],
            ['id' => 2, 'name' => 'musyrif'],
        ]);
    }

    /**
     * White-box: Uji semua cabang middleware EnsureRole (unauthenticated, forbidden, allowed).
     */
    public function test_ensure_role_middleware_branches(): void
    {
        $this->seedRoles();
        $middleware = new EnsureRole();
        $next = fn ($req) => response('OK', 200);

        // Cabang 1: Belum login -> abort(401)
        $reqGuest = Request::create('/admin/spk', 'GET');
        try {
            $middleware->handle($reqGuest, $next, '1');
            $this->fail('Seharusnya melempar 401');
        } catch (HttpException $e) {
            $this->assertEquals(401, $e->getStatusCode());
        }

        // Cabang 2: Role tidak diizinkan (musyrif=2 akses role:1) -> abort(403)
        $musyrif = User::factory()->create(['role_id' => 2]);
        $reqForbidden = Request::create('/admin/spk', 'GET');
        $reqForbidden->setUserResolver(fn () => $musyrif);
        try {
            $middleware->handle($reqForbidden, $next, '1');
            $this->fail('Seharusnya melempar 403');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // Cabang 3: Role diizinkan -> lanjut ke $next
        $admin = User::factory()->create(['role_id' => 1]);
        $reqAllowed = Request::create('/admin/spk', 'GET');
        $reqAllowed->setUserResolver(fn () => $admin);
        $res = $middleware->handle($reqAllowed, $next, '1');
        $this->assertEquals(200, $res->getStatusCode());
    }

    /**
     * White-box: Uji normalisasi SAW (Benefit, Cost C7==0 vs C7>0, dan anti division-by-zero).
     */
    public function test_saw_normalization_and_ranking_math(): void
    {
        $s1 = Santri::create(['nis' => '1001', 'nama' => 'Santri Unggul', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        $s2 = Santri::create(['nis' => '1002', 'nama' => 'Santri Pelanggar', 'jenis_kelamin' => 'L', 'status' => 'aktif']);

        // Set c5 & c7 manual (c1..c4 = 0, c6 = 100% default karena tanpa absen)
        SpkPenilaian::create(['santri_id' => $s1->id, 'c5_nilai' => 10, 'c7_nilai' => 0]);
        SpkPenilaian::create(['santri_id' => $s2->id, 'c5_nilai' => 5,  'c7_nilai' => 4]);

        $controller = new SpkController();
        $view = $controller->index();
        $rankings = $view->getData()['rankings'];

        // Pastikan 7 kriteria default dibuat otomatis
        $this->assertCount(7, SpkKriteria::all());

        // Santri Unggul harus rank 1 karena C5 lebih tinggi & C7 == 0 (norm_c7 = 1.0)
        $this->assertEquals('Santri Unggul', $rankings[0]['nama']);
        $this->assertGreaterThan($rankings[1]['total'], $rankings[0]['total']);
    }

    /**
     * White-box: Uji perhitungan kriteria tambahan (custom benefit & cost) saat total bobot != 100.
     */
    public function test_saw_custom_criteria_and_dynamic_weight_normalization(): void
    {
        $s1 = Santri::create(['nis' => '2001', 'nama' => 'Santri A', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        $s2 = Santri::create(['nis' => '2002', 'nama' => 'Santri B', 'jenis_kelamin' => 'L', 'status' => 'aktif']);

        $controller = new SpkController();
        $controller->index(); // seed C1-C7

        $c8 = SpkKriteria::create(['kode' => 'C8', 'nama' => 'Kebersihan', 'bobot' => 20, 'sifat' => 'benefit']);
        SpkNilaiCustom::create(['santri_id' => $s1->id, 'kriteria_id' => $c8->id, 'nilai' => 100]);
        SpkNilaiCustom::create(['santri_id' => $s2->id, 'kriteria_id' => $c8->id, 'nilai' => 50]);

        $data = $controller->index()->getData();
        $this->assertEquals(120, $data['totalBobot']);
        $this->assertEquals('Santri A', $data['rankings'][0]['nama']);
        $this->assertLessThanOrEqual(1.0, $data['rankings'][0]['total']);
    }

    /**
     * White-box: Uji semua cabang resolvePeriod() pada ReportController (minggu, bulan, semester Ganjil/Genap).
     */
    public function test_report_controller_resolve_period_branches(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 14, 10, 0, 0));
        $ctrl = new ReportController();
        $ref = new \ReflectionMethod(ReportController::class, 'resolvePeriod');
        $ref->setAccessible(true);

        $minggu = $ref->invoke($ctrl, 'minggu');
        $this->assertEquals('2026-11-09', $minggu['start']);
        $this->assertEquals('2026-11-14', $minggu['end']);
        $this->assertEquals('Mingguan', $minggu['slug']);

        $bulan = $ref->invoke($ctrl, 'bulan');
        $this->assertEquals('2026-11-01', $bulan['start']);
        $this->assertEquals('Bulanan', $bulan['slug']);

        $semesterGanjil = $ref->invoke($ctrl, 'semester');
        $this->assertEquals('2026-07-01', $semesterGanjil['start']);
        $this->assertEquals('Laporan Semester Ganjil', $semesterGanjil['title']);

        // Cabang semester Genap (bulan < 7)
        Carbon::setTestNow(Carbon::create(2026, 3, 15, 10, 0, 0));
        $semesterGenap = $ref->invoke($ctrl, 'semester');
        $this->assertEquals('2026-01-01', $semesterGenap['start']);
        $this->assertEquals('Laporan Semester Genap', $semesterGenap['title']);

        Carbon::setTestNow();
    }
}
