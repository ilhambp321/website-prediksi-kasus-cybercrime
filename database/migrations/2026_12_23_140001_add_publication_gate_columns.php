<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prediction_batch_items', function (Blueprint $table) {
            if (!Schema::hasColumn('prediction_batch_items', 'lolos_baseline_naive')) {
                $table->boolean('lolos_baseline_naive')->nullable()->after('eval_metrics_json');
            }
            if (!Schema::hasColumn('prediction_batch_items', 'smape_test')) {
                $table->decimal('smape_test', 8, 2)->nullable()->after('lolos_baseline_naive');
            }
            if (!Schema::hasColumn('prediction_batch_items', 'boleh_publikasi')) {
                $table->boolean('boleh_publikasi')->default(false)->after('smape_test');
            }
            if (!Schema::hasColumn('prediction_batch_items', 'alasan_penolakan')) {
                $table->json('alasan_penolakan')->nullable()->after('boleh_publikasi');
            }
        });

        Schema::table('analyst_predictions', function (Blueprint $table) {
            if (!Schema::hasColumn('analyst_predictions', 'config_code')) {
                $table->string('config_code', 40)->nullable()->after('batch_code');
            }
            if (!Schema::hasColumn('analyst_predictions', 'alasan_penolakan')) {
                $table->json('alasan_penolakan')->nullable()->after('alasan_tarik');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prediction_batch_items', function (Blueprint $table) {
            foreach (['lolos_baseline_naive', 'smape_test', 'boleh_publikasi', 'alasan_penolakan'] as $col) {
                if (Schema::hasColumn('prediction_batch_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('analyst_predictions', function (Blueprint $table) {
            foreach (['config_code', 'alasan_penolakan'] as $col) {
                if (Schema::hasColumn('analyst_predictions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
