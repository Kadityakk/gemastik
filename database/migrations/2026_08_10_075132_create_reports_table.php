<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('title');
            $table->text('description');

            $table->foreignId('category_id')
                ->constrained('report_categories')
                ->restrictOnDelete();

            $table->foreignId('agency_id')
                ->constrained('agencies')
                ->restrictOnDelete();

            $table->string('address_text')->nullable();

            $table->string('damage_level')->nullable();

            $table->string('status')
                ->default('baru_masuk');

            $table->text('rejection_reason')->nullable();

            $table->timestamp('sla_deadline')->nullable();

            $table->foreignId('duplicate_of_report_id')
                ->nullable()
                ->constrained('reports')
                ->nullOnDelete();

            $table->unsignedInteger('reporter_count')
                ->default(1);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
