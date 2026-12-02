<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Course at a glance" fields from the client's official course sheets:
 * awarding body, assessment, delivery options, and the course's own call to action.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_translations', function (Blueprint $table) {
            $table->string('awarding_body')->nullable()->after('certification');   // "Highfield Qualifications (UK)"
            $table->string('assessment')->nullable()->after('awarding_body');      // "30-minute multiple-choice exam ..."
            $table->string('delivery_options')->nullable()->after('assessment');   // "Nouakchott training center or on-site ..."
            $table->string('cta_label', 80)->nullable()->after('delivery_options'); // "Request Group Booking / Course Dates"
        });
    }

    public function down(): void
    {
        Schema::table('course_translations', function (Blueprint $table) {
            $table->dropColumn(['awarding_body', 'assessment', 'delivery_options', 'cta_label']);
        });
    }
};
