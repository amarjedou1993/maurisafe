<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trainees (personal data, never public). The ulid is used in every URL
 * so record numbers cannot be guessed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainees', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('full_name');
            // national_id | passport | other
            $table->string('id_type', 20)->nullable();
            $table->string('id_number', 60)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality', 60)->nullable();
            $table->string('company')->nullable();
            $table->string('job_title')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['id_type', 'id_number']);
            $table->index('full_name');
            $table->index('company');
        });

        // Which trainees sit in which course session.
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('trainee_id')->constrained()->restrictOnDelete();
            // enrolled | attended | no_show | cancelled
            $table->string('status', 20)->default('enrolled');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['course_session_id', 'trainee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('trainees');
    }
};
