
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_requests', function (Blueprint $table) {
            $table->id();

            // Periode magang yang menjadi dasar pengajuan.
            $table->foreignId('internship_id')
                ->constrained('internships')
                ->restrictOnDelete();

            // Diisi untuk pengajuan sanggah absensi.
            // Kosong untuk pengajuan izin dan sakit.
            $table->foreignId('attendance_record_id')
                ->nullable()
                ->constrained('attendance_records')
                ->restrictOnDelete();

            // correction, permission, atau sick.
            $table->string('request_type', 20);

            // Periode tanggal yang diajukan.
            $table->date('start_date');
            $table->date('end_date');

            // Waktu yang diklaim mahasiswa untuk pengajuan sanggah.
            $table->time('requested_check_in_at')->nullable();
            $table->time('requested_check_out_at')->nullable();

            // Alasan pengajuan.
            $table->text('reason');

            // Bukti pendukung (opsional).
            $table->string('evidence_path')->nullable();
            $table->string('evidence_original_name')->nullable();
            $table->string('evidence_mime_type', 100)->nullable();
            $table->unsignedBigInteger('evidence_size_bytes')->nullable();

            // Status: pending, approved, rejected.
            $table->string('status', 20)->default('pending');

            // Pengawas Bidang yang melakukan keputusan.
            $table->foreignId('reviewer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('reviewer_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            // Indeks untuk mempercepat pencarian pengajuan.
            $table->index(
                ['internship_id', 'start_date'],
                'attendance_requests_internship_date_idx'
            );

            $table->index(
                ['status', 'start_date'],
                'attendance_requests_status_date_idx'
            );

            $table->index(
                ['reviewer_id', 'status'],
                'attendance_requests_reviewer_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_requests');
    }
};
