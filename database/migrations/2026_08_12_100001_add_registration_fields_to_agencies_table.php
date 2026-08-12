<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->string('agency_type')->nullable();
            $table->string('coverage_area')->nullable();
            $table->text('address')->nullable();
            $table->string('pic_name')->nullable();
            $table->string('pic_position')->nullable();
            $table->string('official_email')->nullable();
            $table->string('official_phone')->nullable();
            $table->string('legal_document_path')->nullable();

            // pending | approved | rejected — instansi baru bisa menerima
            // laporan setelah diverifikasi superadmin.
            $table->string('verification_status')->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'agency_type', 'coverage_area', 'address', 'pic_name', 'pic_position',
                'official_email', 'official_phone', 'legal_document_path',
                'verification_status', 'verified_by', 'verified_at', 'rejection_reason',
            ]);
        });
    }
};
