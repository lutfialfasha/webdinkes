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
        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_id')->constrained(table: 'internships')->restrictOnDelete();
            $table->date('attendance_date');
            $table->dateTime('check_in_at')->nullable();
            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();
            $table->decimal('check_in_accuracy_meters', 8, 2)->nullable();
            $table->decimal('check_in_distance_meters', 9, 2)->nullable();
            $table->boolean('check_in_location_validated')->nullable();
            $table->string('check_in_validation_reason', 64)->nullable();
            $table->decimal('check_in_office_latitude', 10, 7)->nullable();
            $table->decimal('check_in_office_longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('check_in_geofence_radius_meters')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();
            $table->decimal('check_out_accuracy_meters', 8, 2)->nullable();
            $table->decimal('check_out_distance_meters', 9, 2)->nullable();
            $table->boolean('check_out_location_validated')->nullable();
            $table->string('check_out_validation_reason', 64)->nullable();
            $table->decimal('check_out_office_latitude', 10, 7)->nullable();
            $table->decimal('check_out_office_longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('check_out_geofence_radius_meters')->nullable();
            $table->string('status', 32);
            $table->timestamps();
            $table->index(['internship_id', 'attendance_date'], 'attendance_records_internship_date_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
