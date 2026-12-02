<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BulkStudentDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_delete_selected_students_together(): void
    {
        $kelasId = $this->createClass();
        $admin = $this->createBendahara($kelasId);
        $studentIds = [
            $this->createStudent($kelasId, 'Siswa Satu', '001'),
            $this->createStudent($kelasId, 'Siswa Dua', '002'),
        ];

        $this->actingAs($admin)
            ->get(route('bendahara.siswa.index'))
            ->assertOk()
            ->assertSee('Pilih semua')
            ->assertSee('Hapus terpilih')
            ->assertSee('x-model="selectedIds"', false)
            ->assertSee('selectedIds.length === 0', false);

        $this->delete(route('bendahara.siswa.bulk-destroy'), [
            'siswa_ids' => $studentIds,
        ])
            ->assertRedirect(route('bendahara.siswa.index'))
            ->assertSessionHas('success', '2 mahasiswa berhasil dihapus.');

        $this->assertDatabaseCount('siswa', 0);
    }

    public function test_bulk_delete_keeps_all_students_if_any_have_financial_history(): void
    {
        $kelasId = $this->createClass();
        $admin = $this->createBendahara($kelasId);
        $studentWithTransaction = $this->createStudent($kelasId, 'Siswa Dengan Transaksi', '001');
        $studentWithoutTransaction = $this->createStudent($kelasId, 'Siswa Tanpa Transaksi', '002');
        $kategori = Kategori::create([
            'kelas_id' => $kelasId,
            'nama_kategori' => 'Iuran Kas Kelas',
            'jenis' => 'pemasukan',
            'is_active' => true,
        ]);
        Transaksi::create([
            'kelas_id' => $kelasId,
            'kode_transaksi' => 'TRX-BULK-DELETE',
            'siswa_id' => $studentWithTransaction,
            'kategori_id' => $kategori->id,
            'user_id' => $admin->id,
            'jenis' => 'pemasukan',
            'sumber' => 'kas_harian',
            'nominal' => 10000,
            'tanggal_transaksi' => now(),
            'metode' => 'tunai',
            'status' => 'valid',
        ]);

        $this->actingAs($admin)
            ->delete(route('bendahara.siswa.bulk-destroy'), [
                'siswa_ids' => [$studentWithTransaction, $studentWithoutTransaction],
            ])
            ->assertRedirect(route('bendahara.siswa.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('siswa', 2);
    }

    private function createClass(): int
    {
        return DB::table('kelas')->insertGetId([
            'nama_kelas' => 'Kelas Uji',
            'created_at' => now(),
            'updated_at' => now(),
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

    private function createBendahara(int $kelasId): User
    {
        return User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelasId,
        ]);
    }
}
