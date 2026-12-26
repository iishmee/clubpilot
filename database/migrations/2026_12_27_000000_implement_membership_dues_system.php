<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'dues_charges',
            'member_dues',
            'payment_records',
        ] as $tableName) {

            if (DB::table($tableName)->exists()) {
                throw new RuntimeException(
                    'The existing dues tables must be reviewed before this migration.'
                );
            }
        }

        Schema::table('dues_charges', function (Blueprint $table) {

            $table->foreignId('club_id')
                ->constrained('clubs')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title', 150);

            $table->text('description')->nullable();

            $table->string('type', 30)
                ->default('membership');

            $table->decimal('amount', 10, 2);

            $table->date('due_date');

            $table->index(
                ['club_id', 'due_date'],
                'dues_club_due_date_index'
            );
        });

        Schema::table('member_dues', function (Blueprint $table) {

            $table->foreignId('dues_charge_id')
                ->constrained('dues_charges')
                ->restrictOnDelete();

            $table->foreignId('membership_id')
                ->constrained('memberships')
                ->restrictOnDelete();

            $table->decimal('amount', 10, 2);

            $table->string('status', 20)
                ->default('unpaid');

            $table->timestamp('paid_at')->nullable();

            $table->unique(
                ['dues_charge_id', 'membership_id'],
                'member_dues_charge_membership_unique'
            );

            $table->index(
                ['membership_id', 'status'],
                'member_dues_status_index'
            );
        });

        Schema::table('payment_records', function (Blueprint $table) {

            $table->foreignId('member_dues_id')
                ->constrained('member_dues')
                ->restrictOnDelete();

            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->decimal('amount', 10, 2);

            $table->string('method', 30);

            $table->string('transaction_reference', 100)
                ->nullable();

            $table->date('payment_date');

            $table->text('payment_note')->nullable();

            $table->string('status', 20)
                ->default('pending');

            $table->text('review_note')->nullable();

            $table->timestamp('submitted_at')->useCurrent();

            $table->timestamp('reviewed_at')->nullable();

            $table->unique(
                ['method', 'transaction_reference'],
                'payment_method_reference_unique'
            );

            $table->index(
                ['member_dues_id', 'status'],
                'payment_dues_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('payment_records', function (Blueprint $table) {

            $table->dropUnique(
                'payment_method_reference_unique'
            );

            $table->dropIndex(
                'payment_dues_status_index'
            );

            $table->dropConstrainedForeignId('member_dues_id');

            $table->dropConstrainedForeignId('submitted_by');

            $table->dropConstrainedForeignId('reviewed_by');

            $table->dropColumn([
                'amount',
                'method',
                'transaction_reference',
                'payment_date',
                'payment_note',
                'status',
                'review_note',
                'submitted_at',
                'reviewed_at',
            ]);
        });

        Schema::table('member_dues', function (Blueprint $table) {

            $table->dropUnique(
                'member_dues_charge_membership_unique'
            );

            $table->dropIndex(
                'member_dues_status_index'
            );

            $table->dropConstrainedForeignId('dues_charge_id');

            $table->dropConstrainedForeignId('membership_id');

            $table->dropColumn([
                'amount',
                'status',
                'paid_at',
            ]);
        });

        Schema::table('dues_charges', function (Blueprint $table) {

            $table->dropIndex(
                'dues_club_due_date_index'
            );

            $table->dropConstrainedForeignId('club_id');

            $table->dropConstrainedForeignId('created_by');

            $table->dropColumn([
                'title',
                'description',
                'type',
                'amount',
                'due_date',
            ]);
        });
    }
};
