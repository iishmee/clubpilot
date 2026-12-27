<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            $table->foreignId('club_id')
                ->constrained('clubs')
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title');

            $table->text('description')->nullable();

            $table->dateTime('start_date');

            $table->dateTime('end_date');

            $table->string('status', 30)
                ->default('draft');

            $table->boolean('results_published')
                ->default(false);

            $table->index(['club_id', 'status']);
        });

        Schema::table('election_positions', function (Blueprint $table) {
            $table->foreignId('election_id')
                ->constrained('elections')
                ->cascadeOnDelete();

            $table->string('name', 100);

            $table->text('description')->nullable();

            $table->unsignedInteger('display_order')
                ->default(0);

            $table->unique(['election_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('election_positions', function (Blueprint $table) {
            $table->dropUnique(['election_id', 'name']);

            $table->dropConstrainedForeignId('election_id');

            $table->dropColumn([
                'name',
                'description',
                'display_order'
            ]);
        });

        Schema::table('elections', function (Blueprint $table) {
            $table->dropIndex(['club_id', 'status']);

            $table->dropConstrainedForeignId('club_id');

            $table->dropConstrainedForeignId('created_by');

            $table->dropColumn([
                'title',
                'description',
                'start_date',
                'end_date',
                'status',
                'results_published'
            ]);
        });
    }
};
