<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('description')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->date('expense_date')->nullable();
            $table->string('receipt_reference')->nullable();
            $table->string('status')->default('pending')->index();
            $table->text('review_comment')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::table('reimbursements', function (Blueprint $table) {
            $table->foreignId('expense_claim_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('method')->nullable();
            $table->string('reference')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reimbursements', function (Blueprint $table) {
            $table->dropForeign(['expense_claim_id']);
            $table->dropForeign(['paid_by']);
            $table->dropUnique(['expense_claim_id']);
            $table->dropColumn(['expense_claim_id', 'amount', 'method', 'reference', 'paid_by', 'paid_at']);
        });

        Schema::table('expense_claims', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
            $table->dropForeign(['user_id']);
            $table->dropForeign(['reviewed_by']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'event_id', 'user_id', 'description', 'amount', 'expense_date',
                'receipt_reference', 'status', 'review_comment', 'reviewed_by', 'reviewed_at',
            ]);
        });
    }
};