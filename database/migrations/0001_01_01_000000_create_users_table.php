<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Filled at sign-in from SuiteCRM: no password is ever known here.
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('suitecrm_user_id', 36)->unique();
            $table->string('user_name');
            $table->string('name');
            $table->string('email')->nullable();
            // Encrypted with APP_KEY. Null once SuiteCRM no longer accepts them.
            $table->text('suitecrm_access_token')->nullable();
            $table->text('suitecrm_refresh_token')->nullable();
            $table->dateTime('suitecrm_token_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
