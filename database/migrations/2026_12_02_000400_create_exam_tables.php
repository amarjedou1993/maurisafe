<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Item 1: exam sessions, attempts (the hub record) and scanned papers.
 * Papers are stored on the private disk (storage/app/private), never public.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_session_id')->constrained()->restrictOnDelete();
            $table->date('exam_date');
            $table->string('title')->nullable();                 // e.g. "Final written test"
            $table->string('examiner_name')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['course_session_id', 'exam_date']);
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('trainee_id')->constrained()->restrictOnDelete();
            $table->foreignId('exam_session_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('attempt_number')->default(1);
            // pending | pass | fail | absent  (App\Enums\ExamResult)
            $table->string('result', 20)->default('pending')->index();
            $table->decimal('score', 6, 2)->nullable();
            $table->decimal('max_score', 6, 2)->nullable();
            $table->foreignId('result_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('result_recorded_at')->nullable();
            $table->string('certificate_number', 60)->nullable()->unique();
            $table->text('notes')->nullable();                   // admin only
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['trainee_id', 'exam_session_id', 'attempt_number']);
            $table->index(['exam_session_id', 'result']);
        });

        Schema::create('exam_papers', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('exam_attempt_id')->constrained()->restrictOnDelete();
            $table->string('disk', 20)->default('local');
            $table->string('path')->unique();                    // random name, no personal data
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->char('sha256', 64)->index();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            // Soft replace: the old file is kept; the current paper has replaced_at = null.
            $table->timestamp('replaced_at')->nullable();
            $table->foreignId('replaced_by_id')->nullable()->constrained('exam_papers')->nullOnDelete();
            $table->timestamps();

            $table->index(['exam_attempt_id', 'replaced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_papers');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('exam_sessions');
    }
};
