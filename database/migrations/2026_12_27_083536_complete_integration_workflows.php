<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->foreignId('club_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::table('volunteer_tasks', function (Blueprint $table) {
            $table->string('evidence_path')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_feedback')->nullable();
        });
        Schema::table('service_entries', function (Blueprint $table) {
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
        });
        Schema::table('certificates', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('category')->default('volunteer');
            $table->unique(['event_id', 'user_id', 'category'], 'certificate_event_category_unique');
        });
        Schema::table('budgets', function (Blueprint $table) {
            $table->string('status')->default('draft');
            $table->timestamp('submitted_at')->nullable();
        });
        Schema::create('budget_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision');
            $table->text('feedback')->nullable();
            $table->timestamps();
        });
        Schema::table('expense_claims', function (Blueprint $table) {
            $table->string('receipt_path')->nullable();
        });
        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('club_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('publish_at')->nullable()->index();
            $table->timestamp('published_at')->nullable();
        });
        Schema::table('notifications', function (Blueprint $table) {
            $table->unique(['announcement_id', 'user_id'], 'notification_delivery_unique');
        });
        Schema::table('feedback', function (Blueprint $table) {
            $table->unique(['event_id', 'user_id'], 'feedback_attendee_unique');
        });
    }

    public function down(): void
    {
        Schema::table('feedback', fn (Blueprint $t) => $t->dropUnique('feedback_attendee_unique'));
        Schema::table('notifications', fn (Blueprint $t) => $t->dropUnique('notification_delivery_unique'));
        Schema::table('announcements', function (Blueprint $t) {
            $t->dropConstrainedForeignId('club_id');
            $t->dropConstrainedForeignId('event_id');
            $t->dropColumn(['publish_at', 'published_at']);
        });
        Schema::table('expense_claims', fn (Blueprint $t) => $t->dropColumn('receipt_path'));
        Schema::dropIfExists('budget_reviews');
        Schema::table('budgets', fn (Blueprint $t) => $t->dropColumn(['status', 'submitted_at']));
        Schema::table('certificates', function (Blueprint $t) {
            $t->dropUnique('certificate_event_category_unique');
            $t->dropConstrainedForeignId('event_id');
            $t->dropColumn('category');
        });
        Schema::table('service_entries', fn (Blueprint $t) => $t->dropColumn(['starts_at', 'ends_at']));
        Schema::table('volunteer_tasks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('verified_by');
            $t->dropColumn(['evidence_path', 'submitted_at', 'verified_at', 'verification_feedback']);
        });
        Schema::table('events', fn (Blueprint $t) => $t->dropConstrainedForeignId('club_id'));
    }
};
