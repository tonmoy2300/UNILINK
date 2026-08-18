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
            $table->string('username')->unique()->after('name');
            $table->string('phone')->nullable()->after('email');
            $table->text('bio')->nullable()->after('phone');
            $table->string('department')->nullable()->after('bio');
            $table->unsignedSmallInteger('batch_year')->nullable()->after('department');
            $table->string('gender')->nullable()->after('batch_year');
            $table->string('blood_group', 5)->nullable()->after('gender');
            $table->string('profile_photo_path')->nullable()->after('blood_group');
            $table->boolean('is_admin')->default(false)->after('profile_photo_path');
            $table->boolean('is_active')->default(true)->after('is_admin');
            $table->timestamp('last_login')->nullable()->after('is_active');
            $table->string('provider')->nullable()->after('password');
            $table->string('provider_id')->nullable()->after('provider');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'phone',
                'bio',
                'department',
                'batch_year',
                'gender',
                'blood_group',
                'profile_photo_path',
                'is_admin',
                'is_active',
                'last_login',
                'provider',
                'provider_id',
                'deleted_at',
            ]);
        });
    }
};
