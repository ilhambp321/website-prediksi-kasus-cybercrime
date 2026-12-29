<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cybercrime_grouped_records')) {
            Schema::create('cybercrime_grouped_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dataset_version_id')->nullable()->constrained('dataset_versions')->cascadeOnDelete();
                $table->string('dataset_code', 8)->index(); // V1, V2, V3
                $table->string('split_type', 8)->index();   // train, test
                $table->unsignedSmallInteger('tahun')->index();
                $table->unsignedTinyInteger('bulan')->index();
                $table->unsignedTinyInteger('minggu_ke')->index(); // 1..4
                $table->string('wilayah', 100)->nullable()->index();
                $table->string('platform', 100)->nullable()->index();
                $table->string('jenis_kejahatan', 100)->nullable()->index();
                $table->string('jenis_kelamin_korban', 32)->nullable()->index();
                $table->unsignedInteger('total_kasus')->default(0);
                $table->unsignedBigInteger('jumlah_kerugian_rp')->default(0);
                $table->timestamps();

                $table->index(['dataset_code', 'split_type', 'tahun', 'bulan', 'minggu_ke'], 'idx_grouped_ds_split_ymw');
                $table->index(['dataset_version_id', 'split_type'], 'idx_grouped_dsv_split');
            });
        }

        if (!Schema::hasTable('grouped_forecasts')) {
            Schema::create('grouped_forecasts', function (Blueprint $table) {
                $table->id();
                $table->string('batch_id', 60)->index();
                $table->string('dataset_code', 8)->index(); // V1, V2, V3
                $table->string('algorithm', 16)->index();    // LR, RF
                $table->string('dimension_type', 40)->default('ALL');
                $table->string('dimension_value', 100)->default('ALL');
                $table->unsignedSmallInteger('tahun')->index();
                $table->unsignedTinyInteger('bulan')->index();     // 1..12
                $table->unsignedTinyInteger('minggu_ke')->index(); // 1..4
                $table->unsignedTinyInteger('jumlah_hari')->default(7); // 7..10
                $table->decimal('pred_kasus', 14, 4)->default(0);
                $table->decimal('pred_kerugian_rp', 20, 2)->default(0);
                $table->string('tingkat_keandalan', 48)->default('Proyeksi / Skenario');
                $table->boolean('boleh_publikasi')->default(true)->index();
                $table->timestamps();

                $table->unique(
                    ['batch_id', 'dataset_code', 'algorithm', 'dimension_type', 'dimension_value', 'tahun', 'bulan', 'minggu_ke'],
                    'uniq_grouped_forecast_slot'
                );
            });
        }

        Schema::table('dataset_versions', function (Blueprint $table) {
            if (!Schema::hasColumn('dataset_versions', 'dataset_code')) {
                $table->string('dataset_code', 8)->nullable()->after('kode')->index();
            }
            if (!Schema::hasColumn('dataset_versions', 'train_filename')) {
                $table->string('train_filename')->nullable()->after('nama_berkas');
            }
            if (!Schema::hasColumn('dataset_versions', 'test_filename')) {
                $table->string('test_filename')->nullable()->after('train_filename');
            }
            if (!Schema::hasColumn('dataset_versions', 'train_rows')) {
                $table->unsignedInteger('train_rows')->default(0)->after('baris_clean');
            }
            if (!Schema::hasColumn('dataset_versions', 'test_rows')) {
                $table->unsignedInteger('test_rows')->default(0)->after('train_rows');
            }
            if (!Schema::hasColumn('dataset_versions', 'dimensi_kolom')) {
                $table->json('dimensi_kolom')->nullable()->after('jumlah_kolom');
            }
            if (!Schema::hasColumn('dataset_versions', 'overlap_count')) {
                $table->unsignedInteger('overlap_count')->default(0)->after('test_rows');
            }
        });

        Schema::table('analyst_models', function (Blueprint $table) {
            $table->decimal('mae', 20, 2)->default(0)->change();
            $table->decimal('rmse', 20, 2)->default(0)->change();
            if (!Schema::hasColumn('analyst_models', 'dataset_code')) {
                $table->string('dataset_code', 8)->nullable()->after('dataset_sumber')->index();
            }
            if (!Schema::hasColumn('analyst_models', 'target_metric')) {
                $table->string('target_metric', 32)->default('Total_Kasus')->after('granularitas')->index();
            }
            if (!Schema::hasColumn('analyst_models', 'use_log1p')) {
                $table->boolean('use_log1p')->default(false)->after('target_metric');
            }
            if (!Schema::hasColumn('analyst_models', 'model_artifact_path')) {
                $table->string('model_artifact_path')->nullable()->after('params');
            }
            if (!Schema::hasColumn('analyst_models', 'naive_smape')) {
                $table->decimal('naive_smape', 8, 2)->nullable()->after('smape');
            }
            if (!Schema::hasColumn('analyst_models', 'overlap_checked')) {
                $table->boolean('overlap_checked')->default(true)->after('bias');
            }
            if (!Schema::hasColumn('analyst_models', 'overlap_count')) {
                $table->unsignedInteger('overlap_count')->default(0)->after('overlap_checked');
            }
            if (!Schema::hasColumn('analyst_models', 'split_note')) {
                $table->text('split_note')->nullable()->after('overlap_count');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grouped_forecasts');
        Schema::dropIfExists('cybercrime_grouped_records');

        Schema::table('dataset_versions', function (Blueprint $table) {
            foreach (['dataset_code', 'train_filename', 'test_filename', 'train_rows', 'test_rows', 'dimensi_kolom', 'overlap_count'] as $col) {
                if (Schema::hasColumn('dataset_versions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('analyst_models', function (Blueprint $table) {
            foreach (['dataset_code', 'target_metric', 'use_log1p', 'model_artifact_path', 'naive_smape', 'overlap_checked', 'overlap_count', 'split_note'] as $col) {
                if (Schema::hasColumn('analyst_models', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
