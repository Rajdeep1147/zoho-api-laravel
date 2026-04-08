<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('zoho_id')->nullable()->unique()->after('id');
            $table->text('zoho_refresh_token')->nullable()->after('password');
            $table->string('avatar')->nullable()->after('email');
            $table->string('password')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['zoho_id', 'zoho_refresh_token', 'avatar']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
