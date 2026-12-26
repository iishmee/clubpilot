<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('election_runoffs', function (Blueprint $table) {

            $table->id();

            $table->foreignId('election_position_id')
                ->constrained('election_positions')
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('round')->default(1);

            $table->unsignedInteger('seats')->default(1);

            $table->dateTime('starts_at');

            $table->dateTime('ends_at');

            $table->timestamps();

            $table->unique(
                ['election_position_id', 'round'],
                'election_runoff_round_unique'
            );
        });

        Schema::create('election_runoff_candidates', function (Blueprint $table) {

            $table->id();

            $table->foreignId('runoff_id')
                ->constrained('election_runoffs')
                ->cascadeOnDelete();

            $table->foreignId('candidate_id')
                ->constrained('candidates')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['runoff_id', 'candidate_id'],
                'runoff_candidate_unique'
            );
        });

        Schema::create('election_runoff_ballots', function (Blueprint $table) {

            $table->id();

            $table->foreignId('runoff_id');

            $table->foreignId('candidate_id');

            $table->foreignId('voter_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('voted_at')->useCurrent();

            $table->timestamps();

            $table->foreign(
                ['runoff_id', 'candidate_id'],
                'runoff_ballot_candidate_fk'
            )
                ->references(['runoff_id', 'candidate_id'])
                ->on('election_runoff_candidates')
                ->cascadeOnDelete();

            $table->unique(
                ['runoff_id', 'voter_id'],
                'runoff_voter_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('election_runoff_ballots');

        Schema::dropIfExists('election_runoff_candidates');

        Schema::dropIfExists('election_runoffs');
    }
};
