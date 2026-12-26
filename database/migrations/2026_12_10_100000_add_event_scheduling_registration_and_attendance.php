<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F08 agenda scheduling, F09 registration with waitlisting and F10 check-in.
     *
     * The base tables are shared scaffolding, so this migration only adds the
     * columns these three features own and leaves every other table alone.
     */
    public function up(): void
    {
        Schema::table('speakers', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('organization')->nullable();
            $table->text('bio')->nullable();
        });

        Schema::table('agenda_sessions', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('speaker_id')->nullable()->constrained('speakers')->nullOnDelete();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('room')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->index(['event_id', 'starts_at', 'ends_at'], 'agenda_sessions_conflict_lookup');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('registration_capacity')->nullable();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('status')->default('confirmed')->index();
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('check_in_code')->nullable()->unique();
            // One live registration row per attendee per event.
            $table->unique(['event_id', 'user_id'], 'registrations_unique_attendee');
            // Waitlist promotion reads the queue in registration order.
            $table->index(['event_id', 'status', 'registered_at'], 'registrations_queue_lookup');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_in_at')->nullable();
            $table->string('method')->default('manual');
            // An attendee can only be verified once per event.
            $table->unique(['event_id', 'user_id'], 'attendances_unique_attendee');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_unique_attendee');
            $table->dropConstrainedForeignId('checked_in_by');
            $table->dropConstrainedForeignId('registration_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('event_id');
            $table->dropColumn(['checked_in_at', 'method']);
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex('registrations_queue_lookup');
            $table->dropUnique('registrations_unique_attendee');
            $table->dropUnique(['check_in_code']);
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('event_id');
            $table->dropColumn(['status', 'registered_at', 'confirmed_at', 'cancelled_at', 'check_in_code']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('registration_capacity');
        });

        Schema::table('agenda_sessions', function (Blueprint $table) {
            $table->dropIndex('agenda_sessions_conflict_lookup');
            $table->dropConstrainedForeignId('speaker_id');
            $table->dropConstrainedForeignId('event_id');
            $table->dropColumn(['title', 'description', 'room', 'starts_at', 'ends_at']);
        });

        Schema::table('speakers', function (Blueprint $table) {
            $table->dropColumn(['name', 'email', 'organization', 'bio']);
        });
    }
};
