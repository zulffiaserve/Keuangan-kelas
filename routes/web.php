<?php

use App\Http\Controllers\BendaharaDashboardController;
use App\Http\Controllers\BendaharaInsightsController;
use App\Http\Controllers\BendaharaSettingsController;
use App\Http\Controllers\MahasiswaDashboardController;
use App\Http\Controllers\PembayaranSiswaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterKelasController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\StudentInvitationController;
use App\Http\Controllers\TabunganController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\TreasurerInvitationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/daftar-kelas', [RegisterKelasController::class, 'create'])
        ->name('kelas.register');
    Route::post('/daftar-kelas', [RegisterKelasController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('kelas.register.store');

    Route::get('/undangan/siswa/{token}', [StudentInvitationController::class, 'show'])
        ->name('student-invitation.show');
    Route::post('/undangan/siswa/{token}', [StudentInvitationController::class, 'accept'])
        ->middleware('throttle:6,1')
        ->name('student-invitation.accept');
    Route::get('/undangan/bendahara/{token}', [TreasurerInvitationController::class, 'show'])
        ->name('treasurer-invitation.show');
    Route::post('/undangan/bendahara/{token}', [TreasurerInvitationController::class, 'accept'])
        ->middleware('throttle:6,1')
        ->name('treasurer-invitation.accept');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', function () {
        if (auth()->user()->role === 'bendahara') {
            return redirect()->route('bendahara.dashboard');
        }

        if (auth()->user()->role === 'mahasiswa') {
            return redirect()->route('mahasiswa.dashboard');
        }

        abort(403);
    })->name('dashboard');

    // Halaman khusus bendahara
    Route::middleware('role:bendahara')
        ->prefix('bendahara')
        ->name('bendahara.')
        ->group(function () {

            Route::get('/dashboard', [BendaharaDashboardController::class, 'index'])
                ->name('dashboard');
            Route::middleware('bendahara.position:utama')->group(function () {
                Route::get('/pengaturan', [BendaharaSettingsController::class, 'edit'])
                    ->name('pengaturan');
                Route::put('/pengaturan', [BendaharaSettingsController::class, 'update'])
                    ->name('pengaturan.update');
                Route::put('/pengaturan/pembayaran', [BendaharaSettingsController::class, 'updatePembayaran'])
                    ->name('pengaturan.pembayaran.update');
                Route::delete('/pengaturan/pembayaran/qris', [BendaharaSettingsController::class, 'deleteQris'])
                    ->name('pengaturan.pembayaran.qris.delete');
                Route::post('/pengaturan/bendahara', [BendaharaSettingsController::class, 'inviteTreasurer'])
                    ->name('pengaturan.bendahara.store');
                Route::delete('/pengaturan/bendahara/{userId}', [BendaharaSettingsController::class, 'removeTreasurer'])
                    ->whereNumber('userId')
                    ->name('pengaturan.bendahara.destroy');
            });

            Route::resource('program-tabungan', TabunganController::class)
                ->except(['show']);

            Route::get('/siswa/impor', [SiswaController::class, 'importForm'])
                ->name('siswa.import');
            Route::post('/siswa/impor', [SiswaController::class, 'import'])
                ->name('siswa.import.store');
            Route::delete('/siswa/bulk-delete', [SiswaController::class, 'bulkDestroy'])
                ->name('siswa.bulk-destroy');
            Route::resource('siswa', SiswaController::class);
            Route::post('/siswa/{siswa}/undangan', [StudentInvitationController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('siswa.invite');

            Route::resource('transaksi', TransaksiController::class)
                ->except(['show']);
            Route::get('/transaksi/{transaksi}/bukti', [TransaksiController::class, 'bukti'])
                ->name('transaksi.bukti');
            Route::patch('/transaksi/{transaksi}/approve', [TransaksiController::class, 'approve'])
                ->name('transaksi.approve');
            Route::patch('/transaksi/{transaksi}/reject', [TransaksiController::class, 'reject'])
                ->name('transaksi.reject');

            Route::get('/tabungan', [BendaharaInsightsController::class, 'tabungan'])
                ->name('tabungan');
            Route::get('/tabungan/tunggakan', [BendaharaInsightsController::class, 'tunggakan'])
                ->name('tabungan.tunggakan');
            Route::get('/laporan', [BendaharaInsightsController::class, 'laporan'])
                ->name('laporan');
        });

    // Halaman khusus mahasiswa
    Route::middleware('role:mahasiswa')
        ->prefix('mahasiswa')
        ->name('mahasiswa.')
        ->group(function () {

            Route::get('/dashboard', [
                MahasiswaDashboardController::class,
                'index',
            ])->name('dashboard');
        });

    Route::middleware('role:mahasiswa')
        ->group(function () {
            Route::get('/bayar', [PembayaranSiswaController::class, 'create'])
                ->name('pembayaran.form');
            Route::post('/bayar', [PembayaranSiswaController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('pembayaran.store');
        });

    Route::get('/pembayaran/qris', [PembayaranSiswaController::class, 'qris'])
        ->name('pembayaran.qris');
});

require __DIR__.'/auth.php';
