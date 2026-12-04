
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internship_evaluations', function (Blueprint $table): void {
            $table->id();

            // Satu evaluasi akhir untuk satu periode magang.
            $table->foreignId('internship_id')
                ->unique('internship_evaluations_internship_unique')
                ->constrained('internships')
                ->restrictOnDelete();

            // Pengawas Bidang yang bertanggung jawab
            // memberikan evaluasi akhir.
            $table->foreignId('evaluator_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Status: draft atau submitted.
            $table->string('status', 20)->default('draft');

            // Nilai akhir hasil perhitungan sistem.
            // Kosong selama evaluasi belum dikirim.
            $table->decimal('final_score', 5, 2)->nullable();

            $table->dateTime('submitted_at')->nullable();

            $table->timestamps();

            $table->index(
                ['evaluator_id', 'status'],
                'internship_evaluations_evaluator_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internship_evaluations');
    }
};
