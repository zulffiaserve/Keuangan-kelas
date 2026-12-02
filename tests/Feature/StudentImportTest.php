<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_import_multiple_students_from_pasted_spreadsheet_rows(): void
    {
        $kelasMi = $this->createClass('MI 3C');
        $admin = $this->createBendahara($kelasMi);
        $rows = implode("\t", ['Nama', 'NIS', 'Jenis kelamin', 'Kelas'])."\n"
            .implode("\t", ['Alya Putri', '24001', 'Perempuan', 'MI 3C'])."\n"
            .implode("\t", ['Bima Pratama', '24002', 'Laki-laki', 'MI 3C', '08123456789', 'Siti', '08123456780']);

        $this->actingAs($admin)
            ->post(route('bendahara.siswa.import.store'), ['daftar_siswa' => $rows])
            ->assertRedirect(route('bendahara.siswa.index'))
            ->assertSessionHas('success', '2 mahasiswa berhasil diimpor.');

        $this->assertDatabaseHas('siswa', [
            'nama_siswa' => 'Alya Putri',
            'nis' => '24001',
            'kelas_id' => $kelasMi->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('siswa', [
            'nama_siswa' => 'Bima Pratama',
            'nis' => '24002',
            'kelas_id' => $kelasMi->id,
            'no_hp_siswa' => '08123456789',
            'nama_wali' => 'Siti',
            'no_hp_wali' => '08123456780',
        ]);

        $this->get(route('bendahara.siswa.index'))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee('Bima Pratama');
    }

    public function test_bendahara_can_import_a_space_separated_text_row(): void
    {
        $kelas = $this->createClass('MI 3C');
        $admin = $this->createBendahara($kelas);

        $this->actingAs($admin)
            ->post(route('bendahara.siswa.import.store'), [
                'daftar_siswa' => 'Sondang Imelda 25781103 Perempuan MI3C',
            ])
            ->assertRedirect(route('bendahara.siswa.index'))
            ->assertSessionHas('success', '1 mahasiswa berhasil diimpor.');

        $this->assertDatabaseHas('siswa', [
            'nama_siswa' => 'Sondang Imelda',
            'nis' => '25781103',
            'jenis_kelamin' => 'Perempuan',
            'kelas_id' => $kelas->id,
        ]);
    }

    public function test_import_rejects_duplicate_nis_without_saving_any_valid_rows(): void
    {
        $kelas = $this->createClass('MI 3C');
        $admin = $this->createBendahara($kelas);
        $kelasId = $kelas->id;
        DB::table('siswa')->insert([
            'kelas_id' => $kelasId,
            'nama_siswa' => 'Siswa Lama',
            'nis' => '24001',
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $rows = implode("\t", ['Siswa Baru', '24002', 'Perempuan', 'MI 3C'])."\n"
            .implode("\t", ['Duplikat', '24001', 'Laki-laki', 'MI 3C']);

        $this->actingAs($admin)
            ->from(route('bendahara.siswa.import'))
            ->post(route('bendahara.siswa.import.store'), ['daftar_siswa' => $rows])
            ->assertRedirect(route('bendahara.siswa.import'))
            ->assertSessionHasErrors('daftar_siswa');

        $this->assertDatabaseMissing('siswa', ['nis' => '24002']);
        $this->assertDatabaseCount('siswa', 1);
    }

    public function test_bendahara_can_import_an_xlsx_file(): void
    {
        $kelas = $this->createClass('MI 3C');
        $admin = $this->createBendahara($kelas);
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            ['Nama', 'NIS', 'Jenis kelamin', 'Kelas'],
            ['Rina Putri', '00125', 'Perempuan', 'MI 3C'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'siswa-');
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
        $content = file_get_contents($path);
        unlink($path);

        $this->actingAs($admin)
            ->post(route('bendahara.siswa.import.store'), [
                'file' => UploadedFile::fake()->createWithContent('daftar-siswa.xlsx', $content),
            ])
            ->assertRedirect(route('bendahara.siswa.index'))
            ->assertSessionHas('success', '1 mahasiswa berhasil diimpor.');

        $this->assertDatabaseHas('siswa', [
            'nama_siswa' => 'Rina Putri',
            'nis' => '00125',
            'jenis_kelamin' => 'Perempuan',
            'kelas_id' => $kelas->id,
        ]);
    }

    public function test_mi_3d_class_data_is_moved_to_mi_3c_without_losing_students(): void
    {
        $kelasTujuan = Kelas::create([
            'nama_kelas' => 'MI 3C',
            'tahun_ajaran' => '2025/2026',
        ]);
        $kelasDigabung = Kelas::create([
            'nama_kelas' => 'MI 3D',
            'tahun_ajaran' => '2025/2026',
        ]);
        $kelasDiubah = Kelas::create([
            'nama_kelas' => 'MI 3D',
            'tahun_ajaran' => '2026/2027',
        ]);
        $siswaGabungId = $this->createStudentInClass($kelasDigabung->id, '26001');
        $siswaUbahId = $this->createStudentInClass($kelasDiubah->id, '26002');
        $migration = require database_path('migrations/2026_11_18_000001_rename_mi_3d_class_to_mi_3c.php');

        $migration->up();

        $this->assertDatabaseMissing('kelas', ['id' => $kelasDigabung->id]);
        $this->assertDatabaseHas('siswa', [
            'id' => $siswaGabungId,
            'kelas_id' => $kelasTujuan->id,
        ]);
        $this->assertDatabaseHas('kelas', [
            'id' => $kelasDiubah->id,
            'nama_kelas' => 'MI 3C',
        ]);
        $this->assertDatabaseHas('siswa', [
            'id' => $siswaUbahId,
            'kelas_id' => $kelasDiubah->id,
        ]);
    }

    private function createClass(string $name): Kelas
    {
        return Kelas::create(['nama_kelas' => $name]);
    }

    private function createBendahara(Kelas $kelas): User
    {
        return User::factory()->create([
            'role' => 'bendahara',
            'is_active' => true,
            'kelas_id' => $kelas->id,
        ]);
    }

    private function createStudentInClass(int $kelasId, string $nis): int
    {
        return DB::table('siswa')->insertGetId([
            'kelas_id' => $kelasId,
            'nama_siswa' => 'Siswa '.$nis,
            'nis' => $nis,
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
