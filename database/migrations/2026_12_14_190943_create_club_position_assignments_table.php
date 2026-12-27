<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('club_position_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('club_id')
                ->constrained('clubs')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('position', 50);

            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('assigned_at')->useCurrent();

            $table->timestamps();

            $table->unique(
                ['club_id', 'user_id'],
                'club_position_member_unique'
            );

            $table->index(
                ['club_id', 'position'],
                'club_position_capacity_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club_position_assignments');
    }
};
