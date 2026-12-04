<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offsite_attendances', function (Blueprint $table): void {
            $table->id();

            // Periode magang dan mahasiswa pemilik kegiatan.
            $table->foreignId('internship_id')
                ->constrained('internships')
                ->restrictOnDelete();

            // Informasi kegiatan tugas luar.
            $table->date('activity_date');
            $table->string('activity_name', 255);
            $table->string('activity_location', 255);
            $table->text('activity_description');

            // Waktu Check-In dan Check-Out menggunakan waktu server.
            $table->dateTime('check_in_at');
            $table->dateTime('check_out_at')->nullable();

            // Status proses kegiatan.
            $table->string('status', 32)->default('in_progress');

            // Informasi pengajuan untuk verifikasi.
            $table->dateTime('submitted_at')->nullable();

            // Verifikasi hanya dilakukan Pembimbing Utama (Admin).
            $table->foreignId('reviewer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('reviewer_note')->nullable();
            $table->dateTime('reviewed_at')->nullable();

            $table->timestamps();

            // Indeks pencarian kegiatan.
            $table->index(
                ['internship_id', 'activity_date'],
                'offsite_attendance_internship_date_idx'
            );

            $table->index(
                ['status', 'activity_date'],
                'offsite_attendance_status_date_idx'
            );

            $table->index(
                ['reviewer_id', 'status'],
                'offsite_attendance_reviewer_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offsite_attendances');
    }
};