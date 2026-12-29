<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('date_gaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->string('kode', 24)->unique(); // GAP-01
            $table->date('tanggal_awal');
            $table->date('tanggal_akhir');
            $table->unsignedInteger('panjang_hari');
            $table->string('kategori', 64);
            $table->string('keputusan', 120)->default('Belum Diputuskan');
            $table->string('status', 40)->default('Menunggu Keputusan');
            $table->timestamps();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // EVT-01
            $table->string('nama', 180);
            $table->string('jenis', 64);
            $table->date('tanggal_awal');
            $table->date('tanggal_akhir');
            $table->timestamps();
        });

        Schema::create('system_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // JOB-904
            $table->string('jenis', 180);
            $table->string('target', 64);
            $table->string('status', 32)->default('Antre'); // Selesai, Gagal, Berjalan, Antre
            $table->timestamp('waktu_mulai')->nullable();
            $table->string('durasi', 48)->default('-');
            $table->text('detail_error')->nullable();
            $table->timestamps();
        });

        Schema::create('scheduled_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // SCH-01
            $table->string('nama', 180);
            $table->string('jenis', 64);
            $table->string('jadwal', 100);
            $table->string('status', 32)->default('Aktif'); // Aktif, Dijeda, Dibatalkan
            $table->string('terakhir', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('backup_records', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->unique(); // BKP-20261205
            $table->timestamp('waktu_backup')->nullable();
            $table->string('label_waktu', 64)->nullable();
            $table->string('ukuran', 32)->default('1,42 GB');
            $table->string('status', 32)->default('Berhasil');
            $table->text('cakupan');
            $table->timestamps();
        });

        Schema::create('restore_records', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // RST-01
            $table->string('backup_kode', 32);
            $table->timestamp('waktu_restore')->nullable();
            $table->text('catatan');
            $table->timestamps();
        });

        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // EXP-01
            $table->string('siapa', 64);
            $table->string('apa', 255);
            $table->string('format', 16)->default('XLSX');
            $table->timestamp('kapan')->nullable();
            $table->timestamps();
        });

        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // NTF-01
            $table->string('jenis', 48);
            $table->string('judul', 180);
            $table->text('isi');
            $table->timestamp('waktu')->nullable();
            $table->boolean('dibaca')->default(false);
            $table->string('target_menu', 64)->default('dashboard');
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique(); // AUD-1045
            $table->string('pengguna', 64)->index();
            $table->string('peran', 32);
            $table->string('aksi', 180)->index();
            $table->string('objek', 255);
            $table->timestamp('waktu')->nullable();
            $table->string('ip', 45)->default('127.0.0.1');
            $table->text('sebelum')->nullable();
            $table->text('sesudah')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('system_notifications');
        Schema::dropIfExists('report_exports');
        Schema::dropIfExists('restore_records');
        Schema::dropIfExists('backup_records');
        Schema::dropIfExists('scheduled_tasks');
        Schema::dropIfExists('system_jobs');
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('date_gaps');
    }
};
