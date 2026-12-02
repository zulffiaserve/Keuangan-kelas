<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Tabungan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FieldTripSavingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_manage_program_targets(): void
    {
        $admin = $this->createBendahara();

        $this->actingAs($admin)
            ->post(route('bendahara.program-tabungan.store'), [
                'nama_program' => 'Tabungan Kunjungan Industri',
                'target_total' => 105600000,
                'target_per_siswa' => 3200000,
                'status' => 'aktif',
            ])
            ->assertRedirect(route('bendahara.program-tabungan.index'));

        $this->assertDatabaseHas('tabungan', [
            'nama_program' => 'Tabungan Kunjungan Industri',
            'target_total' => 105600000,
            'target_per_siswa' => 3200000,
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('bendahara.dashboard'))
            ->assertOk()
            ->assertSee('Tabungan Kunjungan Industri')
            ->assertSee(route('bendahara.program-tabungan.index'));
    }

    public function test_dashboard_and_print_report_use_field_trip_savings_shortfalls(): void
    {
        $kelasId = DB::table('kelas')->insertGetId([
            'nama_kelas' => 'XI A',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $admin = $this->createBendahara($kelasId);
        $lunasId = $this->createStudent($kelasId, 'Siswa Lunas', '001');
        $belumLunasId = $this->createStudent($kelasId, 'Siswa Belum Lunas', '002');
        $program = Tabungan::create([
            'kelas_id' => $kelasId,
            'nama_program' => 'Tabungan Field Trip',
            'target_total' => 105600000,
            'target_per_siswa' => 3200000,
            'status' => 'aktif',
        ]);
        $kategori = Kategori::create([
            'kelas_id' => $kelasId,
            'nama_kategori' => 'Tabungan Field Trip',
            'jenis' => 'pemasukan',
            'is_active' => true,
        ]);
        $this->createSavingsTransaction($admin, $kategori, $program->id, $lunasId, 3200000, 'TRX-LUNAS');
        $this->createSavingsTransaction($admin, $kategori, $program->id, $belumLunasId, 200000, 'TRX-BELUM-LUNAS');

        $this->actingAs($admin)
            ->get(route('bendahara.dashboard'))
            ->assertOk()
            ->assertSee('Mahasiswa lunas')
            ->assertSee('1 mahasiswa')
            ->assertSee('Siswa Belum Lunas')
            ->assertSee('−Rp3.000.000');

        $this->get(route('bendahara.tabungan.tunggakan'))
            ->assertOk()
            ->assertSee('Siswa Belum Lunas')
            ->assertSee('−Rp3.000.000')
            ->assertDontSee('Siswa Lunas');

        $this->get(route('bendahara.tabungan'))
            ->assertOk()
            ->assertSee('Lihat transaksi')
            ->assertSee('href="'.e(route('bendahara.transaksi.index', [
                'search' => '002',
                'tabungan_id' => $program->id,
            ])).'"', false);
    }

    public function test_transaction_amount_input_is_stored_in_thousands_of_rupiah(): void
    {
        $admin = $this->createBendahara();
        $program = Tabungan::create([
            'kelas_id' => $admin->kelas_id,
            'nama_program' => 'Tabungan Kegiatan',
            'target_total' => 100000,
            'target_per_siswa' => 10000,
            'status' => 'aktif',
        ]);
        $kategori = Kategori::create([
            'kelas_id' => $admin->kelas_id,
            'nama_kategori' => 'Tabungan Field Trip',
            'jenis' => 'pemasukan',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('bendahara.transaksi.store'), [
                'kategori_id' => $kategori->id,
                'jenis' => 'pemasukan',
                'tabungan_id' => $program->id,
                'nominal' => 20,
                'tanggal_transaksi' => now()->format('Y-m-d H:i:s'),
                'metode' => 'tunai',
            ])
            ->assertRedirect(route('bendahara.tabungan'));

        $this->assertDatabaseHas('transaksi', [
            'nominal' => 20000,
            'sumber' => 'tabungan_field_trip',
            'tabungan_id' => $program->id,
            'metode_pembayaran' => 'cash',
            'status' => 'valid',
        ]);
    }

    public function test_field_trip_setoran_form_returns_to_the_savings_page(): void
    {
        $admin = $this->createBendahara();

        $this->actingAs($admin)
            ->get(route('bendahara.transaksi.create', ['sumber' => 'tabungan_field_trip']))
            ->assertOk()
            ->assertSee(route('bendahara.tabungan'));
    }

    public function test_bendahara_can_correct_a_saved_transaction_amount(): void
    {
        $admin = $this->createBendahara();
        $program = Tabungan::create([
            'kelas_id' => $admin->kelas_id,
            'nama_program' => 'Tabungan Kegiatan',
            'target_total' => 100000,
            'target_per_siswa' => 10000,
            'status' => 'aktif',
        ]);
        $kategori = Kategori::create([
            'kelas_id' => $admin->kelas_id,
            'nama_kategori' => 'Tabungan Field Trip',
            'jenis' => 'pemasukan',
            'is_active' => true,
        ]);
        $transaksi = Transaksi::create([
            'kelas_id' => $admin->kelas_id,
            'kode_transaksi' => 'TRX-KOREKSI',
            'kategori_id' => $kategori->id,
            'user_id' => $admin->id,
            'jenis' => 'pemasukan',
            'sumber' => 'tabungan_field_trip',
            'tabungan_id' => $program->id,
            'nominal' => 20000,
            'tanggal_transaksi' => now(),
            'metode' => 'tunai',
            'status' => 'valid',
        ]);

        $this->actingAs($admin)
            ->get(route('bendahara.transaksi.edit', $transaksi))
            ->assertOk()
            ->assertSee('value="20"', false);

        $this->put(route('bendahara.transaksi.update', $transaksi), [
            'kategori_id' => $kategori->id,
            'jenis' => 'pemasukan',
            'tabungan_id' => $program->id,
            'nominal' => 35,
            'tanggal_transaksi' => now()->format('Y-m-d H:i:s'),
            'metode' => 'tunai',
        ])
            ->assertRedirect(route('bendahara.transaksi.index'));

        $this->assertDatabaseHas('transaksi', [
            'id' => $transaksi->id,
            'nominal' => 35000,
        ]);
    }

    private function createStudent(int $kelasId, string $name, string $nis): int
    {
        return DB::table('siswa')->insertGetId([
            'kelas_id' => $kelasId,
            'nama_siswa' => $name,
            'nis' => $nis,
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createBendahara(?int $kelasId = null): User
    {
        $kelasId ??= DB::table('kelas')->insertGetId([
            'nama_kelas' => 'Kelas Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelasId,
        ]);
    }

    private function createSavingsTransaction(
        User $admin,
        Kategori $kategori,
        int $tabunganId,
        int $siswaId,
        int $amount,
        string $code
    ): void {
        Transaksi::create([
            'kelas_id' => $admin->kelas_id,
            'kode_transaksi' => $code,
            'siswa_id' => $siswaId,
            'kategori_id' => $kategori->id,
            'user_id' => $admin->id,
            'jenis' => 'pemasukan',
            'sumber' => 'tabungan_field_trip',
            'tabungan_id' => $tabunganId,
            'nominal' => $amount,
            'tanggal_transaksi' => now(),
            'metode' => 'tunai',
            'status' => 'valid',
        ]);
    }
}
