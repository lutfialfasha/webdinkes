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
        Schema::table('internships', function (Blueprint $table) {
            $table->foreignId('primary_supervisor_id')
                ->nullable()
                ->after('student_id')
                ->constrained(table: 'users')
                ->restrictOnDelete();
            $table->string('unit_name')->nullable()->after('end_date');
            $table->string('field_supervisor_name')->nullable()->after('unit_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('internships', function (Blueprint $table) {
            $table->dropForeign(['primary_supervisor_id']);
            $table->dropColumn([
                'primary_supervisor_id',
                'unit_name',
                'field_supervisor_name',
            ]);
        });
    }
};
