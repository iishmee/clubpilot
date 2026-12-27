<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('student_id', 50)
                ->nullable()
                ->unique();

            $table->string('department', 150)
                ->nullable();

            $table->string('semester', 50)
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['student_id']);

            $table->dropColumn([
                'student_id',
                'department',
                'semester',
            ]);
        });
    }
};
