<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 (public site): the fields the public pages and forms need
 * that the first schema did not have.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // highfield | maurisafe  (App\Enums\Accreditation); shown as a badge
            $table->string('accreditation', 20)->nullable()->after('category');
        });

        Schema::table('course_sessions', function (Blueprint $table) {
            // Language the session is taught in: fr | en | ar. Not the website language.
            $table->string('language', 5)->default('fr')->after('delivery_mode');
        });

        Schema::table('registrations', function (Blueprint $table) {
            // public_seat | private_session  (App\Enums\RequestType)
            $table->string('request_type', 20)->default('public_seat')->after('course_session_id')->index();
            $table->string('preferred_dates')->nullable()->after('participants');
            $table->string('training_language', 5)->nullable()->after('preferred_dates');
            // our_centre | client_site
            $table->string('location_preference', 20)->nullable()->after('training_language');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex(['request_type']);
            $table->dropColumn(['request_type', 'preferred_dates', 'training_language', 'location_preference']);
        });

        Schema::table('course_sessions', function (Blueprint $table) {
            $table->dropColumn('language');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('accreditation');
        });
    }
};
