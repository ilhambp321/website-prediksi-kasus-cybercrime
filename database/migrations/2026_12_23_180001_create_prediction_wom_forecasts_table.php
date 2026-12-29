<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('prediction_wom_forecasts')) {
            Schema::create('prediction_wom_forecasts', function (Blueprint $table) {
                $table->id();
                $table->string('batch_id', 60)->index();
                $table->string('config_code', 40)->index(); // LR_WOM, RF_WOM, SCENARIO
                $table->string('skenario', 40)->default('NONE'); // NONE, Tren Berlanjut, Melambat, Stagnan
                $table->unsignedSmallInteger('tahun')->index();
                $table->unsignedTinyInteger('bulan')->index(); // 1..12
                $table->unsignedTinyInteger('minggu_ke'); // 1..4 (M1..M4)
                $table->unsignedTinyInteger('jumlah_hari'); // 7..10
                $table->decimal('laju_harian', 10, 4)->nullable();
                $table->unsignedInteger('kasus');
                $table->unsignedInteger('batas_bawah')->nullable();
                $table->unsignedInteger('batas_atas')->nullable();
                $table->string('tingkat_keandalan', 40)->index(); // Prediksi Teruji, Proyeksi Indikatif, Simulasi Skenario
                $table->boolean('boleh_publikasi')->default(false)->index();
                $table->timestamps();

                $table->unique(
                    ['batch_id', 'config_code', 'skenario', 'tahun', 'bulan', 'minggu_ke'],
                    'uniq_wom_forecast_key'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prediction_wom_forecasts');
    }
};
