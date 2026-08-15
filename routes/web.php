<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\RegisterInstansi;
use App\Livewire\Auth\RegisterWarga;
use App\Livewire\Instansi\DaftarLaporan;
use App\Livewire\Instansi\KelolaPetugas;
use App\Livewire\Instansi\TindakLanjut;
use App\Livewire\Publik\Beranda;
use App\Livewire\Publik\DetailLaporanPublik;
use App\Livewire\Publik\InformasiLaporan;
use App\Livewire\Publik\PetaLaporan;
use App\Livewire\Publik\RaporKinerja;
use App\Livewire\Superadmin\VerifikasiInstansi;
use App\Livewire\Warga\BuatLaporan;
use App\Livewire\Warga\DetailLaporan;
use App\Livewire\Warga\RiwayatLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik
|--------------------------------------------------------------------------
*/

Route::livewire('/', Beranda::class)->name('beranda');
Route::livewire('/peta', PetaLaporan::class)->name('peta');
Route::livewire('/kinerja', RaporKinerja::class)->name('kinerja');

// Rute statis dideklarasikan sebelum rute berparameter {report}.
Route::livewire('/informasi-laporan', InformasiLaporan::class)->name('informasi');
Route::livewire('/informasi-laporan/{report}', DetailLaporanPublik::class)->name('informasi.detail');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::livewire('/masuk', Login::class)->name('masuk');
    Route::livewire('/daftar', RegisterWarga::class)->name('daftar');
    Route::livewire('/daftar/instansi', RegisterInstansi::class)->name('daftar.instansi');
});

Route::post('/keluar', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('beranda');
})->middleware('auth')->name('keluar');

/*
|--------------------------------------------------------------------------
| Halaman Terautentikasi
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Rute statis harus dideklarasikan sebelum /laporan/{report}.
    Route::livewire('/laporan/buat', BuatLaporan::class)
        ->middleware('role:warga')
        ->name('laporan.buat');

    Route::livewire('/laporan', RiwayatLaporan::class)->name('laporan.riwayat');
    Route::livewire('/laporan/{report}', DetailLaporan::class)->name('laporan.detail');

    Route::middleware('role:petugas|admin_instansi')->group(function () {
        Route::livewire('/instansi/laporan', DaftarLaporan::class)->name('instansi.laporan');
        Route::livewire('/instansi/laporan/{report}', TindakLanjut::class)->name('instansi.laporan.detail');
    });

    Route::livewire('/instansi/petugas', KelolaPetugas::class)
        ->middleware('role:admin_instansi')
        ->name('instansi.petugas');

    Route::livewire('/superadmin/instansi', VerifikasiInstansi::class)
        ->middleware('role:superadmin')
        ->name('superadmin.instansi');
});
