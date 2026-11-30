<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ResponsibleInstitutionAccountProvisioner
{
    private const OPERATOR_EMAIL_DOMAINS = [
        'Badan Nasional Penanggulangan Bencana' => 'bnpb.go.id',
        'Badan Nasional Sertifikasi Profesi' => 'bnsp.go.id',
        'Badan Pengaturan Badan Usaha Milik Negara' => 'bpbumn.go.id',
        'Badan Penyelenggara Jaminan Produk Halal' => 'bpjph.go.id',
        'Badan Pusat Statistik' => 'bps.go.id',
        'Badan Siber dan Sandi Negara' => 'bssn.go.id',
        'Kementerian Dalam Negeri' => 'kemendagri.go.id',
        'Kementerian Ketenagakerjaan' => 'kemnaker.go.id',
        'Kementerian Keuangan' => 'kemenkeu.go.id',
        'Kementerian Komunikasi dan Digital' => 'komdigi.go.id',
        'Kementerian Koordinator Bidang Infrastruktur dan Pembangunan Kewilayahan' => 'kemenkoinfra.go.id',
        'Kementerian Koordinator Bidang Pangan' => 'kemenkopangan.go.id',
        'Kementerian Koordinator Bidang Pembangunan Manusia dan Kebudayaan' => 'kemenkopmk.go.id',
        'Kementerian Koordinator Bidang Perekonomian' => 'kemenko.go.id',
        'Kementerian Pekerjaan Umum' => 'pu.go.id',
        'Kementerian Pendidikan Dasar dan Menengah' => 'kemendikdasmen.go.id',
        'Kementerian Perdagangan' => 'kemendag.go.id',
        'Kementerian Perhubungan' => 'kemenhub.go.id',
        'Kementerian Perindustrian' => 'kemenperin.go.id',
        'Kepolisian Negara' => 'polri.go.id',
    ];

    public function sync(?User $actor = null): array
    {
        return DB::transaction(function () use ($actor): array {
            $institutionIds = DB::table('output_institutions')
                ->where('role', 'responsible')
                ->distinct()
                ->orderBy('institution_id')
                ->pluck('institution_id');
            $institutions = Institution::query()
                ->whereIn('id', $institutionIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $operatorsByInstitution = User::query()
                ->where('role', 'operator')
                ->whereIn('institution_id', $institutionIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->groupBy('institution_id');
            $loginIds = [];
            $primaryOperators = [];

            foreach ($institutions as $institution) {
                $operators = $operatorsByInstitution->get($institution->id, collect());
                if ($operators->count() > 1) {
                    throw new RuntimeException(
                        "Lebih dari satu akun operator ditemukan untuk {$institution->name}; tidak ada akun yang diubah."
                    );
                }
                $operator = $operators->first();
                $loginId = $this->loginIdFor($institution);

                if (isset($loginIds[$loginId])) {
                    throw new RuntimeException("Login ID operator ganda terpetakan ke lebih dari satu K/L: {$loginId}.");
                }

                $loginIds[$loginId] = $institution->id;
                $primaryOperators[$institution->id] = $operator;
                $loginOwner = User::query()->where('email', $loginId)->lockForUpdate()->first();
                if ($loginOwner && (! $operator || $loginOwner->id !== $operator->id)) {
                    throw new RuntimeException("Login ID {$loginId} sudah dimiliki akun lain; tidak ada akun yang diubah.");
                }
            }

            $created = [];
            $loginIdsUpdated = 0;
            foreach ($institutions as $institution) {
                $operators = $operatorsByInstitution->get($institution->id, collect());
                $operator = $primaryOperators[$institution->id];
                $loginId = $this->loginIdFor($institution);
                $beforeEmail = $operator?->email;
                $emailChanged = $operator !== null && $operator->email !== $loginId;

                if (! $operator) {
                    $initialPassword = Str::random(48);
                    $operator = User::create([
                        'name' => "Operator {$institution->name}",
                        'email' => $loginId,
                        'password' => $initialPassword,
                        'role' => 'operator',
                        'institution_id' => $institution->id,
                        'is_active' => true,
                        'credentials_ready' => false,
                        'must_change_password' => true,
                        'initial_credentials_issued' => false,
                    ]);
                    $event = 'user.operator_created_from_responsibility';
                    $created[] = (int) $institution->id;
                } elseif (! $operator->initial_credentials_issued) {
                    $operator->update(['email' => $loginId]);
                    $event = 'user.operator_login_normalized';
                } else {
                    $operator->update(['email' => $loginId]);
                    $event = $emailChanged
                        ? 'user.operator_login_normalized'
                        : 'user.operator_account_checked';
                }

                if ($emailChanged) {
                    $loginIdsUpdated++;
                }

                AuditEvent::create([
                    'user_id' => $actor?->id,
                    'event' => $event,
                    'subject_type' => User::class,
                    'subject_id' => $operator->id,
                    'before' => $beforeEmail === null ? null : ['email' => $beforeEmail],
                    'after' => [
                        'institution_id' => $operator->institution_id,
                        'email' => $operator->email,
                        'is_active' => $operator->is_active,
                    ],
                ]);
            }

            return [
                'created' => $created,
                'existing' => $institutions->count() - count($created),
                'login_ids_updated' => $loginIdsUpdated,
            ];
        });
    }

    public function loginIdFor(Institution $institution): string
    {
        $domain = self::OPERATOR_EMAIL_DOMAINS[$institution->name] ?? null;
        if (! $domain) {
            throw new RuntimeException("Belum ada pola login operator untuk instansi {$institution->name}.");
        }

        return "operator@{$domain}";
    }

}
