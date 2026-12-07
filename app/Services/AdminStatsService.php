<?php

namespace App\Services;

use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\WeatherAlert;
use Illuminate\Support\Carbon;

class AdminStatsService
{
    private const WIB_TIMEZONE = 'Asia/Jakarta';

    public function __construct(private readonly SyncLogAuditService $syncLogAuditService) {}

    /** @var array<string, string> */
    private const INDONESIAN_SHORT_MONTHS = [
        '01' => 'Jan',
        '02' => 'Feb',
        '03' => 'Mar',
        '04' => 'Apr',
        '05' => 'Mei',
        '06' => 'Jun',
        '07' => 'Jul',
        '08' => 'Agu',
        '09' => 'Sep',
        '10' => 'Okt',
        '11' => 'Nov',
        '12' => 'Des',
    ];

    /**
     * @return array{
     *     kpis: array<string, int|float>,
     *     charts: array{
     *         magnitude_distribution: list<array{label: string, count: int}>,
     *         reports_by_category: list<array{key: string, label: string, count: int, percentage: float}>,
     *         reports_by_status: list<array{key: string, label: string, count: int, percentage: float}>,
     *         daily_trend: array{
     *             days: int,
     *             series: list<array{
     *                 date: string,
     *                 label: string,
     *                 earthquakes_count: int,
     *                 reports_count: int,
     *                 verified_reports_count: int
     *             }>
     *         }
     *     }
     * }
     */
    public function getSummary(int $days = 14): array
    {
        return [
            'kpis' => $this->getKpis(),
            'charts' => $this->getCharts($days),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    public function getKpis(): array
    {
        return array_merge(
            $this->getEarthquakeKpis(),
            $this->getNowcastKpis(),
            $this->getReportKpis(),
            $this->getSyncKpis()
        );
    }

    /**
     * @return array{total_earthquakes: int, earthquakes_last_24h: int}
     */
    private function getEarthquakeKpis(): array
    {
        return [
            'total_earthquakes' => Earthquake::query()->count(),
            'earthquakes_last_24h' => Earthquake::query()
                ->where('occurred_at', '>=', now()->subHours(24))
                ->count(),
        ];
    }

    /**
     * @return array{active_nowcast_alerts: int, active_nowcast_provinces: int}
     */
    private function getNowcastKpis(): array
    {
        return [
            'active_nowcast_alerts' => WeatherAlert::query()->active()->count(),
            'active_nowcast_provinces' => WeatherAlert::query()
                ->active()
                ->distinct('province')
                ->count('province'),
        ];
    }

    /**
     * @return array{
     *     reports_pending: int,
     *     reports_verified: int,
     *     reports_rejected: int,
     *     reports_resolved: int,
     *     reports_total: int
     * }
     */
    private function getReportKpis(): array
    {
        $counts = $this->getReportStatusCounts();
        $pending = $counts[ReportStatus::Pending->value] ?? 0;
        $verified = $counts[ReportStatus::Verified->value] ?? 0;
        $rejected = $counts[ReportStatus::Rejected->value] ?? 0;
        $resolved = $counts[ReportStatus::Resolved->value] ?? 0;

        return [
            'reports_pending' => $pending,
            'reports_verified' => $verified,
            'reports_rejected' => $rejected,
            'reports_resolved' => $resolved,
            'reports_total' => $pending + $verified + $rejected + $resolved,
        ];
    }

    /**
     * @return array{
     *     sync_total_count: int,
     *     sync_success_count: int,
     *     sync_failed_count: int,
     *     sync_success_rate: float
     * }
     */
    private function getSyncKpis(): array
    {
        $summary = $this->syncLogAuditService->getSummaryMetrics();

        return [
            'sync_total_count' => $summary['total_count'],
            'sync_success_count' => $summary['success_count'],
            'sync_failed_count' => $summary['failed_count'],
            'sync_success_rate' => $summary['success_rate'],
        ];
    }

    /**
     * @return array{
     *     magnitude_distribution: list<array{label: string, count: int}>,
     *     reports_by_category: list<array{key: string, label: string, count: int, percentage: float}>,
     *     reports_by_status: list<array{key: string, label: string, count: int, percentage: float}>,
     *     daily_trend: array{
     *         days: int,
     *         series: list<array{
     *             date: string,
     *             label: string,
     *             earthquakes_count: int,
     *             reports_count: int,
     *             verified_reports_count: int
     *         }>
     *     }
     * }
     */
    public function getCharts(int $days = 14): array
    {
        return [
            'magnitude_distribution' => $this->getMagnitudeDistribution(),
            'reports_by_category' => $this->getReportsByCategory(),
            'reports_by_status' => $this->getReportsByStatus(),
            'daily_trend' => $this->getDailyTrend($days),
        ];
    }

    /**
     * @return list<array{label: string, count: int}>
     */
    private function getMagnitudeDistribution(): array
    {
        return [
            [
                'label' => '< 4.0',
                'count' => Earthquake::query()->where('magnitude', '<', 4.0)->count(),
            ],
            [
                'label' => '4.0–4.9',
                'count' => Earthquake::query()->where('magnitude', '>=', 4.0)->where('magnitude', '<', 5.0)->count(),
            ],
            [
                'label' => '5.0–5.9',
                'count' => Earthquake::query()->where('magnitude', '>=', 5.0)->where('magnitude', '<', 6.0)->count(),
            ],
            [
                'label' => '≥ 6.0',
                'count' => Earthquake::query()->where('magnitude', '>=', 6.0)->count(),
            ],
        ];
    }

    /**
     * @return list<array{key: string, label: string, count: int, percentage: float}>
     */
    private function getReportsByCategory(): array
    {
        $counts = CitizenReport::query()
            ->selectRaw('category, COUNT(*) as aggregate_count')
            ->groupBy('category')
            ->pluck('aggregate_count', 'category')
            ->all();

        return $this->buildEnumDistribution(ReportCategory::cases(), $counts);
    }

    /**
     * @return list<array{key: string, label: string, count: int, percentage: float}>
     */
    private function getReportsByStatus(): array
    {
        return $this->buildEnumDistribution(ReportStatus::cases(), $this->getReportStatusCounts());
    }

    /**
     * @param  array<int, ReportCategory|ReportStatus>  $cases
     * @param  array<string, int|string>  $counts
     * @return list<array{key: string, label: string, count: int, percentage: float}>
     */
    private function buildEnumDistribution(array $cases, array $counts): array
    {
        $total = (int) array_sum($counts);
        $items = [];

        foreach ($cases as $case) {
            $count = (int) ($counts[$case->value] ?? 0);
            $items[] = [
                'key' => $case->value,
                'label' => $case->label(),
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        }

        return $items;
    }

    /**
     * @return array{
     *     days: int,
     *     series: list<array{
     *         date: string,
     *         label: string,
     *         earthquakes_count: int,
     *         reports_count: int,
     *         verified_reports_count: int
     *     }>
     * }
     */
    private function getDailyTrend(int $days): array
    {
        $todayWib = Carbon::now(self::WIB_TIMEZONE)->startOfDay();
        $startWib = $todayWib->copy()->subDays($days - 1);
        $queryStart = $startWib->copy()->setTimezone(config('app.timezone'));
        $queryEnd = $todayWib->copy()->endOfDay()->setTimezone(config('app.timezone'));

        // Fetch bounded records and group in PHP by WIB date so SQLite :memory: and MySQL/TiDB behave identically.
        $earthquakesByDate = $this->countEarthquakesByWibDate($queryStart, $queryEnd);
        [$reportsByDate, $verifiedReportsByDate] = $this->countReportsByWibDate($queryStart, $queryEnd);

        $series = [];
        for ($offset = 0; $offset < $days; $offset++) {
            $cursor = $startWib->copy()->addDays($offset);
            $dateKey = $cursor->format('Y-m-d');

            $series[] = [
                'date' => $dateKey,
                'label' => $this->formatIndonesianShortDate($cursor),
                'earthquakes_count' => $earthquakesByDate[$dateKey] ?? 0,
                'reports_count' => $reportsByDate[$dateKey] ?? 0,
                'verified_reports_count' => $verifiedReportsByDate[$dateKey] ?? 0,
            ];
        }

        return [
            'days' => $days,
            'series' => $series,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function countEarthquakesByWibDate(Carbon $queryStart, Carbon $queryEnd): array
    {
        $counts = [];

        Earthquake::query()
            ->whereBetween('occurred_at', [$queryStart, $queryEnd])
            ->get(['occurred_at'])
            ->each(function (Earthquake $earthquake) use (&$counts): void {
                if ($earthquake->occurred_at === null) {
                    return;
                }
                $dateKey = $earthquake->occurred_at->copy()->setTimezone(self::WIB_TIMEZONE)->format('Y-m-d');
                $counts[$dateKey] = ($counts[$dateKey] ?? 0) + 1;
            });

        return $counts;
    }

    /**
     * @return array{0: array<string, int>, 1: array<string, int>}
     */
    private function countReportsByWibDate(Carbon $queryStart, Carbon $queryEnd): array
    {
        $reportsByDate = [];
        $verifiedByDate = [];

        CitizenReport::query()
            ->whereBetween('created_at', [$queryStart, $queryEnd])
            ->get(['created_at', 'status'])
            ->each(function (CitizenReport $report) use (&$reportsByDate, &$verifiedByDate): void {
                if ($report->created_at === null) {
                    return;
                }
                $dateKey = $report->created_at->copy()->setTimezone(self::WIB_TIMEZONE)->format('Y-m-d');
                $reportsByDate[$dateKey] = ($reportsByDate[$dateKey] ?? 0) + 1;

                if ($report->status === ReportStatus::Verified) {
                    $verifiedByDate[$dateKey] = ($verifiedByDate[$dateKey] ?? 0) + 1;
                }
            });

        return [$reportsByDate, $verifiedByDate];
    }

    /**
     * @return array<string, int>
     */
    private function getReportStatusCounts(): array
    {
        return CitizenReport::query()
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();
    }

    private function formatIndonesianShortDate(Carbon $date): string
    {
        $month = self::INDONESIAN_SHORT_MONTHS[$date->format('m')] ?? $date->format('M');

        return $date->format('d').' '.$month;
    }
}
