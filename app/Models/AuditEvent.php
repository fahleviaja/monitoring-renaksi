<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditEvent extends Model
{
    protected $fillable = ['user_id', 'event', 'subject_type', 'subject_id', 'before', 'after'];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function categoryEvents(): array
    {
        return [
            'Pelaporan' => ['report.draft_saved', 'report.internal_review_requested', 'report.submitted'],
            'Dokumen' => ['evidence.uploaded', 'evidence.deleted'],
            'Review' => ['report.internal_reviewed', 'output.discussion_posted', 'output.discussion_deleted'],
            'Persetujuan' => ['report.approved', 'report.changes_requested', 'report.official_progress_decided'],
            'Administrasi' => [
                'period.created', 'period.updated', 'period.deleted', 'period.status_changed',
                'period.output_schedule_changed', 'period.bulk_schedule_changed',
                'announcement.created', 'announcement.deleted',
                'user.created', 'user.status_changed', 'user.operator_accounts_synced',
                'user.operator_credentials_issued', 'user.operator_created_from_responsibility',
                'user.operator_login_normalized', 'user.operator_account_checked',
            ],
            'Keamanan' => ['user.password_changed', 'user.password_reset', 'user.password_reset_manually', 'user.admin_password_reset'],
        ];
    }

    public function getEventLabelAttribute(): string
    {
        return match ($this->event) {
            'report.draft_saved' => 'Draf laporan disimpan',
            'report.internal_review_requested' => 'Diajukan ke review internal',
            'report.submitted' => 'Laporan diajukan ke Admin',
            'report.approved' => 'Laporan disetujui Admin',
            'report.changes_requested' => 'Laporan perlu revisi',
            'report.internal_reviewed' => 'Review internal dicatat',
            'report.official_progress_decided' => 'Progres resmi ditetapkan',
            'evidence.uploaded' => 'Bukti dukung diunggah',
            'evidence.deleted' => 'Bukti dukung dihapus',
            'output.discussion_posted' => 'Diskusi / dokumen dikirim',
            'output.discussion_deleted' => 'Komentar diskusi dihapus',
            'period.created' => 'Periode pelaporan dibuat',
            'period.updated' => 'Periode pelaporan diperbarui',
            'period.deleted' => 'Periode pelaporan dihapus',
            'period.status_changed' => 'Status periode diubah',
            'period.output_schedule_changed' => 'Deadline Keluaran diperbarui',
            'period.bulk_schedule_changed' => 'Deadline Keluaran diatur massal',
            'announcement.created' => 'Berita / pemberitahuan diunggah',
            'announcement.deleted' => 'Berita / pemberitahuan dihapus',
            'user.created' => 'Akun pengguna dibuat',
            'user.status_changed' => 'Status akun diubah',
            'user.password_changed' => 'Kata sandi akun diubah',
            'user.password_reset' => 'Kata sandi akun direset',
            'user.password_reset_manually' => 'Password sementara ditetapkan',
            'user.admin_password_reset' => 'Password admin direset',
            'user.operator_credentials_issued' => 'Kredensial operator diterbitkan',
            'user.operator_accounts_synced' => 'Akun operator PJ disinkronkan',
            'user.operator_created_from_responsibility' => 'Akun operator PJ dibuat',
            'user.operator_login_normalized' => 'ID login operator diseragamkan',
            'user.operator_account_checked' => 'Akun operator PJ diperiksa',
            default => str_replace(['report.', 'output.', 'period.', 'user.', 'evidence.', '_'], ['', '', '', '', '', ' '], $this->event),
        };
    }
}
