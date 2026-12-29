<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->after('name');
            $table->string('peran')->default('Analis')->after('email');
            $table->string('status')->default('Aktif')->after('peran');
            $table->boolean('sesi_aktif')->default(false)->after('status');
            $table->boolean('wajib_ganti_sandi')->default(false)->after('sesi_aktif');
            $table->timestamp('last_login_at')->nullable()->after('wajib_ganti_sandi');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->unsignedInteger('failed_login_attempts')->default(0)->after('last_login_ip');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username', 'peran', 'status', 'sesi_aktif',
                'wajib_ganti_sandi', 'last_login_at', 'last_login_ip',
                'failed_login_attempts', 'locked_until',
            ]);
        });
    }
};
