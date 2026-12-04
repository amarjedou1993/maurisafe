<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The client found authenticator apps too hard for staff and reviewers
 * (decided 2026-12-04). The second sign-in step is now a 6-digit code sent
 * by email, and a browser can be remembered for 30 days so the code is only
 * asked for on new devices. Existing accounts need no setup.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The current emailed code: a keyed hash only, never the code itself.
            $table->string('login_code_hash', 64)->nullable()->after('is_active');
            $table->timestamp('login_code_expires_at')->nullable()->after('login_code_hash');
            $table->timestamp('login_code_sent_at')->nullable()->after('login_code_expires_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']);
        });

        // Browsers where someone ticked "Remember this device for 30 days".
        Schema::create('trusted_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // SHA-256 of the random token kept in the browser's cookie.
            $table->string('token_hash', 64)->unique();
            $table->string('label', 100);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trusted_devices');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['login_code_hash', 'login_code_expires_at', 'login_code_sent_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });
    }
};
