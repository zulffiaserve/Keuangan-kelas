<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_manage_qris_and_bank_accounts_from_settings(): void
    {
        Storage::fake('public');
        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas Uji',
        ]);
        $admin = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        Siswa::create([
            'kelas_id' => $kelas->id,
            'user_id' => $student->id,
            'nama_siswa' => 'Siswa Uji',
            'nis' => '001',
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->put(route('bendahara.pengaturan.pembayaran.update'), [
                'qris_image' => UploadedFile::fake()->image('qris.png'),
                'bank_accounts' => [
                    [
                        'name' => 'SeaBank',
                        'number' => '1234567890',
                        'holder' => 'Bendahara Kelas',
                    ],
                    [
                        'name' => 'DANA',
                        'number' => '081234567890',
                        'holder' => 'Bendahara Kelas',
                    ],
                ],
            ])
            ->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHas('success');

        $kelas->refresh();
        $this->assertSame('SeaBank', $kelas->rekening_tujuan[0]['name']);
        $this->assertSame('DANA', $kelas->rekening_tujuan[1]['name']);
        $qrisPath = $kelas->qris_path;
        Storage::disk('public')->assertExists($qrisPath);

        $this->actingAs($admin)
            ->put(route('bendahara.pengaturan.pembayaran.update'), [
                'qris_image' => UploadedFile::fake()->image('qris-baru.png'),
                'bank_accounts' => [
                    [
                        'name' => 'SeaBank',
                        'number' => '1234567890',
                        'holder' => 'Bendahara Kelas',
                    ],
                    [
                        'name' => 'DANA',
                        'number' => '081234567890',
                        'holder' => 'Bendahara Kelas',
                    ],
                ],
            ])
            ->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHas('success');

        $kelas->refresh();
        $replacementQrisPath = $kelas->qris_path;
        $this->assertNotSame($qrisPath, $replacementQrisPath);
        Storage::disk('public')->assertMissing($qrisPath);
        Storage::disk('public')->assertExists($replacementQrisPath);
        $qrisPath = $replacementQrisPath;

        $this->actingAs($admin)
            ->get(route('bendahara.pengaturan'))
            ->assertOk()
            ->assertSee('Hapus gambar QRIS')
            ->assertSee('bank_accounts[0][name]')
            ->assertSee('SeaBank')
            ->assertSee('DANA');

        $this->get(route('pembayaran.qris'))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
        $this->actingAs($student)
            ->get(route('pembayaran.form'))
            ->assertOk()
            ->assertSee('1234567890')
            ->assertSee('081234567890')
            ->assertSee('SeaBank')
            ->assertSee('DANA')
            ->assertSee('Bendahara Kelas');

        $this->actingAs($admin)
            ->from(route('bendahara.pengaturan'))
            ->delete(route('bendahara.pengaturan.pembayaran.qris.delete'))
            ->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHas('success');

        $kelas->refresh();
        $this->assertNull($kelas->qris_path);
        Storage::disk('public')->assertMissing($qrisPath);
        $this->get(route('pembayaran.qris'))->assertNotFound();
    }

    public function test_qris_upload_rejects_files_over_two_megabytes(): void
    {
        Storage::fake('public');
        $kelas = Kelas::create(['nama_kelas' => 'Kelas Uji']);
        $admin = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($admin)
            ->from(route('bendahara.pengaturan'))
            ->put(route('bendahara.pengaturan.pembayaran.update'), [
                'qris_image' => UploadedFile::fake()->image('qris.png')->size(2049),
            ])
            ->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHasErrors('qris_image');

        $this->assertNull($kelas->fresh()->qris_path);
    }
}
