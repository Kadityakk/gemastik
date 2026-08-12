<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Multi-select "Kategori Laporan yang Ditangani" pada pendaftaran
        // instansi — dasar auto-routing laporan ke instansi yang tepat.
        Schema::create('agency_report_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained('agencies')->cascadeOnDelete();
            $table->foreignId('report_category_id')->constrained('report_categories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['agency_id', 'report_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_report_category');
    }
};
