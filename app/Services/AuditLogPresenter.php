<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AuditEvent;
use App\Models\Institution;
use App\Models\OfficialOutputProgress;
use App\Models\Output;
use App\Models\OutputDiscussion;
use App\Models\OutputReportingSchedule;
use App\Models\ProgressReport;
use App\Models\ReportingPeriod;
use App\Models\SupportingEvidence;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AuditLogPresenter
{
    private const IGNORED_KEYS = [
        'credentials_ready',
        'initial_credentials_issued',
        'must_change_password',
        'temporary_password_set',
        'remember_token',
        'password',
    ];

    /**
     * Present a page of audit events with preloaded human-readable subjects and diffs.
     *
     * @param  Collection<int, AuditEvent>  $events
     * @return array<int, array{
     *     actor_name: string,
     *     actor_meta: string,
     *     subject_title: string,
     *     subject_meta: string|null,
     *     subject_url: string|null,
     *     changes: list<string>
     * }>
     */
    public function present(Collection $events): array
    {
        $subjects = $this->preloadSubjects($events);
        $lookups = $this->preloadLookups($events, $subjects);

        $presented = [];
        foreach ($events as $event) {
            $subject = $this->resolveSubject($event, $subjects, $lookups);
            $actor = $event->user;
            if ($actor) {
                $roleLabel = $actor->isAdmin() ? 'Administrator' : ($actor->isViewer() ? 'Pimpinan' : 'Operator K/L');
                $actorMeta = $actor->institution?->name
                    ? $roleLabel.' · '.$actor->institution->name
                    : $roleLabel.' · '.$actor->email;
            } else {
                $actorMeta = 'Otomatis sistem';
            }

            $presented[$event->id] = [
                'actor_name' => $actor?->name ?? 'Sistem / CLI',
                'actor_meta' => $actorMeta,
                'subject_title' => $subject['title'],
                'subject_meta' => $subject['meta'],
                'subject_url' => $subject['url'],
                'changes' => $this->formatChanges($event, $lookups),
            ];
        }

        return $presented;
    }

    /**
     * @param  Collection<int, AuditEvent>  $events
     * @return array<string, Collection<int, mixed>>
     */
    private function preloadSubjects(Collection $events): array
    {
        $idsByType = [];
        foreach ($events as $event) {
            if ($event->subject_type && $event->subject_id) {
                $idsByType[$event->subject_type][] = (int) $event->subject_id;
            }
        }
        $ids = fn (string $class): array => array_values(array_unique($idsByType[$class] ?? []));

        return [
            User::class => ($u = $ids(User::class))
                ? User::query()->with('institution')->whereIn('id', $u)->get()->keyBy('id')
                : collect(),
            ProgressReport::class => ($pr = $ids(ProgressReport::class))
                ? ProgressReport::query()->with(['output', 'reportingPeriod', 'institution'])->whereIn('id', $pr)->get()->keyBy('id')
                : collect(),
            OfficialOutputProgress::class => ($op = $ids(OfficialOutputProgress::class))
                ? OfficialOutputProgress::query()->with(['output', 'reportingPeriod'])->whereIn('id', $op)->get()->keyBy('id')
                : collect(),
            OutputDiscussion::class => ($od = $ids(OutputDiscussion::class))
                ? OutputDiscussion::query()->with('output')->whereIn('id', $od)->get()->keyBy('id')
                : collect(),
            SupportingEvidence::class => ($se = $ids(SupportingEvidence::class))
                ? SupportingEvidence::query()->with('report.output')->whereIn('id', $se)->get()->keyBy('id')
                : collect(),
            ReportingPeriod::class => ($rp = $ids(ReportingPeriod::class))
                ? ReportingPeriod::query()->whereIn('id', $rp)->get()->keyBy('id')
                : collect(),
            OutputReportingSchedule::class => ($sc = $ids(OutputReportingSchedule::class))
                ? OutputReportingSchedule::query()->with(['output', 'reportingPeriod'])->whereIn('id', $sc)->get()->keyBy('id')
                : collect(),
            Announcement::class => ($an = $ids(Announcement::class))
                ? Announcement::query()->whereIn('id', $an)->get()->keyBy('id')
                : collect(),
        ];
    }

    /**
     * @param  Collection<int, AuditEvent>  $events
     * @param  array<string, Collection<int, mixed>>  $subjects
     * @return array{institutions: Collection<int, Institution>, outputs: Collection<int, Output>, periods: Collection<int, ReportingPeriod>}
     */
    private function preloadLookups(Collection $events, array $subjects): array
    {
        $institutionIds = [];
        $outputIds = [];
        $periodIds = [];

        foreach ($events as $event) {
            foreach ([$event->before ?? [], $event->after ?? []] as $payload) {
                if (! is_array($payload)) {
                    continue;
                }
                if (! empty($payload['institution_id'])) {
                    $institutionIds[] = (int) $payload['institution_id'];
                }
                if (! empty($payload['output_id'])) {
                    $outputIds[] = (int) $payload['output_id'];
                }
                if (! empty($payload['reporting_period_id'])) {
                    $periodIds[] = (int) $payload['reporting_period_id'];
                }
            }
        }

        foreach ($subjects[User::class] as $user) {
            if ($user->institution_id) {
                $institutionIds[] = (int) $user->institution_id;
            }
        }

        return [
            'institutions' => $institutionIds
                ? Institution::query()->whereIn('id', array_unique($institutionIds))->get()->keyBy('id')
                : collect(),
            'outputs' => $outputIds
                ? Output::query()->whereIn('id', array_unique($outputIds))->get()->keyBy('id')
                : collect(),
            'periods' => $periodIds
                ? ReportingPeriod::query()->whereIn('id', array_unique($periodIds))->get()->keyBy('id')
                : collect(),
        ];
    }

    /**
     * @param  array<string, Collection<int, mixed>>  $subjects
     * @param  array{institutions: Collection<int, Institution>, outputs: Collection<int, Output>, periods: Collection<int, ReportingPeriod>}  $lookups
     * @return array{title: string, meta: string|null, url: string|null}
     */
    private function resolveSubject(AuditEvent $event, array $subjects, array $lookups): array
    {
        $id = (int) $event->subject_id;
        $before = is_array($event->before) ? $event->before : [];
        $after = is_array($event->after) ? $event->after : [];

        return match ($event->subject_type) {
            User::class => $this->presentUserSubject($subjects[User::class]->get($id), $id, $before, $after, $lookups),
            ProgressReport::class => $this->presentReportSubject($subjects[ProgressReport::class]->get($id), $id),
            OfficialOutputProgress::class => $this->presentOfficialProgressSubject($subjects[OfficialOutputProgress::class]->get($id), $id, $after, $lookups),
            OutputDiscussion::class => $this->presentDiscussionSubject($subjects[OutputDiscussion::class]->get($id), $id, $before, $after, $lookups),
            SupportingEvidence::class => $this->presentEvidenceSubject($subjects[SupportingEvidence::class]->get($id), $id, $before, $after),
            ReportingPeriod::class => $this->presentPeriodSubject($subjects[ReportingPeriod::class]->get($id), $id, $before, $after),
            OutputReportingSchedule::class => $this->presentScheduleSubject($subjects[OutputReportingSchedule::class]->get($id), $id, $after, $lookups),
            Announcement::class => $this->presentAnnouncementSubject($subjects[Announcement::class]->get($id), $id, $before, $after),
            default => [
                'title' => class_basename((string) $event->subject_type).' #'.$id,
                'meta' => null,
                'url' => null,
            ],
        };
    }

    private function presentUserSubject(?User $user, int $id, array $before, array $after, array $lookups): array
    {
        if ($user) {
            return [
                'title' => $user->institution?->name ?: $user->name,
                'meta' => $user->institution ? $user->name.' · '.$user->email : $user->email,
                'url' => null,
            ];
        }

        $instId = $after['institution_id'] ?? $before['institution_id'] ?? null;
        $instName = $instId ? $lookups['institutions']->get((int) $instId)?->name : null;
        $email = $after['email'] ?? $before['email'] ?? null;

        return [
            'title' => $instName ?: ($after['name'] ?? $before['name'] ?? "Akun Pengguna #{$id}"),
            'meta' => $email,
            'url' => null,
        ];
    }

    private function presentReportSubject(?ProgressReport $report, int $id): array
    {
        if (! $report || ! $report->output) {
            return ['title' => "Laporan Progres #{$id}", 'meta' => null, 'url' => null];
        }

        $parts = array_filter([
            $report->institution?->name,
            $report->reportingPeriod ? $report->reportingPeriod->name.' '.$report->reportingPeriod->year : null,
        ]);

        return [
            'title' => Str::limit($report->output->name, 95),
            'meta' => $parts ? implode(' · ', $parts) : null,
            'url' => route('outputs.show', $report->output),
        ];
    }

    private function presentOfficialProgressSubject(?OfficialOutputProgress $official, int $id, array $after, array $lookups): array
    {
        $output = $official?->output ?? (! empty($after['output_id']) ? $lookups['outputs']->get((int) $after['output_id']) : null);
        $period = $official?->reportingPeriod ?? (! empty($after['reporting_period_id']) ? $lookups['periods']->get((int) $after['reporting_period_id']) : null);

        return [
            'title' => $output ? Str::limit($output->name, 95) : "Progres Resmi #{$id}",
            'meta' => $period ? 'Periode '.$period->name.' '.$period->year : null,
            'url' => $output ? route('outputs.show', $output) : null,
        ];
    }

    private function presentDiscussionSubject(?OutputDiscussion $discussion, int $id, array $before, array $after, array $lookups): array
    {
        $output = $discussion?->output;
        if (! $output) {
            $outputId = $after['output_id'] ?? $before['output_id'] ?? null;
            $output = $outputId ? $lookups['outputs']->get((int) $outputId) : null;
        }

        return [
            'title' => $output ? Str::limit($output->name, 95) : "Diskusi Keluaran #{$id}",
            'meta' => null,
            'url' => $output ? route('outputs.show', $output).'#tab-diskusi' : null,
        ];
    }

    private function presentEvidenceSubject(?SupportingEvidence $evidence, int $id, array $before, array $after): array
    {
        $output = $evidence?->report?->output;
        $fileName = $evidence?->original_name ?? $after['original_name'] ?? $before['original_name'] ?? "Berkas Bukti #{$id}";

        return [
            'title' => $output ? Str::limit($output->name, 95) : $fileName,
            'meta' => $output ? 'Berkas: '.$fileName : null,
            'url' => $output ? route('outputs.show', $output).'#tab-bukti' : null,
        ];
    }

    private function presentPeriodSubject(?ReportingPeriod $period, int $id, array $before, array $after): array
    {
        if ($period) {
            return [
                'title' => "Periode {$period->name} {$period->year}",
                'meta' => null,
                'url' => null,
            ];
        }

        $name = $after['name'] ?? $before['name'] ?? null;
        $year = $after['year'] ?? $before['year'] ?? null;

        return [
            'title' => $name && $year ? "Periode {$name} {$year}" : "Periode Pelaporan #{$id}",
            'meta' => null,
            'url' => null,
        ];
    }

    private function presentScheduleSubject(?OutputReportingSchedule $schedule, int $id, array $after, array $lookups): array
    {
        $output = $schedule?->output ?? (! empty($after['output_id']) ? $lookups['outputs']->get((int) $after['output_id']) : null);
        $period = $schedule?->reportingPeriod ?? (! empty($after['reporting_period_id']) ? $lookups['periods']->get((int) $after['reporting_period_id']) : null);

        return [
            'title' => $output ? Str::limit($output->name, 95) : "Jadwal Keluaran #{$id}",
            'meta' => $period ? 'Periode '.$period->name.' '.$period->year : null,
            'url' => $output ? route('outputs.show', $output) : null,
        ];
    }

    private function presentAnnouncementSubject(?Announcement $announcement, int $id, array $before, array $after): array
    {
        $title = $announcement?->title ?? $after['title'] ?? $before['title'] ?? "Pemberitahuan #{$id}";
        $category = $announcement?->category ?? $after['category'] ?? $before['category'] ?? null;

        return [
            'title' => Str::limit((string) $title, 95),
            'meta' => $category ? 'Kategori: '.$category : null,
            'url' => route('informasi').'#berita-pemberitahuan',
        ];
    }

    /**
     * @param  array{institutions: Collection<int, Institution>, outputs: Collection<int, Output>, periods: Collection<int, ReportingPeriod>}  $lookups
     * @return list<string>
     */
    private function formatChanges(AuditEvent $event, array $lookups): array
    {
        $before = is_array($event->before) ? $event->before : [];
        $after = is_array($event->after) ? $event->after : [];

        return match ($event->event) {
            'user.password_changed', 'user.password_reset', 'user.password_reset_manually', 'user.admin_password_reset' => $this->formatPasswordReset($event->event),
            'user.operator_credentials_issued' => $this->formatOperatorSync($before, $after, $lookups, 'Kredensial awal akun operator diterbitkan'),
            'user.operator_created_from_responsibility' => $this->formatOperatorSync($before, $after, $lookups, 'Akun operator PJ baru dibuat'),
            'user.operator_login_normalized' => $this->formatOperatorSync($before, $after, $lookups, 'ID login operator diseragamkan'),
            'user.operator_account_checked' => $this->formatOperatorSync($before, $after, $lookups, 'Akun operator PJ diperiksa & aktif'),
            'user.created' => $this->formatUserCreated($after, $lookups),
            'user.status_changed' => $this->formatActiveTransition($before, $after, 'Status akun'),
            'period.created', 'period.deleted' => $this->formatPeriodLifecycle($event->event, $before, $after),
            'period.status_changed' => $this->formatPeriodStatus($before, $after),
            'period.output_schedule_changed' => $this->formatOutputSchedule($after),
            'period.bulk_schedule_changed' => $this->formatBulkSchedule($after),
            'report.draft_saved', 'report.internal_review_requested', 'report.submitted' => $this->formatReportSubmission($before, $after),
            'report.approved', 'report.changes_requested' => $this->formatReportReview($before, $after),
            'report.internal_reviewed' => $this->formatInternalReview($after, $lookups),
            'report.official_progress_decided' => $this->formatOfficialProgress($before, $after),
            'evidence.uploaded', 'evidence.deleted' => $this->formatEvidence($event->event, $before, $after),
            'output.discussion_posted', 'output.discussion_deleted' => $this->formatDiscussion($event->event, $before, $after),
            'announcement.created' => array_filter([
                'Berita / pemberitahuan dipublikasikan: '.($after['title'] ?? '—'),
                ! empty($after['original_name']) ? 'Lampiran: '.$after['original_name'] : null,
            ]),
            'announcement.deleted' => ['Berita / pemberitahuan dihapus: '.($before['title'] ?? '—')],
            default => $this->formatGeneric($before, $after, $lookups),
        };
    }

    private function formatPasswordReset(string $eventName): array
    {
        return match ($eventName) {
            'user.password_changed' => ['Kata sandi akun diperbarui sendiri oleh pengguna.'],
            'user.password_reset_manually' => ['Kata sandi sementara ditetapkan oleh administrator (wajib diganti saat masuk).'],
            'user.admin_password_reset' => ['Kata sandi administrator direset melalui CLI (wajib diganti saat masuk).'],
            default => ['Kata sandi akun berhasil direset.'],
        };
    }

    private function formatOperatorSync(array $before, array $after, array $lookups, string $headline): array
    {
        $lines = [$headline];
        if (! empty($before['email']) && ! empty($after['email']) && $before['email'] !== $after['email']) {
            $lines[] = "Email login: {$before['email']} → {$after['email']}";
        } elseif (! empty($after['email'])) {
            $lines[] = "Email login: {$after['email']}";
        }
        if (array_key_exists('is_active', $after)) {
            $lines[] = 'Status akun: '.($after['is_active'] ? 'Aktif' : 'Nonaktif');
        }

        return $lines;
    }

    private function formatUserCreated(array $after, array $lookups): array
    {
        $roleLabels = ['admin' => 'Administrator', 'operator' => 'Operator K/L', 'viewer' => 'Pimpinan (Baca-saja)'];
        $lines = [];
        if (! empty($after['role'])) {
            $lines[] = 'Peran: '.($roleLabels[$after['role']] ?? $after['role']);
        }
        if (! empty($after['email'])) {
            $lines[] = "Email login: {$after['email']}";
        }
        if (! empty($after['institution_id'])) {
            $instName = $lookups['institutions']->get((int) $after['institution_id'])?->name;
            if ($instName) {
                $lines[] = "Instansi: {$instName}";
            }
        }

        return $lines ?: ['Akun pengguna baru ditambahkan.'];
    }

    private function formatActiveTransition(array $before, array $after, string $label): array
    {
        $from = array_key_exists('is_active', $before) ? ($before['is_active'] ? 'Aktif' : 'Nonaktif') : null;
        $to = array_key_exists('is_active', $after) ? ($after['is_active'] ? 'Aktif' : 'Nonaktif') : null;

        if ($from && $to && $from !== $to) {
            return ["{$label}: {$from} → {$to}"];
        }

        return $to ? ["{$label}: {$to}"] : ['Status akun diperbarui.'];
    }

    private function formatPeriodLifecycle(string $eventName, array $before, array $after): array
    {
        $data = $eventName === 'period.deleted' ? $before : $after;
        $lines = [];
        if (! empty($data['name']) && ! empty($data['year'])) {
            $lines[] = "Periode: {$data['name']} {$data['year']}";
        }
        if (! empty($data['status'])) {
            $lines[] = 'Status: '.($data['status'] === 'open' ? 'Dibuka' : 'Ditutup');
        }
        if (! empty($data['starts_at']) || ! empty($data['ends_at'])) {
            $start = $this->formatDate($data['starts_at'] ?? null, 'd/m/Y');
            $end = $this->formatDate($data['ends_at'] ?? null, 'd/m/Y');
            $lines[] = "Rentang: {$start} – {$end}";
        }

        return $lines ?: ['Data periode pelaporan diperbarui.'];
    }

    private function formatPeriodStatus(array $before, array $after): array
    {
        $label = fn (?string $s): ?string => match ($s) {
            'open' => 'Dibuka',
            'closed' => 'Ditutup',
            default => $s,
        };
        $from = $label($before['status'] ?? null);
        $to = $label($after['status'] ?? null);

        if ($from && $to && $from !== $to) {
            return ["Status periode: {$from} → {$to}"];
        }

        return $to ? ["Status periode: {$to}"] : ['Status periode diperbarui.'];
    }

    private function formatOutputSchedule(array $after): array
    {
        $lines = [];
        if (! empty($after['due_at'])) {
            $lines[] = 'Deadline laporan awal: '.$this->formatDate($after['due_at'], 'd M Y, H:i');
        }
        if (array_key_exists('max_revisions', $after)) {
            $lines[] = "Maksimal revisi: {$after['max_revisions']} kali";
        }
        if (! empty($after['revision_deadline_at'])) {
            $lines[] = 'Deadline revisi: '.$this->formatDate($after['revision_deadline_at'], 'd M Y, H:i');
        }

        return $lines ?: ['Jadwal deadline Keluaran diperbarui.'];
    }

    private function formatBulkSchedule(array $after): array
    {
        $lines = [];
        if (isset($after['updated_outputs'])) {
            $lines[] = "{$after['updated_outputs']} Keluaran dijadwalkan";
        }
        if (! empty($after['due_at'])) {
            $lines[] = 'Deadline awal: '.$this->formatDate($after['due_at'], 'd M Y, H:i');
        }
        if (! empty($after['scope'])) {
            $lines[] = 'Cakupan: '.($after['scope'] === 'all' ? 'Semua Keluaran ber-PJ' : 'Hanya yang belum terjadwal');
        }

        return $lines ?: ['Deadline massal diterapkan.'];
    }

    private function formatReportSubmission(array $before, array $after): array
    {
        $lines = [];
        $oldPct = $before['progress_percentage'] ?? null;
        $newPct = $after['progress_percentage'] ?? null;
        if ($oldPct !== null && $newPct !== null && (int) $oldPct !== (int) $newPct) {
            $lines[] = "Progres: {$oldPct}% → {$newPct}%";
        } elseif ($newPct !== null) {
            $lines[] = "Progres: {$newPct}%";
        }

        $oldStatus = $before['execution_status'] ?? null;
        $newStatus = $after['execution_status'] ?? null;
        if ($oldStatus && $newStatus && $oldStatus !== $newStatus) {
            $lines[] = "Status pelaksanaan: {$oldStatus} → {$newStatus}";
        } elseif ($newStatus) {
            $lines[] = "Status pelaksanaan: {$newStatus}";
        }

        if (! empty($after['physical_realization'])) {
            $lines[] = "Realisasi fisik: {$after['physical_realization']}";
        }

        return $lines ?: ['Isian laporan diperbarui.'];
    }

    private function formatReportReview(array $before, array $after): array
    {
        $statusMap = ['submitted' => 'Menunggu peninjauan', 'approved' => 'Disetujui', 'changes_requested' => 'Perlu perbaikan'];
        $lines = [];
        $from = $statusMap[$before['status'] ?? ''] ?? ($before['status'] ?? null);
        $to = $statusMap[$after['status'] ?? ''] ?? ($after['status'] ?? null);
        if ($from && $to && $from !== $to) {
            $lines[] = "Status peninjauan: {$from} → {$to}";
        } elseif ($to) {
            $lines[] = "Status peninjauan: {$to}";
        }
        if (! empty($after['review_note'])) {
            $lines[] = 'Catatan: '.Str::limit($after['review_note'], 110);
        }

        return $lines ?: ['Keputusan peninjauan diperbarui.'];
    }

    private function formatInternalReview(array $after, array $lookups): array
    {
        $decisionLabel = ($after['decision'] ?? '') === 'needs_changes'
            ? 'Perlu perbaikan internal'
            : 'Sesuai / disetujui internal';
        $lines = ["Keputusan: {$decisionLabel}"];
        if (! empty($after['institution_id'])) {
            $instName = $lookups['institutions']->get((int) $after['institution_id'])?->name;
            if ($instName) {
                $lines[] = "Dari instansi: {$instName}";
            }
        }
        if (! empty($after['review_note'])) {
            $lines[] = 'Catatan: '.Str::limit($after['review_note'], 110);
        }

        return $lines;
    }

    private function formatOfficialProgress(array $before, array $after): array
    {
        $lines = [];
        $oldPct = $before['progress_percentage'] ?? null;
        $newPct = $after['progress_percentage'] ?? null;
        if ($oldPct !== null && $newPct !== null && (int) $oldPct !== (int) $newPct) {
            $lines[] = "Progres resmi: {$oldPct}% → {$newPct}%";
        } elseif ($newPct !== null) {
            $lines[] = "Progres resmi: {$newPct}%";
        }
        if (! empty($after['execution_status'])) {
            $lines[] = "Status pelaksanaan: {$after['execution_status']}";
        }
        if (! empty($after['decision_note'])) {
            $lines[] = 'Catatan penetapan: '.Str::limit($after['decision_note'], 110);
        }

        return $lines ?: ['Progres resmi Keluaran ditetapkan.'];
    }

    private function formatEvidence(string $eventName, array $before, array $after): array
    {
        $name = $after['original_name'] ?? $before['original_name'] ?? null;
        $lines = [];
        if ($name) {
            $lines[] = $eventName === 'evidence.deleted' ? "Berkas dihapus: {$name}" : "Berkas diunggah: {$name}";
        } else {
            $lines[] = $eventName === 'evidence.deleted' ? 'Berkas bukti dukung dihapus.' : 'Berkas bukti dukung diunggah.';
        }
        if (! empty($after['description'])) {
            $lines[] = 'Keterangan: '.Str::limit($after['description'], 110);
        }

        return $lines;
    }

    private function formatDiscussion(string $eventName, array $before, array $after): array
    {
        if ($eventName === 'output.discussion_deleted') {
            $lines = [];
            if (! empty($before['message'])) {
                $lines[] = 'Pesan: '.Str::limit($before['message'], 100);
            }
            if (! empty($before['original_name'])) {
                $lines[] = "Lampiran: {$before['original_name']}";
            }

            return $lines ?: ['Komentar diskusi dihapus.'];
        }

        return [(! empty($after['has_document'])) ? 'Komentar diskusi disertai lampiran dokumen.' : 'Komentar diskusi dikirim.'];
    }

    private function formatGeneric(array $before, array $after, array $lookups): array
    {
        $lines = [];
        $keys = array_unique(array_merge(array_keys($before), array_keys($after)));
        foreach ($keys as $key) {
            if (in_array($key, self::IGNORED_KEYS, true)) {
                continue;
            }
            $b = $before[$key] ?? null;
            $a = $after[$key] ?? null;
            if ($b === $a && $b !== null) {
                continue;
            }
            $label = str_replace('_', ' ', ucfirst((string) $key));
            if ($key === 'institution_id') {
                $label = 'Instansi';
                $b = $b ? ($lookups['institutions']->get((int) $b)?->name ?? "#{$b}") : null;
                $a = $a ? ($lookups['institutions']->get((int) $a)?->name ?? "#{$a}") : null;
            }
            $bText = is_bool($b) ? ($b ? 'Ya' : 'Tidak') : (is_scalar($b) ? (string) $b : null);
            $aText = is_bool($a) ? ($a ? 'Ya' : 'Tidak') : (is_scalar($a) ? (string) $a : null);
            if ($bText !== null && $aText !== null) {
                $lines[] = "{$label}: {$bText} → {$aText}";
            } elseif ($aText !== null) {
                $lines[] = "{$label}: {$aText}";
            } elseif ($bText !== null) {
                $lines[] = "{$label} sebelumnya: {$bText}";
            }
        }

        return $lines ?: ['—'];
    }

    private function formatDate(?string $value, string $format): string
    {
        if (! $value) {
            return '—';
        }
        try {
            return Carbon::parse($value)->translatedFormat($format);
        } catch (\Throwable) {
            return $value;
        }
    }
}
