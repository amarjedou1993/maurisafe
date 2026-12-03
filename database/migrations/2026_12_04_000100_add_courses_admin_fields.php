<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 (courses admin): image size for layout, inbox handling, staff notes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // Pixel size of the uploaded photo, so pages reserve the right space (no stretching, no jump).
            $table->unsignedSmallInteger('image_width')->nullable()->after('image_path');
            $table->unsignedSmallInteger('image_height')->nullable()->after('image_width');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->timestamp('handled_at')->nullable()->after('handled_by');
        });

        // Internal notes staff leave on a registration request or a contact message.
        // Never shown to the public. Append-only from the back office.
        Schema::create('staff_notes', function (Blueprint $table) {
            $table->id();
            $table->morphs('notable');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_notes');

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn('handled_at');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['image_width', 'image_height']);
        });
    }
};
