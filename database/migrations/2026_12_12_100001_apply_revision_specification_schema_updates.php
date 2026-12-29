<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scheduled_tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('scheduled_tasks', 'cron')) {
                $table->string('cron', 100)->nullable()->after('jadwal');
            }
            if (!Schema::hasColumn('scheduled_tasks', 'eksekusi_berikutnya')) {
                $table->string('eksekusi_berikutnya', 120)->nullable()->after('terakhir');
            }
            if (!Schema::hasColumn('scheduled_tasks', 'pemilik')) {
                $table->string('pemilik', 64)->default('Admin Sistem')->after('jenis');
            }
            if (!Schema::hasColumn('scheduled_tasks', 'progres')) {
                $table->unsignedTinyInteger('progres')->default(100)->after('status');
            }
            if (!Schema::hasColumn('scheduled_tasks', 'log_ringkas')) {
                $table->text('log_ringkas')->nullable()->after('eksekusi_berikutnya');
            }
        });

        // Sinkronkan data lama jadwal -> cron & terakhir -> eksekusi_berikutnya agar konsisten
        if (Schema::hasTable('scheduled_tasks')) {
            DB::table('scheduled_tasks')->whereNull('cron')->update([
                'cron' => DB::raw('jadwal'),
                'eksekusi_berikutnya' => DB::raw('COALESCE(terakhir, "-")'),
            ]);
        }

        Schema::table('system_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('system_notifications', 'target_role')) {
                $table->string('target_role', 32)->default('Semua')->index()->after('jenis');
            }
            if (!Schema::hasColumn('system_notifications', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index()->after('target_role');
            }
        });

        Schema::table('system_jobs', function (Blueprint $table) {
            if (!Schema::hasColumn('system_jobs', 'pemilik')) {
                $table->string('pemilik', 64)->default('Sistem')->after('target');
            }
            if (!Schema::hasColumn('system_jobs', 'progres')) {
                $table->unsignedTinyInteger('progres')->default(100)->after('status');
            }
        });

        Schema::table('analyst_edit_locks', function (Blueprint $table) {
            if (!Schema::hasColumn('analyst_edit_locks', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('pemegang');
            }
            if (!Schema::hasColumn('analyst_edit_locks', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('sejak');
            }
        });

        Schema::table('analyst_models', function (Blueprint $table) {
            if (!Schema::hasColumn('analyst_models', 'split_id')) {
                $table->string('split_id', 32)->nullable()->after('granularitas');
            }
            if (!Schema::hasColumn('analyst_models', 'artifact_path')) {
                $table->string('artifact_path', 255)->nullable()->after('params');
            }
            if (!Schema::hasColumn('analyst_models', 'feature_columns_json')) {
                $table->json('feature_columns_json')->nullable()->after('fitur');
            }
            if (!Schema::hasColumn('analyst_models', 'training_metrics_json')) {
                $table->json('training_metrics_json')->nullable()->after('artifact_path');
            }
        });

        Schema::table('analyst_experiments', function (Blueprint $table) {
            if (!Schema::hasColumn('analyst_experiments', 'artifact_path')) {
                $table->string('artifact_path', 255)->nullable()->after('parameter_summary');
            }
            if (!Schema::hasColumn('analyst_experiments', 'test_mape')) {
                $table->decimal('test_mape', 8, 2)->nullable()->after('test_smape');
            }
            if (!Schema::hasColumn('analyst_experiments', 'mape_note')) {
                $table->string('mape_note', 180)->nullable()->after('test_mape');
            }
            if (!Schema::hasColumn('analyst_experiments', 'evaluation_mode')) {
                $table->string('evaluation_mode', 32)->nullable()->after('overfitting_level');
            }
            if (!Schema::hasColumn('analyst_experiments', 'is_simulation')) {
                $table->boolean('is_simulation')->default(false)->after('status');
            }
            if (!Schema::hasColumn('analyst_experiments', 'lr_diagnostics_json')) {
                $table->json('lr_diagnostics_json')->nullable()->after('test_predictions_json');
            }
            if (!Schema::hasColumn('analyst_experiments', 'feature_importances_json')) {
                $table->json('feature_importances_json')->nullable()->after('lr_diagnostics_json');
            }
        });

        Schema::table('analyst_predictions', function (Blueprint $table) {
            if (!Schema::hasColumn('analyst_predictions', 'split_id')) {
                $table->string('split_id', 32)->nullable()->after('sumber_data');
            }
            if (!Schema::hasColumn('analyst_predictions', 'target_type')) {
                $table->string('target_type', 32)->default('case_count')->after('granularitas');
            }
            if (!Schema::hasColumn('analyst_predictions', 'is_simulation')) {
                $table->boolean('is_simulation')->default(false)->after('status');
            }
            if (!Schema::hasColumn('analyst_predictions', 'ci_method')) {
                $table->string('ci_method', 180)->nullable()->after('keterbatasan');
            }
            if (!Schema::hasColumn('analyst_predictions', 'last_actual_date')) {
                $table->date('last_actual_date')->nullable()->after('ci_method');
            }
        });

        Schema::table('daily_aggregates', function (Blueprint $table) {
            if (!Schema::hasColumn('daily_aggregates', 'granularitas')) {
                $table->string('granularitas', 32)->default('Harian')->index()->after('dimensi');
            }
            if (!Schema::hasColumn('daily_aggregates', 'versi_agregat')) {
                $table->string('versi_agregat', 32)->default('AGG-V3')->after('granularitas');
            }
            if (!Schema::hasColumn('daily_aggregates', 'checksum')) {
                $table->string('checksum', 96)->nullable()->after('versi_agregat');
            }
        });

        Schema::table('validation_rules', function (Blueprint $table) {
            if (!Schema::hasColumn('validation_rules', 'alasan_perubahan')) {
                $table->string('alasan_perubahan', 255)->nullable()->after('aktif');
            }
        });

        Schema::table('dataset_versions', function (Blueprint $table) {
            if (!Schema::hasColumn('dataset_versions', 'parent_version_id')) {
                $table->unsignedBigInteger('parent_version_id')->nullable()->after('id');
            }
            if (!Schema::hasColumn('dataset_versions', 'pipeline_log')) {
                $table->text('pipeline_log')->nullable()->after('catatan_sumber');
            }
        });
    }

    public function down(): void
    {
        // Pertahankan skema secara aman saat rollback parsial
    }
};
