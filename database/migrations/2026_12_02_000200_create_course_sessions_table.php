<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One dated run of a course. The public "Upcoming courses" section lists
 * sessions where is_public = true, status = scheduled and starts_on >= today,
 * and only when the parent course is published.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->string('reference', 40)->nullable()->unique(); // e.g. FA-2027-01
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->time('start_time')->nullable();
            // in_person | online | on_site (at the client's premises)
            $table->string('delivery_mode', 20)->default('in_person');
            $table->string('location')->nullable();
            $table->string('city', 80)->nullable();
            $table->decimal('fee_amount', 10, 2)->nullable();
            $table->char('currency', 3)->default('MRU');
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('instructor_name')->nullable();
            // scheduled | completed | cancelled
            $table->string('status', 20)->default('scheduled')->index();
            $table->boolean('is_public')->default(false);
            $table->text('notes')->nullable();                   // internal only
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_public', 'status', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_sessions');
    }
};
