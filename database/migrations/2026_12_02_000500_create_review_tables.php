<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item 2: reviewer scope and review comments.
 * Comments are append-only: an edit inserts a new version and marks the
 * previous one is_current = false, so the history is never lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        // A reviewer sees passed attempts only in the courses or sessions assigned here.
        // Exactly one of course_id / course_session_id is set (enforced in the model).
        Schema::create('reviewer_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('course_session_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'course_id', 'course_session_id']);
        });

        Schema::create('review_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->unsignedSmallInteger('version')->default(1);
            $table->foreignId('supersedes_id')->nullable()->constrained('review_comments')->nullOnDelete();
            $table->boolean('is_current')->default(true);
            $table->timestamp('read_by_admin_at')->nullable();  // drives the admin comments inbox
            $table->timestamps();

            $table->index(['exam_attempt_id', 'is_current']);
            $table->index(['reviewer_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_comments');
        Schema::dropIfExists('reviewer_assignments');
    }
};
