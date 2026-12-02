<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Siswa;
use App\Models\SetoranTabungan;
use App\Models\Tabungan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicSavingsProgramsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_manage_programs_and_link_transactions_to_them(): void
    {
        $admin = $this->createBendahara();
        $this->createMahasiswa($admin->kelas_id, 'Mahasiswa Satu', '001');
        $this->createMahasiswa($admin->kelas_id, 'Mahasiswa Dua', '002');
        Siswa::create([
            'kelas_id' => $admin->kelas_id,
            'nama_siswa' => 'Mahasiswa Nonaktif',
            'nis' => '003',
            'status' => 'nonaktif',
        ]);

        $this->actingAs($admin)
            ->post(route('bendahara.program-tabungan.store'), [
                'nama_program' => 'Tabungan Makrab',
                'target_per_siswa' => 25000,
                'target_total' => '',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('bendahara.program-tabungan.index'));

        $program = Tabungan::query()->where('nama_program', 'Tabungan Makrab')->sole();
        $this->assertSame('50000.00', $program->target_total);

        $this->put(route('bendahara.program-tabungan.update', $program), [
            'nama_program' => 'Tabungan Makrab Semester',
            'target_per_siswa' => 30000,
            'target_total' => '',
            'status' => 'aktif',
        ])->assertRedirect(route('bendahara.program-tabungan.index'));
        $program->refresh();
        $this->assertSame('Tabungan Makrab Semester', $program->nama_program);
        $this->assertSame('60000.00', $program->target_total);

        $this->post(route('bendahara.program-tabungan.store'), [
            'nama_program' => 'Tabungan Arsip',
            'target_per_siswa' => 10000,
            'target_total' => 20000,
            'status' => 'nonaktif',
        ])->assertRedirect(route('bendahara.program-tabungan.index'));

        $kategori = Kategori::create([
            'kelas_id' => $admin->kelas_id,
            'nama_kategori' => 'Iuran Kas Kelas',
            'jenis' => 'pemasukan',
            'is_active' => true,
        ]);
        $siswa = Siswa::query()->where('nis', '001')->sole();

        $this->get(route('bendahara.transaksi.create'))
            ->assertOk()
            ->assertSee('Tabungan Makrab Semester')
            ->assertDontSee('Tabungan Arsip');

        $this->post(route('bendahara.transaksi.store'), [
            'siswa_id' => $siswa->id,
            'kategori_id' => $kategori->id,
            'tabungan_id' => $program->id,
            'jenis' => 'pemasukan',
            'nominal' => 20,
            'tanggal_transaksi' => now()->format('Y-m-d H:i:s'),
            'metode' => 'tunai',
        ])->assertRedirect(route('bendahara.tabungan'));

        $transaksi = Transaksi::query()->sole();
        $this->assertSame((string) $program->id, (string) $transaksi->tabungan_id);
        $this->assertSame('tabungan_field_trip', $transaksi->sumber);
        $setoran = SetoranTabungan::create([
            'kelas_id' => $admin->kelas_id,
            'tabungan_id' => $program->id,
            'siswa_id' => $siswa->id,
            'transaksi_id' => $transaksi->id,
            'nominal' => $transaksi->nominal,
            'tanggal_setoran' => now()->toDateString(),
        ]);

        $this->get(route('bendahara.tabungan', ['program_id' => $program->id]))
            ->assertOk()
            ->assertSee('Tabungan Makrab Semester')
            ->assertSee('Rp20.000');

        $this->delete(route('bendahara.program-tabungan.destroy', $program))
            ->assertRedirect(route('bendahara.program-tabungan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tabungan', ['id' => $program->id]);
        $this->assertDatabaseHas('transaksi', [
            'id' => $transaksi->id,
            'tabungan_id' => null,
        ]);
        $this->assertDatabaseHas('setoran_tabungan', [
            'id' => $setoran->id,
            'tabungan_id' => null,
        ]);
    }

    public function test_program_management_is_scoped_to_the_bendaharas_class(): void
    {
        $owner = $this->createBendahara();
        $otherClassBendahara = $this->createBendahara();

        $program = Tabungan::create([
            'kelas_id' => $owner->kelas_id,
            'nama_program' => 'Program Privat',
            'target_total' => 1000,
            'target_per_siswa' => 1000,
            'status' => 'aktif',
        ]);

        $this->actingAs($otherClassBendahara)
            ->get(route('bendahara.program-tabungan.edit', $program))
            ->assertNotFound();
    }

    public function test_dashboard_and_progress_remain_available_without_active_programs(): void
    {
        $admin = $this->createBendahara();
        Tabungan::create([
            'kelas_id' => $admin->kelas_id,
            'nama_program' => 'Program Nonaktif',
            'target_total' => 1000,
            'target_per_siswa' => 100,
            'status' => 'nonaktif',
        ]);

        $this->actingAs($admin)
            ->get(route('bendahara.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada program tabungan aktif');

        $this->get(route('bendahara.tabungan'))
            ->assertOk()
            ->assertSee('Belum ada program tabungan aktif');

        $this->get(route('bendahara.tabungan.tunggakan'))
            ->assertOk()
            ->assertSee('Belum ada program tabungan aktif');
    }

    public function test_dashboard_and_progress_use_the_selected_program_only(): void
    {
        $admin = $this->createBendahara();
        $student = $this->createMahasiswa($admin->kelas_id, 'Mahasiswa Uji', '010');
        $firstProgram = Tabungan::create([
            'kelas_id' => $admin->kelas_id,
            'nama_program' => 'Tabungan Wisuda',
            'target_total' => 50000,
            'target_per_siswa' => 25000,
            'status' => 'aktif',
        ]);
        $secondProgram = Tabungan::create([
            'kelas_id' => $admin->kelas_id,
            'nama_program' => 'Tabungan Makrab',
            'target_total' => 100000,
            'target_per_siswa' => 50000,
            'status' => 'aktif',
        ]);
        $category = Kategori::create([
            'kelas_id' => $admin->kelas_id,
            'nama_kategori' => 'Tabungan',
            'jenis' => 'pemasukan',
            'is_active' => true,
        ]);

        foreach ([[$firstProgram, 10000, 'TRX-WISUDA'], [$secondProgram, 40000, 'TRX-MAKRAB']] as [$program, $amount, $code]) {
            Transaksi::create([
                'kelas_id' => $admin->kelas_id,
                'kode_transaksi' => $code,
                'siswa_id' => $student->id,
                'kategori_id' => $category->id,
                'user_id' => $admin->id,
                'tabungan_id' => $program->id,
                'jenis' => 'pemasukan',
                'sumber' => 'tabungan_field_trip',
                'nominal' => $amount,
                'tanggal_transaksi' => now(),
                'metode' => 'tunai',
                'status' => 'valid',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('bendahara.tabungan', ['program_id' => $firstProgram->id]))
            ->assertOk()
            ->assertSee('Tabungan Wisuda')
            ->assertSee('Rp10.000')
            ->assertDontSee('Rp40.000')
            ->assertSee('name="program_id"', false);

        $this->get(route('bendahara.tabungan', ['program_id' => $secondProgram->id]))
            ->assertOk()
            ->assertSee('Tabungan Makrab')
            ->assertSee('Rp40.000')
            ->assertSee('Rp100.000');

        $this->get(route('bendahara.dashboard', ['program_id' => $secondProgram->id]))
            ->assertOk()
            ->assertSee('name="program_id"', false)
            ->assertSee('Tabungan Makrab');
    }

    private function createBendahara(): User
    {
        $class = \App\Models\Kelas::create(['nama_kelas' => 'Kelas Uji']);

        return User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $class->id,
        ]);
    }

    private function createMahasiswa(int $classId, string $name, string $nis): Siswa
    {
        return Siswa::create([
            'kelas_id' => $classId,
            'nama_siswa' => $name,
            'nis' => $nis,
            'status' => 'aktif',
        ]);
    }
}
