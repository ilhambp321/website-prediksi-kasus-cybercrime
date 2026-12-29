<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dataset_splits', function (Blueprint $table) {
            $table->id();
            $table->string('split_id', 32)->unique(); // SPL-2026-01
            $table->string('versi', 24)->default('v1.0');
            $table->foreignId('dataset_version_id')->nullable()->constrained('dataset_versions')->nullOnDelete();
            $table->string('dataset_clean_version', 64);
            $table->string('aggregate_id', 64);
            $table->string('feature_dataset_id', 64);
            $table->string('target', 64)->default('case_count');
            $table->string('granularitas', 32)->default('Bulanan');
            $table->string('split_ratio', 16)->default('70:30');
            $table->string('metode_split', 80)->default('Kronologis (Time-Series Walk-Forward)');
            $table->unsignedInteger('n_context_lag')->default(12);
            $table->unsignedInteger('n_total')->default(24);
            $table->unsignedInteger('n_train')->default(16);
            $table->unsignedInteger('n_test')->default(8);
            $table->date('train_start');
            $table->date('train_end');
            $table->date('test_start');
            $table->date('test_end');
            $table->date('cut_off_date');
            $table->json('feature_columns');
            $table->json('preprocessing_manifest');
            $table->string('created_by', 64)->default('rina.analis');
            $table->string('status', 32)->default('VALID'); // VALID, PERLU PERHATIAN, TIDAK VALID, SUMBER KEDALUWARSA
            $table->json('validation_result');
            $table->string('source_checksum', 120)->nullable();
            $table->string('reconcile_status', 48)->default('SIAP DIGUNAKAN');
            $table->text('catatan_koreksi')->nullable();
            $table->string('dikoreksi_oleh', 64)->nullable();
            $table->timestamp('waktu_koreksi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dataset_splits');
    }
};
