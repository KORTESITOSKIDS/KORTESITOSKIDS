<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('role')->default('client');
            $table->string('phone')->nullable()->index();
            $table->string('gender')->nullable();
            $table->string('avatar')->nullable();
            $table->string('google_id')->nullable()->unique();
            $table->boolean('active')->default(true);
            $table->timestamp('terms_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropUnique(['google_id']);
            $table->dropColumn(['role', 'phone', 'gender', 'avatar', 'google_id', 'active', 'terms_accepted_at']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
