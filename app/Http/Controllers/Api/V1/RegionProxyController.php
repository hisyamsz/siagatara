<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ExternalFetchStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexRegionsRequest;
use App\Services\RegionProxyService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

#[Group('Cuaca & Wilayah')]
class RegionProxyController extends Controller
{
    public function __construct(private readonly RegionProxyService $regionProxyService) {}

    /**
     * Ambil daftar wilayah administratif Indonesia (proksi wilayah.id cache 24 jam).
     */
    public function index(IndexRegionsRequest $request, string $level): JsonResponse
    {
        $parent = (string) ($request->validated('parent') ?? '');
        $result = $this->regionProxyService->fetchRegions($level, $parent);

        return match ($result['status']) {
            ExternalFetchStatus::Ok => response()->json(['data' => $result['data']]),
            ExternalFetchStatus::Stale => response()->json([
                'data' => $result['data'],
                'meta' => ['is_stale' => true],
            ]),
            ExternalFetchStatus::NotFound => response()->json([
                'message' => 'Kode wilayah induk tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND),
            ExternalFetchStatus::Unavailable => response()->json([
                'message' => 'Layanan data wilayah sedang tidak dapat dihubungi. Silakan coba beberapa saat lagi.',
            ], Response::HTTP_SERVICE_UNAVAILABLE),
        };
    }
}
