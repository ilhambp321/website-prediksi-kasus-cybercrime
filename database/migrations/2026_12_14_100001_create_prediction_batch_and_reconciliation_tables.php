<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('prediction_batches')) {
            Schema::create('prediction_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_id', 40)->unique();
                $table->string('idempotency_key', 100)->nullable()->unique();
                $table->foreignId('dataset_version_id')->nullable()->constrained('dataset_versions')->nullOnDelete();
                $table->string('dataset_kode', 32)->nullable();
                $table->string('dataset_versi', 64)->nullable();
                $table->string('feature_set_id', 40)->nullable();
                $table->string('split_manifest_id', 40)->nullable();
                $table->string('status', 32)->default('queued'); // queued, processing, completed, partially_completed, failed, cancelled
                $table->string('publication_status', 32)->default('Draft'); // Draft, In Review, Published, Rejected, Withdrawn
                $table->unsignedSmallInteger('start_year')->default(2026);
                $table->unsignedTinyInteger('weekly_horizon_months')->default(12);
                $table->unsignedTinyInteger('monthly_horizon')->default(12);
                $table->unsignedTinyInteger('yearly_horizon')->default(6);
                $table->string('reconciliation_id', 40)->nullable();
                $table->string('reconciliation_method', 80)->nullable();
                $table->text('ringkasan_temuan')->nullable();
                $table->text('keterbatasan')->nullable();
                $table->text('reviewer_notes')->nullable();
                $table->text('decision_rationale')->nullable();
                $table->text('alasan_tarik')->nullable();
                $table->string('created_by', 64)->default('rina.analis');
                $table->string('published_by', 64)->nullable();
                $table->timestamp('published_at')->nullable();
                $table->json('summary_json')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('prediction_batch_items')) {
            Schema::create('prediction_batch_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('prediction_batch_id')->constrained('prediction_batches')->cascadeOnDelete();
                $table->unsignedTinyInteger('config_order')->default(1);
                $table->string('config_code', 32); // LR_WEEKLY, RF_WEEKLY, LR_MONTHLY, RF_MONTHLY, LR_YEARLY, RF_YEARLY
                $table->string('granularity', 24); // Weekly, Monthly, Yearly
                $table->string('algorithm', 48); // Linear Regression, Random Forest
                $table->string('model_id', 40)->nullable();
                $table->string('model_version', 48)->nullable();
                $table->string('feature_set_id', 40)->nullable();
                $table->string('split_manifest_id', 40)->nullable();
                $table->date('training_start')->nullable();
                $table->date('training_end')->nullable();
                $table->date('testing_start')->nullable();
                $table->date('testing_end')->nullable();
                $table->unsignedInteger('n_total')->default(0);
                $table->unsignedInteger('n_train')->default(0);
                $table->unsignedInteger('n_test')->default(0);
                $table->string('status', 32)->default('queued'); // queued, training, trained, tested, completed, failed, skipped
                $table->json('eval_metrics_json')->nullable();
                $table->string('forecast_horizon', 48)->nullable();
                $table->json('forecast_results_json')->nullable();
                $table->json('reconciled_results_json')->nullable();
                $table->string('uncertainty_method', 180)->nullable();
                $table->boolean('uncertainty_validated')->default(false);
                $table->text('error_message')->nullable();
                $table->string('durasi', 32)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('prediction_reconciliations')) {
            Schema::create('prediction_reconciliations', function (Blueprint $table) {
                $table->id();
                $table->string('reconciliation_id', 40)->unique();
                $table->foreignId('prediction_batch_id')->constrained('prediction_batches')->cascadeOnDelete();
                $table->string('method', 80)->default('Top-Down Proportional Scaling');
                $table->string('version', 24)->default('REC-v1.0');
                $table->json('adjustment_factors_json')->nullable();
                $table->json('before_after_json')->nullable();
                $table->boolean('is_consistent')->default(true);
                $table->string('created_by', 64)->default('rina.analis');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('analyst_predictions', function (Blueprint $table) {
            if (!Schema::hasColumn('analyst_predictions', 'prediction_batch_id')) {
                $table->unsignedBigInteger('prediction_batch_id')->nullable()->after('id');
            }
            if (!Schema::hasColumn('analyst_predictions', 'batch_code')) {
                $table->string('batch_code', 40)->nullable()->after('prediction_batch_id');
            }
            if (!Schema::hasColumn('analyst_predictions', 'feature_set_id')) {
                $table->string('feature_set_id', 40)->nullable()->after('split_id');
            }
            if (!Schema::hasColumn('analyst_predictions', 'reconciliation_id')) {
                $table->string('reconciliation_id', 40)->nullable()->after('feature_set_id');
            }
            if (!Schema::hasColumn('analyst_predictions', 'publication_status_std')) {
                $table->string('publication_status_std', 24)->default('Draft')->after('status');
            }
            if (!Schema::hasColumn('analyst_predictions', 'reviewer_notes')) {
                $table->text('reviewer_notes')->nullable()->after('keterbatasan');
            }
            if (!Schema::hasColumn('analyst_predictions', 'published_by')) {
                $table->string('published_by', 64)->nullable()->after('pembuat');
            }
            if (!Schema::hasColumn('analyst_predictions', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('published_by');
            }
        });

        Schema::table('dataset_versions', function (Blueprint $table) {
            if (!Schema::hasColumn('dataset_versions', 'sumber')) {
                $table->string('sumber', 120)->default('Portal Cybercrime Nasional')->after('nama_berkas');
            }
            if (!Schema::hasColumn('dataset_versions', 'format_berkas')) {
                $table->string('format_berkas', 16)->default('XLSX')->after('sumber');
            }
            if (!Schema::hasColumn('dataset_versions', 'ukuran_bytes')) {
                $table->unsignedBigInteger('ukuran_bytes')->default(0)->after('format_berkas');
            }
            if (!Schema::hasColumn('dataset_versions', 'jumlah_kolom')) {
                $table->unsignedTinyInteger('jumlah_kolom')->default(13)->after('ukuran_bytes');
            }
            if (!Schema::hasColumn('dataset_versions', 'periode_mulai')) {
                $table->date('periode_mulai')->nullable()->after('jumlah_kolom');
            }
            if (!Schema::hasColumn('dataset_versions', 'periode_selesai')) {
                $table->date('periode_selesai')->nullable()->after('periode_mulai');
            }
            if (!Schema::hasColumn('dataset_versions', 'status_std')) {
                $table->string('status_std', 32)->default('Approved/Official')->after('status');
            }
            if (!Schema::hasColumn('dataset_versions', 'alasan_tolak')) {
                $table->text('alasan_tolak')->nullable()->after('catatan_sumber');
            }
            if (!Schema::hasColumn('dataset_versions', 'tanggal_berlaku')) {
                $table->date('tanggal_berlaku')->nullable()->after('waktu_setuju');
            }
        });

        Schema::table('system_jobs', function (Blueprint $table) {
            if (!Schema::hasColumn('system_jobs', 'batch_id')) {
                $table->string('batch_id', 40)->nullable()->index()->after('kode');
            }
            if (!Schema::hasColumn('system_jobs', 'retry_count')) {
                $table->unsignedTinyInteger('retry_count')->default(0)->after('progres');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'foto_profil')) {
                $table->string('foto_profil', 255)->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'preferensi_notifikasi_json')) {
                $table->json('preferensi_notifikasi_json')->nullable()->after('locked_until');
            }
            if (!Schema::hasColumn('users', 'preferensi_dashboard_json')) {
                $table->json('preferensi_dashboard_json')->nullable()->after('preferensi_notifikasi_json');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prediction_reconciliations');
        Schema::dropIfExists('prediction_batch_items');
        Schema::dropIfExists('prediction_batches');
    }
};
