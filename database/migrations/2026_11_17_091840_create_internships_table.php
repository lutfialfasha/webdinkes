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
        Schema::create('internships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intern_application_id')->constrained(table: 'intern_applications')->restrictOnDelete();
            $table->foreignId('student_id')->constrained(table: 'users')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 32);
            $table->index(['student_id', 'status'], 'internships_student_status_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internships');
    }
};
