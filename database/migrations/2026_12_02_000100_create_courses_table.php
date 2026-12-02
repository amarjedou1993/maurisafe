<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Course profiles (item 3). Language-neutral fields live here;
 * all visible text lives in course_translations, one row per locale.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();                  // e.g. basic-first-aid (keeps old URLs)
            // draft | published | archived  (App\Enums\CourseStatus)
            $table->string('status', 20)->default('draft')->index();
            $table->string('category', 60)->nullable();         // e.g. first-aid, fire, height-work
            $table->decimal('duration_days', 4, 1)->nullable();
            $table->unsignedSmallInteger('duration_hours')->nullable();
            $table->string('image_path')->nullable();           // public disk, course images are public
            $table->string('registration_url')->nullable();     // external link; empty = built-in form
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_featured', 'sort_order']);
        });

        Schema::create('course_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);                        // en | ar | fr (open question)
            $table->string('title');
            $table->string('summary', 500)->nullable();         // card text on listings
            $table->text('overview')->nullable();
            $table->text('target_audience')->nullable();
            $table->string('duration_text')->nullable();        // e.g. "1 day (6 hours)"
            $table->string('certification')->nullable();
            $table->json('objectives')->nullable();             // ["Identify fire hazards", ...]
            $table->json('modules')->nullable();                // [{"title": "...", "description": "..."}]
            $table->json('practical_skills')->nullable();       // ["CPR", "AED use", ...]
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_translations');
        Schema::dropIfExists('courses');
    }
};
