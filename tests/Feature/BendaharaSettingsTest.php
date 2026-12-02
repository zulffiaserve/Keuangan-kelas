<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BendaharaSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_update_class_name_and_academic_year(): void
    {
        $kelas = Kelas::create([
            'nama_kelas' => 'MI 3C',
            'tahun_ajaran' => '2026/2027',
        ]);
        $admin = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $siswaId = DB::table('siswa')->insertGetId([
            'kelas_id' => $kelas->id,
            'nama_siswa' => 'Siswa Uji',
            'nis' => 'UJI001',
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->put(route('bendahara.pengaturan.update'), [
                'nama_kelas' => 'SD Harapan 4A',
                'tahun_ajaran' => '2027/2028',
            ])
            ->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'nama_kelas' => 'SD Harapan 4A',
            'tahun_ajaran' => '2027/2028',
        ]);
        $this->assertDatabaseHas('siswa', [
            'id' => $siswaId,
            'kelas_id' => $kelas->id,
        ]);
        $this->get(route('bendahara.dashboard'))
            ->assertOk()
            ->assertSee('SD Harapan 4A')
            ->assertSee('2027/2028');
    }

    public function test_class_settings_validate_academic_year(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'Kelas Baru']);
        $admin = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)->put(route('bendahara.pengaturan.update'), [
            'nama_kelas' => 'Kelas Baru',
            'tahun_ajaran' => '2026',
        ])->assertSessionHasErrors('tahun_ajaran');

        $this->put(route('bendahara.pengaturan.update'), [
            'nama_kelas' => 'Kelas Baru',
            'tahun_ajaran' => '2026/2027',
        ])->assertRedirect(route('bendahara.pengaturan'));

        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'nama_kelas' => 'Kelas Baru',
            'tahun_ajaran' => '2026/2027',
        ]);
    }
}
