<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clean_cybercrime_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('clean_cybercrime_reports', 'ada_nilai_diisi')) {
                $table->boolean('ada_nilai_diisi')->default(false)->index()->after('is_outlier_extreme');
            }
            if (!Schema::hasColumn('clean_cybercrime_reports', 'outlier_excluded')) {
                $table->boolean('outlier_excluded')->default(false)->index()->after('outlier_action');
            }
            $table->bigInteger('kerugian_rp')->nullable()->change();
            $table->bigInteger('kerugian_rp_winsorized')->nullable()->change();
        });

        Schema::table('daily_aggregates', function (Blueprint $table) {
            if (!Schema::hasColumn('daily_aggregates', 'ada_celah_data')) {
                $table->boolean('ada_celah_data')->default(false)->after('hari_tanpa_data');
            }
        });

        Schema::table('analyst_experiments', function (Blueprint $table) {
            if (!Schema::hasColumn('analyst_experiments', 'baseline_naive_smape')) {
                $table->decimal('baseline_naive_smape', 8, 2)->nullable()->after('test_mape');
            }
            if (!Schema::hasColumn('analyst_experiments', 'baseline_naive_mae')) {
                $table->decimal('baseline_naive_mae', 10, 2)->nullable()->after('baseline_naive_smape');
            }
            if (!Schema::hasColumn('analyst_experiments', 'baseline_naive_rmse')) {
                $table->decimal('baseline_naive_rmse', 10, 2)->nullable()->after('baseline_naive_mae');
            }
            if (!Schema::hasColumn('analyst_experiments', 'beats_baseline')) {
                $table->boolean('beats_baseline')->default(true)->after('overfitting_level');
            }
            if (!Schema::hasColumn('analyst_experiments', 'diff_mode')) {
                $table->boolean('diff_mode')->default(false)->after('evaluation_mode');
            }
        });

        Schema::table('prediction_batches', function (Blueprint $table) {
            if (!Schema::hasColumn('prediction_batches', 'projection_scenarios_json')) {
                $table->json('projection_scenarios_json')->nullable()->after('summary_json');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prediction_batches', function (Blueprint $table) {
            if (Schema::hasColumn('prediction_batches', 'projection_scenarios_json')) {
                $table->dropColumn('projection_scenarios_json');
            }
        });
        Schema::table('analyst_experiments', function (Blueprint $table) {
            foreach (['baseline_naive_smape', 'baseline_naive_mae', 'baseline_naive_rmse', 'beats_baseline', 'diff_mode'] as $col) {
                if (Schema::hasColumn('analyst_experiments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('daily_aggregates', function (Blueprint $table) {
            if (Schema::hasColumn('daily_aggregates', 'ada_celah_data')) {
                $table->dropColumn('ada_celah_data');
            }
        });
        Schema::table('clean_cybercrime_reports', function (Blueprint $table) {
            foreach (['ada_nilai_diisi', 'outlier_excluded'] as $col) {
                if (Schema::hasColumn('clean_cybercrime_reports', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
