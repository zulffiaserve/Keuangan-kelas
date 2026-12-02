<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Kelas;
use App\Models\Tabungan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterKelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_bendahara_gets_a_class_and_editable_default_savings_program(): void
    {
        $this->get(route('kelas.register'))
            ->assertOk()
            ->assertSee('Daftarkan kelas baru');
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('kelas.register'));

        $response = $this->post(route('kelas.register.store'), [
            'nama_kelas' => 'XI IPA 1',
            'tahun_ajaran' => '2026/2027',
            'name' => 'Bendahara Uji',
            'email' => 'bendahara@example.com',
            'password' => 'Strong-Pass-123',
            'password_confirmation' => 'Strong-Pass-123',
        ]);

        $user = User::query()->where('email', 'bendahara@example.com')->sole();
        $kelas = Kelas::query()->findOrFail($user->kelas_id);

        $response->assertRedirect(route('bendahara.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('bendahara', $user->role);
        $this->assertSame('XI IPA 1', $kelas->nama_kelas);
        $this->assertNotEmpty($kelas->kode_kelas);
        $this->assertNull($kelas->qris_path);
        $this->assertNull($kelas->rekening_tujuan);
        $this->assertSame(2, Kategori::query()->count());
        $this->assertSame(0, $kelas->siswa()->count());
        $this->assertDatabaseHas('tabungan', [
            'kelas_id' => $kelas->id,
            'nama_program' => 'Tabungan Field Trip',
            'status' => 'aktif',
        ]);

        $this->get(route('bendahara.dashboard'))
            ->assertOk()
            ->assertSee('Rp0')
            ->assertSee('0 mahasiswa');
    }

    public function test_registration_rejects_duplicate_email_and_invalid_year(): void
    {
        User::factory()->create(['email' => 'used@example.com']);

        $this->from(route('kelas.register'))
            ->post(route('kelas.register.store'), [
                'nama_kelas' => 'Kelas Baru',
                'tahun_ajaran' => '2026',
                'name' => 'Bendahara Uji',
                'email' => 'used@example.com',
                'password' => 'Strong-Pass-123',
                'password_confirmation' => 'Strong-Pass-123',
            ])
            ->assertRedirect(route('kelas.register'))
            ->assertSessionHasErrors(['email', 'tahun_ajaran']);

        $this->assertDatabaseCount('kelas', 0);
    }
}
