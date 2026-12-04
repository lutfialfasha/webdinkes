<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_appeals', function (Blueprint $table): void {
            $table->id();

            // Periode magang mahasiswa yang mengajukan sanggahan.
            $table->foreignId('internship_id')
                ->constrained('internships')
                ->restrictOnDelete();

            // Bisa kosong apabila tidak ada catatan absensi pada tanggal tersebut.
            $table->foreignId('attendance_record_id')
                ->nullable()
                ->constrained('attendance_records')
                ->restrictOnDelete();

            // Tanggal kehadiran yang disanggah.
            $table->date('attendance_date');

            // Alasan mahasiswa mengajukan sanggahan.
            $table->text('reason');

            // Status: pending, approved, rejected.
            $table->string('status', 20)->default('pending');

            // Admin/Pembimbing Utama yang memeriksa.
            $table->foreignId('reviewer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Catatan keputusan Admin.
            $table->text('reviewer_note')->nullable();

            // Waktu keputusan diberikan.
            $table->dateTime('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(
                ['internship_id', 'attendance_date'],
                'attendance_appeals_internship_date_idx'
            );

            $table->index(
                ['status', 'attendance_date'],
                'attendance_appeals_status_date_idx'
            );

            $table->index(
                ['reviewer_id', 'status'],
                'attendance_appeals_reviewer_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_appeals');
    }
};