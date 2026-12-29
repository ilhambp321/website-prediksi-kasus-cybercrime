<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyst_feature_datasets', function (Blueprint $table) {
            $table->id();
            $table->string('feature_id', 32)->unique(); // FTR-BULANAN-V3
            $table->string('nama', 180);
            $table->string('versi', 24)->default('v3.2');
            $table->foreignId('dataset_version_id')->nullable()->constrained('dataset_versions')->nullOnDelete();
            $table->string('dataset_clean_version', 64);
            $table->string('aggregate_id', 64);
            $table->string('target', 80)->default('case_count (Tanggal_Lapor)');
            $table->string('granularitas', 32)->default('Bulanan');
            $table->string('dimensi', 64)->default('Total');
            $table->string('rentang', 80)->default('01 Jan 2023 s.d. 31 Des 2025');
            $table->unsignedInteger('n_raw_periods')->default(36);
            $table->unsignedInteger('n_context_lag')->default(12);
            $table->unsignedInteger('n_supervised')->default(24);
            $table->unsignedInteger('n_features')->default(11);
            $table->json('feature_list_json');
            $table->string('status', 32)->default('READY_TO_SPLIT'); // DRAFT, VALIDATED, READY_TO_SPLIT, USED, SUPERSEDED, INVALID
            $table->string('pembuat', 64)->default('rina.analis');
            $table->string('waktu_buat', 64);
            $table->timestamps();
        });

        Schema::create('analyst_experiments', function (Blueprint $table) {
            $table->id();
            $table->string('experiment_id', 32)->unique(); // EXP-2026-01
            $table->string('split_id', 32)->index();
            $table->foreignId('dataset_split_id')->nullable()->constrained('dataset_splits')->nullOnDelete();
            $table->foreignId('analyst_model_id')->nullable()->constrained('analyst_models')->nullOnDelete();
            $table->string('algoritma', 80); // Linear Regression, Random Forest Regressor
            $table->string('versi', 32)->default('v2.4');
            $table->string('target', 80)->default('case_count (Bulanan)');
            $table->text('fitur_summary');
            $table->text('parameter_summary');
            $table->text('preprocessing_summary');
            $table->integer('seed')->default(42);
            $table->string('library_version', 80)->default('Python 3.11 / scikit-learn 1.5.2');
            $table->string('durasi', 32)->default('7 detik');
            $table->decimal('train_mae', 8, 2)->default(0);
            $table->decimal('train_rmse', 8, 2)->default(0);
            $table->decimal('train_smape', 6, 2)->default(0);
            $table->decimal('train_r2', 5, 2)->default(0);
            $table->decimal('test_mae', 8, 2)->nullable();
            $table->decimal('test_rmse', 8, 2)->nullable();
            $table->decimal('test_smape', 6, 2)->nullable();
            $table->decimal('test_r2', 5, 2)->nullable();
            $table->string('test_bias', 24)->nullable();
            $table->string('gap_smape', 24)->nullable();
            $table->string('overfitting_level', 32)->default('Rendah'); // Rendah, Sedang, Tinggi
            $table->json('test_predictions_json')->nullable();
            $table->string('status', 32)->default('TESTED'); // DRAFT, TRAINED, TESTED, REVIEW_REQUIRED, APPROVED, REJECTED, ACTIVE, RETIRED
            $table->text('alasan_rekomendasi')->nullable();
            $table->text('keterbatasan')->nullable();
            $table->text('catatan_review')->nullable();
            $table->string('pembuat', 64)->default('rina.analis');
            $table->string('waktu_eksperimen', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyst_experiments');
        Schema::dropIfExists('analyst_feature_datasets');
    }
};
