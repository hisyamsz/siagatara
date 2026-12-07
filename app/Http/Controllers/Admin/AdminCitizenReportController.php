<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportCitizenReportsRequest;
use App\Http\Requests\Admin\ModerateCitizenReportRequest;
use App\Models\CitizenReport;
use App\Services\CitizenReportCsvExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCitizenReportController extends Controller
{
    public function index(Request $request): View
    {
        $requestedStatus = (string) $request->query('status', ReportStatus::Pending->value);
        $activeStatus = ReportStatus::tryFrom($requestedStatus) ?? ReportStatus::Pending;

        $countsRaw = CitizenReport::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach (ReportStatus::cases() as $statusCase) {
            $statusCounts[$statusCase->value] = (int) ($countsRaw[$statusCase->value] ?? 0);
        }

        $reports = CitizenReport::query()
            ->with(['user', 'earthquake', 'weatherAlert', 'verifier'])
            ->where('status', $activeStatus->value)
            ->latest('id')
            ->get();

        $selectedId = $request->integer('report');
        $selectedReport = $selectedId > 0
            ? $reports->firstWhere('id', $selectedId)
            : null;

        if ($selectedReport === null) {
            $selectedReport = $reports->first();
        }

        return view('pages.admin.reports.index', [
            'activeStatus' => $activeStatus,
            'statusCases' => ReportStatus::cases(),
            'statusCounts' => $statusCounts,
            'reports' => $reports,
            'selectedReport' => $selectedReport,
        ]);
    }

    public function moderate(ModerateCitizenReportRequest $request, CitizenReport $citizenReport): RedirectResponse
    {
        $validated = $request->validated();
        $nextStatus = ReportStatus::from($validated['status']);
        $adminNote = trim((string) ($validated['admin_note'] ?? ''));

        $citizenReport->update([
            'status' => $nextStatus,
            'admin_note' => $adminNote !== '' ? $adminNote : null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $labelMap = [
            ReportStatus::Verified->value => 'Laporan berhasil diverifikasi dan dipublikasikan ke portal.',
            ReportStatus::Rejected->value => 'Laporan telah ditolak dengan catatan moderator.',
            ReportStatus::Resolved->value => 'Laporan telah ditandai selesai.',
        ];

        return redirect()
            ->route('admin.reports.index', [
                'status' => $nextStatus->value,
                'report' => $citizenReport->id,
            ])
            ->with('status', $labelMap[$nextStatus->value] ?? 'Status laporan berhasil diperbarui.');
    }

    public function exportCsv(
        ExportCitizenReportsRequest $request,
        CitizenReportCsvExporter $exporter,
    ): StreamedResponse {
        return $exporter->stream(
            $request->statusFilter(),
            $request->categoryFilter(),
        );
    }
}
