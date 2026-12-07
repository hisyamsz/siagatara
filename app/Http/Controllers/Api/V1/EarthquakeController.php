<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SyncSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexEarthquakesRequest;
use App\Http\Resources\EarthquakeResource;
use App\Models\Earthquake;
use App\Services\BmkgSyncService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Gempa Bumi')]
class EarthquakeController extends Controller
{
    public function __construct(private readonly BmkgSyncService $syncService) {}

    /**
     * Ambil daftar arsip gempa bumi BMKG dengan filter dan paginasi.
     */
    public function index(IndexEarthquakesRequest $request): AnonymousResourceCollection
    {
        $this->syncService->ensureFreshEarthquakes();

        $validated = $request->validated();
        $minMagnitude = isset($validated['min_magnitude']) ? (float) $validated['min_magnitude'] : null;

        $earthquakes = Earthquake::query()
            ->filter($minMagnitude, $request->sourceTypeEnum(), $validated['search'] ?? null)
            ->orderByDesc('occurred_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

        $lastSyncedAt = $this->syncService->latestSuccessfulSyncAt(SyncSource::BmkgGempa);

        return EarthquakeResource::collection($earthquakes)->additional([
            'meta' => [
                'last_synced_at' => $lastSyncedAt?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Ambil detail satu kejadian gempa beserta laporan warga terverifikasi yang tertaut.
     */
    public function show(int $id): EarthquakeResource
    {
        $earthquake = Earthquake::with([
            'citizenReports' => fn ($query) => $query
                ->verified()
                ->with('user:id,name')
                ->latest(),
        ])->findOrFail($id);

        return new EarthquakeResource($earthquake);
    }
}
