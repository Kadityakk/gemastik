<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agency_performance_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained('agencies')->cascadeOnDelete();

            // Periode dalam format YYYY-MM.
            $table->string('period');
            $table->unsignedInteger('total_reports')->default(0);
            $table->unsignedInteger('completed_reports')->default(0);
            $table->decimal('on_time_percentage', 5, 2)->default(0);
            $table->decimal('avg_delay_days', 6, 2)->default(0);
            $table->decimal('avg_rating', 3, 2)->nullable();
            $table->timestamps();

            $table->unique(['agency_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_performance_snapshots');
    }
};
