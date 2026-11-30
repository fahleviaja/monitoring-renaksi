<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Institution;
use App\Models\Output;
use App\Models\Program;
use App\Models\ReportingPeriod;
use App\Models\Strategy;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InformationController extends Controller
{
    public function __invoke(): View
    {
        $openPeriods = ReportingPeriod::query()
            ->where('status', 'open')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $allPeriods = ReportingPeriod::query()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->limit(12)
            ->get();

        $masterSummary = [
            'strategies' => Strategy::query()->count(),
            'programs' => Program::query()->count(),
            'activities' => Activity::query()->count(),
            'outputs' => Output::query()->count(),
            'institutions' => Institution::query()->count(),
        ];

        $hasPerpresPdf = is_file(base_path('bahan/perpres-41-2026.pdf'));

        return view('informasi', compact('openPeriods', 'allPeriods', 'masterSummary', 'hasPerpresPdf'));
    }

    public function downloadPerpres(): BinaryFileResponse
    {
        $path = base_path('bahan/perpres-41-2026.pdf');
        abort_unless(is_file($path), 404, 'Dokumen PDF Perpres tidak tersedia di server.');

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Perpres-41-2026.pdf"',
        ]);
    }
}
