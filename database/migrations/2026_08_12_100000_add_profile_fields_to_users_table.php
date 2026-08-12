<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('gender')->nullable();
            $table->string('origin_city')->nullable();
            $table->string('phone')->nullable()->index();

            // Petugas & admin_instansi terikat ke satu instansi; warga null.
            $table->foreignId('agency_id')
                ->nullable()
                ->constrained('agencies')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['agency_id']);
            $table->dropColumn(['username', 'gender', 'origin_city', 'phone', 'agency_id']);
        });
    }
};
