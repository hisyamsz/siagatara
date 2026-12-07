<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexCitizenReportsRequest;
use App\Http\Requests\Api\V1\StoreCitizenReportRequest;
use App\Http\Resources\CitizenReportResource;
use App\Models\CitizenReport;
use App\Services\CitizenReportRateLimiter;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

#[Group('Laporan Warga')]
class CitizenReportController extends Controller
{
    public function __construct(
        private readonly CitizenReportRateLimiter $rateLimiter,
    ) {}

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

    /**
     * Kirim laporan kondisi lapangan warga baru (berstatus menunggu verifikasi).
     */
    public function store(StoreCitizenReportRequest $request): JsonResponse
    {
        $user = $request->user();

        // Rate limit checked strictly AFTER validation succeeds so invalid 422 payloads never consume quota.
        $this->rateLimiter->hitOrFail($user);

        $validated = $request->validated();

        $report = CitizenReport::query()->create([
            'user_id' => $user->id,
            'earthquake_id' => $validated['earthquake_id'] ?? null,
            'weather_alert_id' => $validated['weather_alert_id'] ?? null,
            'category' => $validated['category'],
            'severity' => $validated['severity'],
            'location_name' => trim((string) $validated['location_name']),
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'description' => trim((string) $validated['description']),
            'status' => ReportStatus::Pending,
        ]);

        $report->load('user:id,name');

        return (new CitizenReportResource($report))
            ->additional([
                'message' => 'Laporan kondisi Anda berhasil dikirim dengan status Menunggu Verifikasi.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
