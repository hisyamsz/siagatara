<?php

namespace App\Http\Controllers\Public;

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\CitizenReportFilterRequest;
use App\Models\CitizenReport;
use Illuminate\View\View;

class CitizenReportController extends Controller
{
    public function __invoke(CitizenReportFilterRequest $request): View
    {
        $validated = $request->validated();
        $category = isset($validated['category']) && $validated['category'] !== ''
            ? ReportCategory::from($validated['category'])
            : null;
        $severity = isset($validated['severity']) && $validated['severity'] !== ''
            ? ReportSeverity::from($validated['severity'])
            : null;

        $query = CitizenReport::query()
            ->verified()
            ->with([
                'user:id,name',
                'earthquake:id,magnitude,region',
                'weatherAlert:id,title,province',
            ]);

        if ($category !== null) {
            $query->where('category', $category->value);
        }

        if ($severity !== null) {
            $query->where('severity', $severity->value);
        }

        $reports = $query->orderByDesc('verified_at')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('pages.public.reports.index', [
            'reports' => $reports,
            'categories' => ReportCategory::cases(),
            'severities' => ReportSeverity::cases(),
            'selectedCategory' => $category?->value ?? '',
            'selectedSeverity' => $severity?->value ?? '',
        ]);
    }
}
