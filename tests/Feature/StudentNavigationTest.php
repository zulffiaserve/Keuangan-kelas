<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_forms_include_a_link_back_to_the_main_page(): void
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

        $this->actingAs($admin)
            ->get(route('bendahara.siswa.create'))
            ->assertOk()
            ->assertSee('Kembali ke halaman utama')
            ->assertSee(route('bendahara.dashboard'));
    }
}
