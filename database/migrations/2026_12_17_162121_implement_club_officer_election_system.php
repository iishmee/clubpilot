<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('elections', function (Blueprint $table) {
            $table->dateTime('nomination_start_date')->nullable();
            $table->dateTime('nomination_end_date')->nullable();

            $table->timestamp('published_at')->nullable();

            $table->foreignId('published_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('election_positions', function (Blueprint $table) {
            $table->unsignedInteger('seats')->default(1);
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->foreignId('election_id')
                ->constrained('elections')
                ->cascadeOnDelete();

            $table->foreignId('election_position_id')
                ->constrained('election_positions')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('current_position', 50);

            $table->text('manifesto')->nullable();

            $table->string('status', 20)->default('approved');

            $table->unsignedInteger('total_votes')->default(0);

            $table->boolean('is_winner')->default(false);

            $table->timestamp('registered_at')->useCurrent();

            $table->unique(
                ['election_id', 'user_id'],
                'candidate_one_position_unique'
            );

            $table->index(
                ['election_position_id', 'status'],
                'candidate_position_status_index'
            );
        });

        Schema::table('ballots', function (Blueprint $table) {
            $table->foreignId('election_id')
                ->constrained('elections')
                ->cascadeOnDelete();

            $table->foreignId('election_position_id')
                ->constrained('election_positions')
                ->cascadeOnDelete();

            $table->foreignId('candidate_id')
                ->constrained('candidates')
                ->restrictOnDelete();

            $table->foreignId('voter_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('voted_at')->useCurrent();

            $table->unique(
                ['election_position_id', 'voter_id'],
                'ballot_one_vote_per_position_unique'
            );

            $table->index(
                ['election_id', 'candidate_id'],
                'ballot_candidate_count_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('ballots', function (Blueprint $table) {
            $table->dropUnique(
                'ballot_one_vote_per_position_unique'
            );

            $table->dropIndex(
                'ballot_candidate_count_index'
            );

            $table->dropConstrainedForeignId('election_id');
            $table->dropConstrainedForeignId('election_position_id');
            $table->dropConstrainedForeignId('candidate_id');
            $table->dropConstrainedForeignId('voter_id');

            $table->dropColumn('voted_at');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropUnique(
                'candidate_one_position_unique'
            );

            $table->dropIndex(
                'candidate_position_status_index'
            );

            $table->dropConstrainedForeignId('election_id');
            $table->dropConstrainedForeignId('election_position_id');
            $table->dropConstrainedForeignId('user_id');

            $table->dropColumn([
                'current_position',
                'manifesto',
                'status',
                'total_votes',
                'is_winner',
                'registered_at',
            ]);
        });

        Schema::table('election_positions', function (Blueprint $table) {
            $table->dropColumn('seats');
        });

        Schema::table('elections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('published_by');

            $table->dropColumn([
                'nomination_start_date',
                'nomination_end_date',
                'published_at',
            ]);
        });
    }
};
