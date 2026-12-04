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
        Schema::create('report_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_report_id')->constrained(table: 'daily_reports')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->foreignId('author_id')->constrained(table: 'users')->restrictOnDelete();
            $table->text('activity_description');
            $table->dateTime('submitted_at');
            $table->timestamp('created_at')->nullable();
            $table->unique(['daily_report_id', 'version_number'], 'report_versions_report_version_unique');
            $table->index(['author_id', 'submitted_at'], 'report_versions_author_submitted_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_versions');
    }
};
