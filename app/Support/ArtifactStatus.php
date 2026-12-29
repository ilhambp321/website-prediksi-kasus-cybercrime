<?php

namespace App\Support;

final class ArtifactStatus
{
    // Dataset statuses
    public const DATASET_RAW = 'RAW';
    public const DATASET_DRAFT = 'Draft';
    public const DATASET_APPROVED = 'Disetujui';
    public const DATASET_ARCHIVE = 'Arsip';

    // Split manifest statuses
    public const SPLIT_DRAFT = 'DRAFT';
    public const SPLIT_VALID = 'VALID';
    public const SPLIT_INVALID = 'TIDAK VALID';
    public const SPLIT_LOCKED = 'LOCKED';
    public const SPLIT_EXPIRED = 'SUMBER KEDALUWARSA';
    public const SPLIT_ATTENTION = 'PERLU PERHATIAN';

    // Experiment lifecycle statuses
    public const EXP_CREATED = 'CREATED';
    public const EXP_TRAINED = 'TRAINED';
    public const EXP_TESTED = 'TESTED';
    public const EXP_REVIEW = 'REVIEW_REQUIRED';
    public const EXP_APPROVED = 'APPROVED';
    public const EXP_REJECTED = 'REJECTED';
    public const EXP_ACTIVE = 'ACTIVE';
    public const EXP_RETIRED = 'RETIRED';

    // Model statuses (konsisten AKTIF/ACTIVE)
    public const MODEL_DRAFT = 'DRAFT';
    public const MODEL_ACTIVE = 'AKTIF';
    public const MODEL_ARCHIVED = 'DIARSIPKAN';
    public const ACTIVE_STATUSES = ['AKTIF', 'ACTIVE'];

    // Prediction publication statuses
    public const PRED_DRAFT = 'DRAFT';
    public const PRED_REVIEW = 'REVIEW';
    public const PRED_PUBLISHED = 'DIPUBLIKASI';
    public const PRED_REJECTED = 'DITOLAK';
    public const PRED_WITHDRAWN = 'DITARIK';

    public const BATCH_PUB_STATUSES = ['Draft', 'In Review', 'Published', 'Rejected', 'Withdrawn'];
    public const DATASET_STD_STATUSES = ['Uploaded', 'Validating', 'Validated', 'Rejected', 'Approved/Official', 'Archived'];

    public static function mapPublicationStatusLabel(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'PUBLISHED', 'DIPUBLIKASI' => 'Published',
            'IN REVIEW', 'IN_REVIEW', 'REVIEW' => 'In Review',
            'REJECTED', 'DITOLAK' => 'Rejected',
            'WITHDRAWN', 'DITARIK' => 'Withdrawn',
            default => 'Draft',
        };
    }

    public static function mapDatasetStatusLabel(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'DISETUJUI', 'APPROVED', 'APPROVED/OFFICIAL' => 'Approved/Official',
            'VALIDATED', 'TERVALIDASI' => 'Validated',
            'VALIDATING', 'DIVALIDASI' => 'Validating',
            'REJECTED', 'DITOLAK' => 'Rejected',
            'ARSIP', 'ARCHIVED' => 'Archived',
            'RAW', 'UPLOADED', 'DRAFT' => 'Uploaded',
            default => $status ?: 'Uploaded',
        };
    }

    public static function normalizeModelStatus(?string $status): string
    {
        $up = strtoupper(trim((string) $status));
        return match ($up) {
            'AKTIF', 'ACTIVE' => 'AKTIF',
            'DIARSIPKAN', 'ARCHIVED', 'ARSIP' => 'DIARSIPKAN',
            default => $up ?: 'DRAFT',
        };
    }

    public static function isModelActive(?string $status): bool
    {
        return self::normalizeModelStatus($status) === 'AKTIF';
    }

    public static function normalizeLamp(?string $lamp, ?float $testSmape = null, ?float $testR2 = null, ?bool $beatsBaseline = null): string
    {
        $up = strtoupper(trim((string) $lamp));
        if ($beatsBaseline === false) {
            if ($testSmape !== null && $testSmape > 20.0) {
                return 'MERAH';
            }
            if ($testR2 !== null && $testR2 < 0.0) {
                return 'MERAH';
            }
            return 'KUNING';
        }
        if ($testSmape !== null) {
            if ($testSmape <= 10.0 && ($testR2 === null || $testR2 >= 0.70) && $beatsBaseline !== false) {
                return 'HIJAU';
            }
            if ($testSmape <= 20.0 && ($testR2 === null || $testR2 >= 0.0)) {
                return 'KUNING';
            }
            return 'MERAH';
        }
        return match ($up) {
            'HIJAU', 'GREEN' => 'HIJAU',
            'KUNING', 'YELLOW', 'AMBER' => 'KUNING',
            'MERAH', 'RED' => 'MERAH',
            default => $up ?: 'KUNING',
        };
    }

    public static function lampBadgeClass(string $lamp): string
    {
        return match (strtoupper($lamp)) {
            'HIJAU' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
            'KUNING' => 'bg-amber-100 text-amber-800 border border-amber-200',
            'MERAH' => 'bg-rose-100 text-rose-800 border border-rose-200',
            default => 'bg-slate-100 text-slate-700 border border-slate-200',
        };
    }

    public static function statusBadgeClass(?string $status): string
    {
        $up = strtoupper(trim((string) $status));
        return match ($up) {
            'ACTIVE', 'AKTIF', 'DIPUBLIKASI', 'PUBLISHED', 'VALID', 'LOCKED', 'DISETUJUI', 'APPROVED/OFFICIAL', 'VALIDATED', 'SIAP DIGUNAKAN', 'SELESAI', 'COMPLETED', 'APPROVED' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
            'TESTED', 'REVIEW', 'IN REVIEW', 'IN_REVIEW', 'REVIEW_REQUIRED', 'BERJALAN', 'DIPROSES', 'PROCESSING', 'TRAINING', 'VALIDATING', 'CANDIDATE' => 'bg-blue-100 text-blue-800 border border-blue-200',
            'TRAINED', 'DRAFT', 'UPLOADED', 'PARTIALLY_COMPLETED', 'PARTIALLY COMPLETED', 'PERLU PERHATIAN', 'MENUNGGU REVIEW', 'BARU', 'ANTRE', 'QUEUED', 'DIJEDA', 'SKIPPED' => 'bg-amber-100 text-amber-800 border border-amber-200',
            'DITARIK', 'WITHDRAWN', 'DITOLAK', 'GAGAL', 'FAILED', 'REJECTED', 'TIDAK VALID', 'INVALID', 'SUMBER KEDALUWARSA', 'DIBATALKAN', 'CANCELLED' => 'bg-rose-100 text-rose-800 border border-rose-200',
            'RETIRED', 'DEPRECATED', 'DIARSIPKAN', 'ARCHIVED', 'ARSIP' => 'bg-slate-200 text-slate-700 border border-slate-300',
            default => 'bg-slate-100 text-slate-700 border border-slate-200',
        };
    }
}
