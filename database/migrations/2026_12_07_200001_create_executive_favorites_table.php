<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('executive_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kode', 32)->unique();
            $table->string('nama');
            $table->string('halaman', 64)->default('dashboard');
            $table->string('halaman_label', 120)->default('Dashboard Utama');
            $table->json('filter_json');
            $table->string('dibuat', 48);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('executive_favorites');
    }
};
