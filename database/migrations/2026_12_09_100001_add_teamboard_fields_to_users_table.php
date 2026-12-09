<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->unique()->after('name');
            $table->string('job_title', 120)->nullable()->after('email');
            $table->string('phone', 40)->nullable()->after('job_title');
            $table->string('office_location', 120)->nullable()->after('phone');
            $table->text('bio')->nullable()->after('office_location');
            $table->json('roles')->nullable()->after('bio');
            $table->string('invite_code_hash')->nullable()->after('password');
            $table->timestamp('invite_code_expires_at')->nullable()->after('invite_code_hash');
            $table->boolean('must_set_password')->default(false)->after('invite_code_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'job_title',
                'phone',
                'office_location',
                'bio',
                'roles',
                'invite_code_hash',
                'invite_code_expires_at',
                'must_set_password',
            ]);
        });
    }
};

