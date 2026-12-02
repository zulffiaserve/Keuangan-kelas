<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiTreasurerTest extends TestCase
{
    use RefreshDatabase;

    public function test_primary_can_invite_assistant_who_can_manage_class_finances_but_not_sensitive_settings(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'Kelas Uji']);
        $primary = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $categoryId = DB::table('kategori')->insertGetId([
            'kelas_id' => $kelas->id,
            'nama_kategori' => 'Iuran Kas Kelas',
            'jenis' => 'pemasukan',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($primary)
            ->post(route('bendahara.pengaturan.bendahara.store'), [
                'name' => 'Bendahara Pendamping',
                'email' => 'pendamping@example.com',
            ])
            ->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHas('treasurer_invitation_url');

        $url = $response->getSession()->get('treasurer_invitation_url');
        $token = basename(parse_url($url, PHP_URL_PATH));
        $invitation = DB::table('class_treasurer_invitations')->sole();
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);

        $this->post(route('logout'));
        $this->get(route('treasurer-invitation.show', $token))
            ->assertOk()
            ->assertSee('Bendahara Pendamping')
            ->assertSee('Kelas Uji');
        $this->post(route('treasurer-invitation.accept', $token), [
            'email' => 'pendamping@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('bendahara.dashboard'));

        $assistant = User::query()->where('email', 'pendamping@example.com')->sole();
        $this->assertSame($kelas->id, $assistant->kelas_id);
        $this->assertTrue(Hash::check('password', $assistant->password));
        $this->assertDatabaseHas('class_treasurers', [
            'class_id' => $kelas->id,
            'user_id' => $assistant->id,
            'position' => 'pendamping',
        ]);

        $this->get(route('bendahara.transaksi.index'))->assertOk();
        $this->get(route('bendahara.tabungan'))->assertOk();
        $this->get(route('bendahara.program-tabungan.index'))->assertOk();
        $this->get(route('bendahara.pengaturan'))->assertForbidden();

        $this->post(route('bendahara.transaksi.store'), [
            'kategori_id' => $categoryId,
            'jenis' => 'pemasukan',
            'nominal' => 20,
            'tanggal_transaksi' => now()->format('Y-m-d H:i:s'),
            'metode' => 'tunai',
            'keterangan' => 'Dicatat pendamping',
        ])->assertRedirect(route('bendahara.transaksi.index'));

        $this->assertDatabaseHas('transaksi', [
            'kelas_id' => $kelas->id,
            'user_id' => $assistant->id,
            'nominal' => 20000,
            'keterangan' => 'Dicatat pendamping',
        ]);
    }

    public function test_only_primary_can_remove_assistant_and_assistant_cannot_manage_treasurers(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'Kelas Uji']);
        $primary = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
        $assistant = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($assistant)
            ->delete(route('bendahara.pengaturan.bendahara.destroy', $primary->id))
            ->assertForbidden();
        $this->delete(route('bendahara.pengaturan.bendahara.destroy', $assistant->id))
            ->assertForbidden();
        $this->assertDatabaseHas('class_treasurers', [
            'class_id' => $kelas->id,
            'user_id' => $assistant->id,
            'position' => 'pendamping',
        ]);

        $this->actingAs($primary)
            ->delete(route('bendahara.pengaturan.bendahara.destroy', $assistant->id))
            ->assertRedirect(route('bendahara.pengaturan'));
        $this->assertDatabaseMissing('class_treasurers', [
            'class_id' => $kelas->id,
            'user_id' => $assistant->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $assistant->id,
            'kelas_id' => null,
        ]);

        $this->post(route('bendahara.pengaturan.bendahara.store'), [
            'name' => $assistant->name,
            'email' => $assistant->email,
        ])->assertRedirect(route('bendahara.pengaturan'))
            ->assertSessionHas('success', 'Bendahara pendamping berhasil ditambahkan kembali.');
        $this->assertDatabaseHas('class_treasurers', [
            'class_id' => $kelas->id,
            'user_id' => $assistant->id,
            'position' => 'pendamping',
        ]);
    }

    public function test_ledger_search_input_has_no_inner_border(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'Kelas Uji']);
        $primary = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($primary)
            ->get(route('bendahara.transaksi.index'))
            ->assertOk()
            ->assertSee('class="search-field rounded-lg focus-within:ring-1"', false)
            ->assertSee('class="border-0 bg-transparent focus:ring-0 focus:outline-none"', false);
    }
}
