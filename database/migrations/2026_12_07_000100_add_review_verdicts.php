<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5: a review is a verdict (approved, or a query for the Maurisafe team)
 * plus an optional comment. Edits still insert a new version, so the verdict
 * history is kept with the text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('review_comments', function (Blueprint $table) {
            $table->string('verdict', 20)->default('approved')->after('reviewer_id');
            $table->text('body')->nullable()->change();
            $table->index(['reviewer_id', 'is_current', 'verdict']);
        });
    }

    public function down(): void
    {
        Schema::table('review_comments', function (Blueprint $table) {
            $table->dropIndex(['reviewer_id', 'is_current', 'verdict']);
            $table->dropColumn('verdict');
        });
    }
};
