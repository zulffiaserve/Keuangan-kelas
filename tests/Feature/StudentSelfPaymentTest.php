<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Tabungan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentSelfPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_page_shows_empty_state_when_class_has_no_payment_methods(): void
    {
        $kelas = $this->createClass();
        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $this->createStudent($kelas->id, $studentUser->id, 'Mahasiswa Uji', '001');

        $this->actingAs($studentUser)
            ->get(route('pembayaran.form'))
            ->assertOk()
            ->assertSee('Metode pembayaran belum tersedia')
            ->assertSee('Silakan hubungi bendahara')
            ->assertDontSee('name="bukti_transfer"', false);
    }

    public function test_payment_proof_upload_rejects_files_over_two_megabytes_or_wrong_format(): void
    {
        $kelas = $this->createClass();
        $kelas->update([
            'rekening_tujuan' => [[
                'name' => 'BCA',
                'number' => '1234567890',
                'holder' => 'Bendahara',
            ]],
        ]);
        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $student = $this->createStudent($kelas->id, $studentUser->id, 'Mahasiswa Uji', '001');
        Storage::fake('public');

        foreach ([
            UploadedFile::fake()->image('bukti-besar.png')->size(2049),
            UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
        ] as $proof) {
            $this->actingAs($studentUser)
                ->from(route('pembayaran.form'))
                ->post(route('pembayaran.store'), [
                    'siswa_id' => $student->id,
                    'metode_pembayaran' => 'transfer_bank',
                    'tujuan_bank' => 'BCA',
                    'nominal' => 10000,
                    'bukti_transfer' => $proof,
                ])
                ->assertRedirect(route('pembayaran.form'))
                ->assertSessionHasErrors('bukti_transfer');
        }

        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_student_can_pay_to_a_dynamically_configured_ewallet(): void
    {
        Storage::fake('public');
        $kelas = $this->createClass();
        $kelas->update([
            'rekening_tujuan' => [
                [
                    'name' => 'DANA',
                    'number' => '081234567890',
                    'holder' => 'Bendahara Kelas',
                ],
            ],
        ]);
        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $student = $this->createStudent($kelas->id, $studentUser->id, 'Siswa Uji', '001');
        $program = Tabungan::create([
            'kelas_id' => $kelas->id,
            'nama_program' => 'Tabungan Wisuda',
            'target_total' => 100000,
            'target_per_siswa' => 10000,
            'status' => 'aktif',
        ]);

        $this->actingAs($studentUser)
            ->get(route('pembayaran.form'))
            ->assertOk()
            ->assertSee('DANA')
            ->assertSee('081234567890')
            ->assertSee('Bendahara Kelas')
            ->assertSee('value="DANA"', false);
        $this->get(route('pembayaran.form'))
            ->assertSee('Tabungan Wisuda')
            ->assertDontSee('Tabungan Field Trip</option>');

        $this->post(route('pembayaran.store'), [
            'siswa_id' => $student->id,
            'sumber' => 'kas_harian',
            'metode_pembayaran' => 'transfer_bank',
            'tujuan_bank' => 'DANA',
            'nominal' => 25000,
            'bukti_transfer' => UploadedFile::fake()->image('bukti-dana.png'),
        ])->assertRedirect(route('pembayaran.form'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'siswa_id' => $student->id,
            'tujuan_bank' => 'DANA',
            'status' => 'pending',
        ]);

        $this->post(route('pembayaran.store'), [
            'siswa_id' => $student->id,
            'tabungan_id' => $program->id,
            'metode_pembayaran' => 'transfer_bank',
            'tujuan_bank' => 'DANA',
            'nominal' => 50000,
            'bukti_transfer' => UploadedFile::fake()->image('bukti-wisuda.png'),
        ])->assertRedirect(route('pembayaran.form'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', [
            'siswa_id' => $student->id,
            'tabungan_id' => $program->id,
            'sumber' => 'tabungan_field_trip',
            'status' => 'pending',
        ]);
    }

    public function test_student_can_submit_a_payment_for_their_own_account(): void
    {
        Storage::fake('public');
        $kelas = $this->createClass();
        $kelas->update([
            'rekening_tujuan' => [[
                'name' => 'BCA',
                'number' => '1234567890',
                'holder' => 'Bendahara',
            ]],
        ]);
        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $otherUser = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $student = $this->createStudent($kelas->id, $studentUser->id, 'Siswa Uji', '001');
        $this->createStudent($kelas->id, $otherUser->id, 'Siswa Lain', '002');
        $this->actingAs($studentUser);
        $category = Kategori::query()
            ->where('nama_kategori', 'Iuran Kas Kelas')
            ->where('is_active', true)
            ->firstOrFail();

        $this->actingAs($studentUser)
            ->get(route('pembayaran.form'))
            ->assertOk()
            ->assertSee('001 - Siswa Uji')
            ->assertDontSee('Siswa Lain');

        $this->post(route('pembayaran.store'), [
            'siswa_id' => $student->id,
            'sumber' => 'kas_harian',
            'metode_pembayaran' => 'transfer_bank',
            'tujuan_bank' => 'BCA',
            'nominal' => 25000,
            'bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
        ])
            ->assertRedirect(route('pembayaran.form'))
            ->assertSessionHas('success');

        $transaksi = Transaksi::query()->sole();
        $this->assertSame('pending', $transaksi->status);
        $this->assertSame('transfer_bank', $transaksi->metode_pembayaran);
        $this->assertSame('BCA', $transaksi->tujuan_bank);
        $this->assertSame('pemasukan', $transaksi->jenis);
        $this->assertSame((string) $student->id, (string) $transaksi->siswa_id);
        $this->assertSame((string) $category->id, (string) $transaksi->kategori_id);
        Storage::disk('public')->assertExists($transaksi->bukti_transfer);

        $this->post(route('pembayaran.store'), [
            'siswa_id' => DB::table('siswa')->where('nis', '002')->value('id'),
            'sumber' => 'kas_harian',
            'metode_pembayaran' => 'transfer_bank',
            'tujuan_bank' => 'BCA',
            'nominal' => 25000,
            'bukti_transfer' => UploadedFile::fake()->image('bukti-lain.png'),
        ])->assertSessionHasErrors('siswa_id');
    }

    public function test_bendahara_can_approve_reject_and_view_pending_payment_evidence(): void
    {
        Storage::fake('public');
        $kelas = $this->createClass();
        $admin = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $category = Kategori::create([
            'kelas_id' => $kelas->id,
            'nama_kategori' => 'Iuran Kas Kelas',
            'jenis' => 'pemasukan',
            'is_active' => true,
        ]);
        Storage::disk('public')->put('bukti_transfer/pending.png', 'image content');
        $approved = $this->createPendingTransaction($admin, $category, 'TRX-APPROVE', 'bukti_transfer/pending.png');
        $rejected = $this->createPendingTransaction($admin, $category, 'TRX-REJECT', 'bukti_transfer/pending.png');

        $this->actingAs($admin)
            ->get(route('bendahara.dashboard'))
            ->assertOk()
            ->assertSee('Pembayaran menunggu verifikasi')
            ->assertSee(route('bendahara.transaksi.approve', $approved))
            ->assertSee(route('bendahara.transaksi.reject', $rejected));

        $this->get(route('bendahara.transaksi.bukti', $approved))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->patch(route('bendahara.transaksi.approve', $approved))
            ->assertSessionHas('success');
        $this->patch(route('bendahara.transaksi.reject', $rejected))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi', ['id' => $approved->id, 'status' => 'valid']);
        $this->assertDatabaseHas('transaksi', ['id' => $rejected->id, 'status' => 'ditolak']);

        $proofToDelete = 'bukti_transfer/dihapus.png';
        Storage::disk('public')->put($proofToDelete, 'image content');
        $transactionToDelete = $this->createPendingTransaction(
            $admin,
            $category,
            'TRX-DELETE',
            $proofToDelete
        );

        $this->delete(route('bendahara.transaksi.destroy', $transactionToDelete))
            ->assertRedirect(route('bendahara.transaksi.index'))
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($proofToDelete);
    }

    private function createClass(): Kelas
    {
        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas Uji',
        ]);
        foreach (['Iuran Kas Kelas', 'Tabungan Field Trip'] as $name) {
            Kategori::create([
                'kelas_id' => $kelas->id,
                'nama_kategori' => $name,
                'jenis' => 'pemasukan',
                'is_active' => true,
            ]);
        }

        return $kelas;
    }

    private function createStudent(int $classId, int $userId, string $name, string $nis): Siswa
    {
        return Siswa::create([
            'kelas_id' => $classId,
            'user_id' => $userId,
            'nama_siswa' => $name,
            'nis' => $nis,
            'status' => 'aktif',
        ]);
    }

    private function createPendingTransaction(
        User $admin,
        Kategori $category,
        string $code,
        string $proof
    ): Transaksi {
        return Transaksi::create([
            'kelas_id' => $admin->kelas_id,
            'kode_transaksi' => $code,
            'kategori_id' => $category->id,
            'user_id' => $admin->id,
            'jenis' => 'pemasukan',
            'sumber' => 'kas_harian',
            'nominal' => 25000,
            'tanggal_transaksi' => now(),
            'metode' => 'transfer',
            'metode_pembayaran' => 'transfer_bank',
            'tujuan_bank' => 'BCA',
            'bukti_transfer' => $proof,
            'status' => 'pending',
        ]);
    }
}
