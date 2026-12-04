
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internship_evaluation_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('internship_evaluation_id')
                ->constrained('internship_evaluations')
                ->restrictOnDelete();

            $table->foreignId('evaluation_component_id')
                ->constrained('evaluation_components')
                ->restrictOnDelete();

            // Snapshot nama dan bobot saat evaluasi dibuat.
            // Perubahan konfigurasi komponen tidak mengubah riwayat.
            $table->string('component_name', 120);
            $table->decimal('weight', 5, 2);

            // Nilai yang diberikan Pengawas Bidang: 0 sampai 100.
            $table->decimal('score', 5, 2);

            $table->text('note')->nullable();

            $table->timestamps();

            $table->unique(
                ['internship_evaluation_id', 'evaluation_component_id'],
                'internship_eval_items_component_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internship_evaluation_items');
    }
};
