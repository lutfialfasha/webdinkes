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
        Schema::create('daily_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_id')->constrained(table: 'internships')->restrictOnDelete();
            $table->date('report_date');
            $table->string('status', 32);
            $table->timestamps();
            $table->index(['internship_id', 'report_date'], 'daily_reports_internship_report_date_index');
            $table->index(['status', 'updated_at'], 'daily_reports_status_updated_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
    }
};
