<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_cannot_view_another_classes_transactions_students_or_payment_details(): void
    {
        $kelasA = Kelas::create([
            'nama_kelas' => 'Kelas A',
            'kode_kelas' => 'KLS-TEST-A',
            'rekening_tujuan' => [[
                'name' => 'Bank A',
                'number' => '111111',
                'holder' => 'Pemilik A',
            ]],
        ]);
        $kelasB = Kelas::create([
            'nama_kelas' => 'Kelas B',
            'kode_kelas' => 'KLS-TEST-B',
            'rekening_tujuan' => [[
                'name' => 'Bank Rahasia B',
                'number' => '222222',
                'holder' => 'Pemilik B',
            ]],
        ]);
        $bendaharaA = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelasA->id,
        ]);
        $studentA = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'kelas_id' => $kelasA->id,
        ]);

        $studentIdA = $this->insertStudent($kelasA->id, $studentA->id, 'Alya A', 'A-001');
        $studentIdB = $this->insertStudent($kelasB->id, null, 'Bima B', 'B-001');
        $categoryA = $this->insertCategory($kelasA->id, 'Iuran Kas Kelas');
        $categoryB = $this->insertCategory($kelasB->id, 'Iuran Kas Kelas');
        $this->insertTransaction($kelasA->id, $studentIdA, $categoryA, 'TRX-TENANT-A', 1000);
        $this->insertTransaction($kelasB->id, $studentIdB, $categoryB, 'TRX-TENANT-B', 9000);
        $pendingTransactionId = $this->insertTransaction(
            $kelasB->id,
            $studentIdB,
            $categoryB,
            'TRX-TENANT-B-PENDING',
            5000,
            'pending'
        );

        $this->actingAs($bendaharaA)
            ->get(route('bendahara.transaksi.index'))
            ->assertOk()
            ->assertSee('TRX-TENANT-A')
            ->assertDontSee('TRX-TENANT-B')
            ->assertDontSee('Bima B');

        $this->get(route('bendahara.dashboard'))
            ->assertOk()
            ->assertSee('Rp1.000')
            ->assertDontSee('Rp9.000')
            ->assertDontSee('Bima B');

        $this->get(route('bendahara.laporan'))
            ->assertOk()
            ->assertSee('Rp1.000')
            ->assertDontSee('Rp9.000')
            ->assertDontSee('Bima B');

        $this->get(route('bendahara.siswa.index'))
            ->assertOk()
            ->assertSee('Alya A')
            ->assertDontSee('Bima B');

        $this->get(route('bendahara.siswa.show', $studentIdB))->assertNotFound();
        $this->patch(route('bendahara.transaksi.approve', $pendingTransactionId))->assertNotFound();
        $this->patch(route('bendahara.transaksi.reject', $pendingTransactionId))->assertNotFound();
        $this->assertDatabaseHas('transaksi', [
            'id' => $pendingTransactionId,
            'status' => 'pending',
        ]);

        $this->actingAs($bendaharaA)
            ->post(route('bendahara.siswa.store'), [
                'kelas_id' => $kelasB->id,
                'nama_siswa' => 'Siswa Baru A',
                'nis' => 'A-002',
                'jenis_kelamin' => 'Perempuan',
            ])
            ->assertRedirect(route('bendahara.siswa.index'));
        $this->assertDatabaseHas('siswa', [
            'nis' => 'A-002',
            'kelas_id' => $kelasA->id,
        ]);

        $this->actingAs($studentA)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('Alya A')
            ->assertDontSee('Bima B')
            ->assertDontSee('Rp9.000');

        $this->get(route('pembayaran.form'))
            ->assertOk()
            ->assertSee('Bank A')
            ->assertDontSee('Bank Rahasia B')
            ->assertDontSee('222222')
            ->assertDontSee('Pemilik B');
    }

    private function insertStudent(int $kelasId, ?int $userId, string $name, string $nis): int
    {
        return DB::table('siswa')->insertGetId([
            'kelas_id' => $kelasId,
            'user_id' => $userId,
            'nama_siswa' => $name,
            'nis' => $nis,
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertCategory(int $kelasId, string $name): int
    {
        return DB::table('kategori')->insertGetId([
            'kelas_id' => $kelasId,
            'nama_kategori' => $name,
            'jenis' => 'pemasukan',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertTransaction(
        int $kelasId,
        int $studentId,
        int $categoryId,
        string $code,
        int $amount,
        string $status = 'valid'
    ): int {
        return DB::table('transaksi')->insertGetId([
            'kelas_id' => $kelasId,
            'kode_transaksi' => $code,
            'siswa_id' => $studentId,
            'kategori_id' => $categoryId,
            'jenis' => 'pemasukan',
            'sumber' => 'kas_harian',
            'nominal' => $amount,
            'tanggal_transaksi' => now(),
            'metode' => 'tunai',
            'metode_pembayaran' => 'cash',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
