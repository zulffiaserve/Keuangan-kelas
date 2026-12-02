<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_users_default_to_the_student_role_instead_of_admin(): void
    {
        $user = User::create([
            'name' => 'Default Role User',
            'email' => 'default-role@example.com',
            'password' => 'password',
        ]);

        $this->assertSame('mahasiswa', $user->fresh()->role);
    }
}
