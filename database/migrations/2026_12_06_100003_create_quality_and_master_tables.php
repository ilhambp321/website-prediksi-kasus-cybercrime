<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quarantine_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->string('kode', 24)->unique(); // Q-001
            $table->string('id_laporan', 32)->index();
            $table->string('kolom', 64);
            $table->string('jenis_masalah', 120);
            $table->text('alasan');
            $table->string('nilai_saat_ini', 255);
            $table->text('usulan_otomatis');
            $table->string('status', 40)->default('Menunggu Review')->index();
            $table->string('nilai_perbaikan', 255)->nullable();
            $table->text('alasan_keputusan')->nullable();
            $table->string('pemeriksa', 64)->nullable();
            $table->timestamp('waktu_keputusan')->nullable();
            $table->timestamps();
        });

        Schema::create('id_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->string('kode', 24)->unique(); // CNF-01
            $table->string('id_laporan', 32)->index();
            $table->string('tipe', 80)->default('ID Sama Isi Berbeda');
            $table->json('kolom_beda');
            $table->json('baris_a');
            $table->json('baris_b');
            $table->string('status', 40)->default('Belum Diputuskan');
            $table->text('alasan')->nullable();
            $table->string('pemutus', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('master_dictionaries', function (Blueprint $table) {
            $table->id();
            $table->string('entitas', 64)->index();
            $table->string('kode', 24)->unique();
            $table->string('nilai', 150);
            $table->text('definisi')->nullable();
            $table->unsignedInteger('dipakai')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('synonym_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // SYN-01
            $table->string('atribut', 64)->index();
            $table->string('mentah', 150);
            $table->string('baku', 150);
            $table->unsignedInteger('terdampak')->default(0);
            $table->boolean('perlu_konfirmasi')->default(false);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('analyst_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // PRP-01
            $table->string('pengusul', 64);
            $table->timestamp('waktu_usulan')->nullable();
            $table->string('atribut', 64);
            $table->string('nilai_lama', 180);
            $table->string('nilai_usulan', 180);
            $table->text('alasan');
            $table->string('contoh_data', 255)->nullable();
            $table->string('status', 40)->default('Menunggu Keputusan');
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });

        Schema::create('validation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 16)->unique(); // R-01
            $table->string('kolom', 64);
            $table->text('deskripsi');
            $table->string('keparahan', 24)->default('Peringatan');
            $table->boolean('inti')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('cell_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->unsignedInteger('baris_excel')->nullable();
            $table->string('id_laporan', 32)->index();
            $table->string('kolom', 64)->index();
            $table->string('nilai_lama', 255)->nullable();
            $table->string('nilai_baru', 255)->nullable();
            $table->string('aturan', 150);
            $table->string('pelaksana', 64)->default('Sistem (Otomatis)');
            $table->timestamp('waktu_ubah')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cell_change_logs');
        Schema::dropIfExists('validation_rules');
        Schema::dropIfExists('analyst_proposals');
        Schema::dropIfExists('synonym_mappings');
        Schema::dropIfExists('master_dictionaries');
        Schema::dropIfExists('id_conflicts');
        Schema::dropIfExists('quarantine_items');
    }
};
