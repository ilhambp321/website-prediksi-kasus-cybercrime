<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }
        try {
            if (Schema::hasIndex($table, $indexName)) {
                return;
            }
        } catch (\Throwable) {
            // Fallback: try creating inside try/catch
        }
        try {
            Schema::table($table, function (Blueprint $tbl) use ($columns, $indexName) {
                $tbl->index($columns, $indexName);
            });
        } catch (\Throwable) {
            // Index already exists
        }
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }
        try {
            Schema::table($table, function (Blueprint $tbl) use ($indexName) {
                $tbl->dropIndex($indexName);
            });
        } catch (\Throwable) {
            // Ignore missing index
        }
    }

    public function up(): void
    {
        $this->addIndexIfMissing('cybercrime_grouped_records', ['dataset_code', 'tahun', 'bulan'], 'idx_cgr_ds_tahun_bulan');
        $this->addIndexIfMissing('cybercrime_grouped_records', ['dataset_code', 'wilayah'], 'idx_cgr_ds_wilayah');
        $this->addIndexIfMissing('cybercrime_grouped_records', ['dataset_code', 'platform'], 'idx_cgr_ds_platform');
        $this->addIndexIfMissing('cybercrime_grouped_records', ['dataset_code', 'jenis_kejahatan'], 'idx_cgr_ds_kejahatan');

        $this->addIndexIfMissing('grouped_forecasts', ['batch_id', 'dataset_code', 'dimension_type', 'tahun'], 'idx_gf_batch_ds_dim_tahun');
        $this->addIndexIfMissing('analyst_models', ['status', 'dataset_code'], 'idx_am_status_ds');
        $this->addIndexIfMissing('dataset_versions', ['dataset_code', 'aktif'], 'idx_dv_code_aktif');
        $this->addIndexIfMissing('audit_logs', ['pengguna', 'id'], 'idx_al_pengguna_id');
        $this->addIndexIfMissing('prediction_batches', ['publication_status', 'id'], 'idx_pb_pub_id');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('cybercrime_grouped_records', 'idx_cgr_ds_tahun_bulan');
        $this->dropIndexIfExists('cybercrime_grouped_records', 'idx_cgr_ds_wilayah');
        $this->dropIndexIfExists('cybercrime_grouped_records', 'idx_cgr_ds_platform');
        $this->dropIndexIfExists('cybercrime_grouped_records', 'idx_cgr_ds_kejahatan');

        $this->dropIndexIfExists('grouped_forecasts', 'idx_gf_batch_ds_dim_tahun');
        $this->dropIndexIfExists('analyst_models', 'idx_am_status_ds');
        $this->dropIndexIfExists('dataset_versions', 'idx_dv_code_aktif');
        $this->dropIndexIfExists('audit_logs', 'idx_al_pengguna_id');
        $this->dropIndexIfExists('prediction_batches', 'idx_pb_pub_id');
    }
};
