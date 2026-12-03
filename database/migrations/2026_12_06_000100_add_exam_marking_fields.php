<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: how an exam is marked, and the distinction grade.
 *
 * Highfield papers are marked out of a number of questions (for example 15
 * multiple-choice questions) with a pass mark (60%) and, for some
 * qualifications, a distinction mark (80%). The pass mark and distinction mark
 * are kept on each exam, so changing them later never rewrites old results.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_score')->default(15)->after('title');
            $table->unsignedTinyInteger('pass_percent')->default(60)->after('max_score');
            // null: this qualification has no distinction grade.
            $table->unsignedTinyInteger('distinction_percent')->nullable()->default(80)->after('pass_percent');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            // A pass at or above the exam's distinction mark. result stays "pass".
            $table->boolean('with_distinction')->default(false)->after('max_score');
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn('with_distinction');
        });

        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropColumn(['max_score', 'pass_percent', 'distinction_percent']);
        });
    }
};
