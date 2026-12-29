<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dataset_versions', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique(); // DS-V3
            $table->string('versi')->unique(); // v3.2-2025Q4
            $table->string('nama_berkas');
            $table->string('pengunggah');
            $table->timestamp('waktu_unggah')->nullable();
            $table->unsignedInteger('baris_raw')->default(0);
            $table->unsignedInteger('baris_clean')->default(0);
            $table->unsignedInteger('baris_karantina')->default(0);
            $table->unsignedInteger('baris_dibuang')->default(0);
            $table->string('status')->default('RAW'); // RAW, Draft, Disetujui, Arsip
            $table->boolean('aktif')->default(false);
            $table->string('checksum')->nullable();
            $table->decimal('skor_kualitas', 5, 2)->default(0);
            $table->json('agregat_terkait')->nullable();
            $table->json('model_terkait')->nullable();
            $table->string('penyetuju')->nullable();
            $table->timestamp('waktu_setuju')->nullable();
            $table->text('catatan_sumber')->nullable();
            $table->timestamps();
        });

        Schema::create('raw_cybercrime_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('id_laporan', 32)->index();
            $table->string('tanggal_lapor_raw', 64)->nullable();
            $table->string('tanggal_kejadian_raw', 64)->nullable();
            $table->string('jenis_kejahatan_raw', 128)->nullable();
            $table->string('modus_raw', 255)->nullable();
            $table->string('platform_raw', 128)->nullable();
            $table->string('wilayah_raw', 128)->nullable();
            $table->string('jenis_korban_raw', 64)->nullable();
            $table->string('usia_korban_raw', 64)->nullable();
            $table->string('jenis_kelamin_raw', 64)->nullable();
            $table->string('kerugian_rp_raw', 64)->nullable();
            $table->string('status_kasus_raw', 64)->nullable();
            $table->string('sumber_laporan_raw', 64)->nullable();
            $table->date('tanggal_lapor_parsed')->nullable()->index();
            $table->date('tanggal_kejadian_parsed')->nullable();
            $table->bigInteger('kerugian_rp_parsed')->nullable();
            $table->integer('usia_korban_parsed')->nullable();
            $table->boolean('is_full_duplicate')->default(false)->index();
            $table->boolean('has_conflict')->default(false)->index();
            $table->boolean('is_quarantined')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('clean_cybercrime_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->string('id_laporan', 32)->index();
            $table->date('tanggal_lapor')->index();
            $table->date('tanggal_kejadian')->nullable();
            $table->string('jenis_kejahatan', 64)->index();
            $table->string('modus', 150)->nullable();
            $table->string('platform', 64)->index();
            $table->string('wilayah', 64)->index();
            $table->string('jenis_korban', 32)->index();
            $table->unsignedSmallInteger('usia_korban')->nullable();
            $table->string('jenis_kelamin', 16)->nullable();
            $table->bigInteger('kerugian_rp')->default(0);
            $table->bigInteger('kerugian_rp_winsorized')->default(0);
            $table->string('status_kasus', 32)->index();
            $table->string('sumber_laporan', 32)->index();
            $table->boolean('is_imputed_tgl_lapor')->default(false);
            $table->boolean('is_imputed_jenis_kejahatan')->default(false);
            $table->boolean('is_imputed_kerugian')->default(false);
            $table->boolean('is_imputed_dimensi')->default(false);
            $table->boolean('is_outlier_extreme')->default(false);
            $table->string('outlier_action', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('daily_aggregates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->string('dimensi', 32)->default('Total')->index(); // Total, Jenis_Kejahatan, Wilayah, etc.
            $table->string('nilai_dimensi', 100)->default('Nasional')->index();
            $table->unsignedInteger('jumlah_kasus')->default(0);
            $table->bigInteger('total_kerugian')->default(0);
            $table->bigInteger('rata_rata_kerugian')->default(0);
            $table->bigInteger('median_kerugian')->default(0);
            $table->unsignedInteger('korban_individu')->default(0);
            $table->unsignedInteger('korban_perusahaan')->default(0);
            $table->unsignedInteger('korban_instansi')->default(0);
            $table->json('jumlah_per_status_kasus')->nullable();
            $table->boolean('hari_tanpa_data')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_aggregates');
        Schema::dropIfExists('clean_cybercrime_reports');
        Schema::dropIfExists('raw_cybercrime_reports');
        Schema::dropIfExists('dataset_versions');
    }
};
