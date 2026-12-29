<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyst_models', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('jenis');
            $table->string('versi');
            $table->string('dataset_sumber');
            $table->string('granularitas')->default('Bulanan');
            $table->string('status')->default('DRAFT'); // AKTIF, DRAFT, DIARSIPKAN
            $table->decimal('smape', 6, 2)->default(0);
            $table->decimal('rmse', 8, 2)->default(0);
            $table->decimal('mae', 8, 2)->default(0);
            $table->decimal('r2', 5, 2)->default(0);
            $table->decimal('bias', 6, 2)->default(0);
            $table->string('pelatih');
            $table->string('tanggal_latih');
            $table->integer('seed')->default(42);
            $table->text('fitur');
            $table->text('params');
            $table->integer('usia_hari')->default(0);
            $table->string('lampu')->default('hijau');
            $table->timestamps();
        });

        Schema::create('analyst_predictions', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('judul');
            $table->string('versi');
            $table->string('status')->default('DRAFT'); // DRAFT, DIPUBLIKASI, DITARIK
            $table->string('sumber_data');
            $table->string('model_lr');
            $table->string('model_rf');
            $table->string('granularitas')->default('Bulanan');
            $table->string('horizon');
            $table->string('pembuat');
            $table->string('waktu');
            $table->text('ringkasan_temuan')->nullable();
            $table->text('keterbatasan')->nullable();
            $table->text('alasan_tarik')->nullable();
            $table->json('rows_json');
            $table->timestamps();
        });

        Schema::create('executive_directives', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('pengirim');
            $table->string('waktu');
            $table->string('objek');
            $table->string('prioritas')->default('Sedang');
            $table->string('status')->default('Baru'); // Baru, Diproses, Selesai
            $table->text('isi');
            $table->text('balasan')->nullable();
            $table->timestamps();
        });

        Schema::create('analyst_edit_locks', function (Blueprint $table) {
            $table->id();
            $table->string('objek')->unique();
            $table->string('pemegang')->default('Tidak Terkunci');
            $table->boolean('terkunci')->default(false);
            $table->string('sejak')->default('-');
            $table->timestamps();
        });

        Schema::create('analyst_work_notes', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('penulis');
            $table->string('waktu');
            $table->string('objek');
            $table->text('pesan');
            $table->timestamps();
        });

        Schema::create('analyst_feature_configs', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('granularitas')->default('Bulanan');
            $table->boolean('tren')->default(true);
            $table->boolean('kalender')->default(true);
            $table->boolean('peristiwa_admin')->default(true);
            $table->boolean('lag')->default(true);
            $table->boolean('rolling')->default(true);
            $table->string('lag_params')->default('1, 2, 3, 6, 12');
            $table->string('rolling_params')->default('3, 6, 12');
            $table->boolean('standard_scaler')->default(true);
            $table->string('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('analyst_technical_reports', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('jenis');
            $table->string('versi_sumber');
            $table->string('format');
            $table->string('pembuat');
            $table->string('waktu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyst_technical_reports');
        Schema::dropIfExists('analyst_feature_configs');
        Schema::dropIfExists('analyst_work_notes');
        Schema::dropIfExists('analyst_edit_locks');
        Schema::dropIfExists('executive_directives');
        Schema::dropIfExists('analyst_predictions');
        Schema::dropIfExists('analyst_models');
    }
};
