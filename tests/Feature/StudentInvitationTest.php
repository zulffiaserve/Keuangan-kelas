<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\StudentInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_invite_a_student_and_the_student_claims_only_their_roster_record(): void
    {
        $classId = DB::table('kelas')->insertGetId([
            'nama_kelas' => 'Kelas Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $admin = User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $classId,
        ]);
        $student = Siswa::create([
            'kelas_id' => $classId,
            'nama_siswa' => 'Siswa Uji',
            'nis' => '001',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('bendahara.siswa.index'))
            ->post(route('bendahara.siswa.invite', $student))
            ->assertRedirect(route('bendahara.siswa.index'))
            ->assertSessionHas('student_invitation_url');

        $invitationUrl = $response->getSession()->get('student_invitation_url');
        $token = basename(parse_url($invitationUrl, PHP_URL_PATH));
        $invitation = StudentInvitation::query()->sole();

        $this->assertSame(hash('sha256', $token), $invitation->token_hash);
        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertTrue($invitation->expires_at->isFuture());

        $this->post(route('logout'));
        $this->get(route('student-invitation.show', $token))
            ->assertOk()
            ->assertSee('Siswa Uji')
            ->assertSee('001')
            ->assertSee('Aktifkan akun mahasiswa');

        $this->post(route('student-invitation.accept', $token), [
            'email' => 'siswa@example.com',
            'no_hp_siswa' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('mahasiswa.dashboard'));

        $user = User::query()->where('email', 'siswa@example.com')->sole();
        $student->refresh();
        $invitation->refresh();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame($classId, $user->kelas_id);
        $this->assertSame($user->id, $student->user_id);
        $this->assertSame('Siswa Uji', $user->name);
        $this->assertSame('081234567890', $student->no_hp_siswa);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertNotNull($invitation->accepted_at);

        $this->get(route('mahasiswa.dashboard'))->assertOk();
        $this->get(route('pembayaran.form'))->assertOk();
        $this->post(route('logout'));
        $this->get(route('student-invitation.show', $token))->assertNotFound();
    }

    public function test_student_invitation_can_only_be_created_by_bendahara_for_unlinked_active_students(): void
    {
        $classId = DB::table('kelas')->insertGetId([
            'nama_kelas' => 'Kelas Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'kelas_id' => $classId,
        ]);
        $student = Siswa::create([
            'kelas_id' => $classId,
            'nama_siswa' => 'Siswa Uji',
            'nis' => '001',
            'status' => 'aktif',
        ]);

        $this->actingAs($studentUser)
            ->post(route('bendahara.siswa.invite', $student))
            ->assertForbidden();

        $this->assertDatabaseCount('student_invitations', 0);
    }
}
