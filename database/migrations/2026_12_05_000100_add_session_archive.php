<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Archive for sessions: past or cancelled sessions can be moved out of the
 * main list into the Archive page, and brought back. Nothing is deleted.
 * Courses already have status "archived".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_sessions', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('status');
            $table->index('archived_at');
        });

        Schema::table('courses', function (Blueprint $table) {
            // When the course went to the archive (shown on the Archive page).
            $table->timestamp('archived_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('course_sessions', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
