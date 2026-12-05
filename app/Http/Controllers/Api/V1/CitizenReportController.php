<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexCitizenReportsRequest;
use App\Http\Resources\CitizenReportResource;
use App\Models\CitizenReport;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CitizenReportController extends Controller
{
    /**
     * Ambil daftar laporan kondisi lapangan warga yang telah terverifikasi.
     */
    public function index(IndexCitizenReportsRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $reports = CitizenReport::query()
            ->verified()
            ->with('user:id,name')
            ->when(! empty($validated['category']), fn ($query) => $query->where('category', $validated['category']))
            ->when(! empty($validated['severity']), fn ($query) => $query->where('severity', $validated['severity']))
            ->orderByDesc('verified_at')
            ->orderByDesc('created_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

        return CitizenReportResource::collection($reports);
    }
}
