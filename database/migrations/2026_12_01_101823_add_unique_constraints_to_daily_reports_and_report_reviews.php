<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buat indeks unik terlebih dahulu agar foreign key
        // internship_id tetap memiliki indeks pendukung.
        Schema::table('daily_reports', function (Blueprint $table): void {
            $table->unique(
                ['internship_id', 'report_date'],
                'daily_reports_internship_report_date_unique'
            );
        });

        // Setelah indeks pengganti tersedia, indeks lama dapat dihapus.
        Schema::table('daily_reports', function (Blueprint $table): void {
            $table->dropIndex(
                'daily_reports_internship_report_date_index'
            );
        });

        // Satu versi laporan hanya boleh memiliki satu keputusan final.
        Schema::table('report_reviews', function (Blueprint $table): void {
            $table->unique(
                'report_version_id',
                'report_reviews_report_version_unique'
            );
        });
    }

    public function down(): void
    {
        // Pulihkan indeks biasa terlebih dahulu agar foreign key
        // tetap memiliki indeks pendukung.
        Schema::table('daily_reports', function (Blueprint $table): void {
            $table->index(
                ['internship_id', 'report_date'],
                'daily_reports_internship_report_date_index'
            );
        });

        // Setelah indeks biasa tersedia, indeks unik dapat dihapus.
        Schema::table('daily_reports', function (Blueprint $table): void {
            $table->dropUnique(
                'daily_reports_internship_report_date_unique'
            );
        });

        Schema::table('report_reviews', function (Blueprint $table): void {
            $table->dropUnique(
                'report_reviews_report_version_unique'
            );
        });
    }
};