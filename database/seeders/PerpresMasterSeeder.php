<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Institution;
use App\Models\Output;
use App\Models\Program;
use App\Models\ProgramTarget;
use App\Models\Strategy;
use App\Models\SubStrategy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PerpresMasterSeeder extends Seeder
{
    private const STRATEGIES = [
        1 => ['Penguatan Infrastruktur Konektivitas, Layanan Backbone, dan Sarana Penunjang Logistik', 1],
        2 => ['Penguatan Integrasi Dan Digitalisasi Layanan Logistik', 168],
        3 => ['Peningkatan Daya Saing Sumber Daya Manusia dan Penyedia Jasa Logistik', 228],
    ];

    public function run(): void
    {
        $path = database_path('seeders/data/perpres-41-2026-extraction.json');
        $document = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($document): void {
            $strategyIds = [];
            foreach (self::STRATEGIES as $number => [$name, $page]) {
                $strategy = Strategy::updateOrCreate(
                    ['official_number' => $number],
                    ['name' => $name, 'source_page' => $page],
                );
                $strategyIds[$number] = $strategy->id;
            }

            $subStrategyIds = [];
            foreach (array_unique(array_filter(array_column($document['activities'], 'sub_strategy'))) as $name) {
                $strategyNumber = 2;
                $page = $name === 'Penguatan Ekosistem Logistik Nasional' ? 168 : 216;
                $subStrategy = SubStrategy::firstOrCreate(
                    ['strategy_id' => $strategyIds[$strategyNumber], 'name' => $name],
                    ['source_page' => $page],
                );
                $subStrategyIds[$name] = $subStrategy->id;
            }

            $programIds = [];
            $targetIds = [];
            $activityIds = [];
            foreach ($document['activities'] as $row) {
                $strategyId = $strategyIds[$row['strategy']];
                $subStrategyId = $row['sub_strategy'] === null
                    ? null
                    : $subStrategyIds[$row['sub_strategy']];
                $programName = trim($row['program_name']);
                $programKey = implode('|', [$row['strategy'], $row['sub_strategy'] ?? '', $programName]);

                if (! isset($programIds[$programKey])) {
                    $program = Program::firstOrCreate(
                        [
                            'strategy_id' => $strategyId,
                            'sub_strategy_id' => $subStrategyId,
                            'name' => $programName,
                        ],
                        ['source_page' => $row['source_page']],
                    );
                    $programIds[$programKey] = $program->id;
                }

                $targetName = trim($row['sasaran_program_name']);
                $targetKey = $programKey.'|'.$targetName;
                if (! isset($targetIds[$targetKey])) {
                    preg_match('/^\s*(\d+(?:\.\d+)*)\s+/', $targetName, $matches);
                    $target = ProgramTarget::firstOrCreate(
                        ['program_id' => $programIds[$programKey], 'name' => $targetName],
                        [
                            'official_code' => $matches[1] ?? null,
                            'source_page' => $row['source_page'],
                        ],
                    );
                    $targetIds[$targetKey] = $target->id;
                }

                $activityKey = implode('|', [$row['strategy'], $row['sub_strategy'] ?? '', $row['code']]);
                if (! isset($activityIds[$activityKey])) {
                    $activity = Activity::firstOrCreate(
                        [
                            'program_id' => $programIds[$programKey],
                            'official_code' => $row['code'],
                        ],
                        [
                            'program_target_id' => $targetIds[$targetKey],
                            'name' => trim($row['cells']['kegiatan']),
                            'source_page' => $row['source_page'],
                        ],
                    );
                    $activityIds[$activityKey] = $activity->id;
                }
            }

            foreach ($document['outputs'] as $row) {
                $sourceActivityCode = $row['activity_code'];
                $activityCode = $this->correctedActivityCode($row);
                $activityKey = implode('|', [$row['strategy'], $row['sub_strategy'] ?? '', $activityCode]);

                if (! isset($activityIds[$activityKey])) {
                    throw new \RuntimeException(
                        "Keluaran pada halaman {$row['source_page']} tidak memiliki Kegiatan induk ({$activityCode})."
                    );
                }

                $output = Output::updateOrCreate(
                    ['extraction_key' => hash('sha256', implode('|', [
                        $row['strategy'],
                        $row['sub_strategy'] ?? '',
                        $activityCode,
                        $row['source_page'],
                        $row['cells']['keluaran'],
                    ]))],
                    [
                        'activity_id' => $activityIds[$activityKey],
                        'name' => trim($row['cells']['keluaran']),
                        'target_completion' => $row['cells']['target_waktu'] ?? null,
                        'institution_source_text' => $row['institution_source_text'] ?? null,
                        'extraction_activity_code' => $sourceActivityCode,
                        'extraction_note' => $activityCode === $sourceActivityCode
                            ? null
                            : "Kode hasil ekstraksi {$sourceActivityCode} dikoreksi menjadi {$activityCode} setelah dicocokkan dengan tabel PDF halaman {$row['source_page']}.",
                        'source_page' => $row['source_page'],
                    ],
                );

                $this->syncInstitutionLinks($output, $row, 'responsible_institutions', 'responsible');
                $this->syncInstitutionLinks($output, $row, 'related_institutions', 'related');
            }
        });
    }

    private function correctedActivityCode(array $row): string
    {
        if (
            $row['strategy'] === 2
            && $row['source_page'] === 216
            && $row['activity_code'] === '4.1.6'
        ) {
            return '1.1.1';
        }

        return $row['activity_code'];
    }

    private function syncInstitutionLinks(Output $output, array $row, string $field, string $role): void
    {
        foreach (array_unique($row[$field] ?? []) as $name) {
            $institution = Institution::firstOrCreate(['name' => trim($name)]);
            $exists = DB::table('output_institutions')
                ->where('output_id', $output->id)
                ->where('institution_id', $institution->id)
                ->where('role', $role)
                ->exists();

            if (! $exists) {
                DB::table('output_institutions')->insert([
                    'output_id' => $output->id,
                    'institution_id' => $institution->id,
                    'role' => $role,
                    'source_text' => $row['institution_source_text'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
