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
        Schema::create('attendance_correction_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained('attendance_records')->restrictOnDelete();
            $table->foreignId('actor_admin_id')->constrained('users')->restrictOnDelete();
            $table->string('action_type', 32);
            $table->json('before_values');
            $table->json('after_values');
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['attendance_record_id', 'created_at'], 'attendance_correction_audits_record_created_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_correction_audits');
    }
};
