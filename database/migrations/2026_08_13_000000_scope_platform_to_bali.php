<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ruang lingkup produk dipersempit dari seluruh Indonesia menjadi Provinsi
     * Bali saja.
     *
     * - `agencies.regency` : kabupaten/kota Bali yang menaungi instansi, dasar
     *   auto-routing "kategori + daerah → instansi".
     * - `reports.regency`  : daerah laporan, ditebak dari koordinat saat submit
     *   dan disimpan agar filter daerah tetap satu query tanpa perhitungan
     *   geospasial (SQLite dipakai di test, lihat CLAUDE.md).
     * - `users.origin_city` dihapus: seluruh pengguna berada di Bali, sehingga
     *   asal kota/kabupaten tidak lagi ditanyakan saat mendaftar.
     */
    public function up(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->string('regency')->nullable()->index()->after('coverage_area');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->string('regency')->nullable()->index()->after('address_text');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('origin_city');
        });
    }

    public function down(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropIndex(['regency']);
            $table->dropColumn('regency');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['regency']);
            $table->dropColumn('regency');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('origin_city')->nullable();
        });
    }
};
