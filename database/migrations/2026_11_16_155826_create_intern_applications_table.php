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
        Schema::create('intern_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('applicant_id')->nullable()->constrained(table: 'users')->nullOnDelete();
            $table->string('applicant_name', 255);
            $table->string('applicant_email', 255)->nullable();
            $table->string('applicant_phone', 32)->nullable();
            $table->string('status', 32);
            $table->dateTime('submitted_at');
            $table->foreignId('decided_by_id')->nullable()->constrained(table: 'users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->index(['status', 'submitted_at'], 'intern_applications_status_submitted_at_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intern_applications');
    }
};
