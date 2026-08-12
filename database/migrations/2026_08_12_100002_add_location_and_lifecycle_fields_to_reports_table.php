<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            // Lokasi disimpan sebagai kolom desimal (bukan tipe POINT) agar skema
            // tetap portabel: aplikasi jalan di MySQL, test suite di SQLite.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Throttle reminder volume: satu grup tidak dikirimi reminder berulang.
            $table->timestamp('volume_alerted_at')->nullable();

            // Reminder H-2 SLA hanya dikirim sekali per laporan.
            $table->timestamp('sla_reminded_at')->nullable();
            $table->timestamp('sla_escalated_at')->nullable();

            $table->index(['status', 'agency_id']);
            $table->index('sla_deadline');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['status', 'agency_id']);
            $table->dropIndex(['sla_deadline']);
            $table->dropColumn([
                'latitude', 'longitude', 'accepted_at', 'completed_at',
                'volume_alerted_at', 'sla_reminded_at', 'sla_escalated_at',
            ]);
        });
    }
};
