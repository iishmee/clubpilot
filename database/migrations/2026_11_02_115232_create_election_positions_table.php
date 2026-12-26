<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('election_positions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('election_id')
                ->constrained('elections')
                ->cascadeOnDelete();

            $table->enum('name', [
                'President',
                'Director',
                'Vice President',
                'Assistant Director'
            ]);

            $table->text('description')->nullable();

            $table->unsignedInteger('display_order')->default(1);

            $table->timestamps();

            $table->unique(['election_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_positions');
    }
};
