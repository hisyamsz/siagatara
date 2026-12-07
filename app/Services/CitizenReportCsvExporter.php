<?php

namespace App\Services;

use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use App\Models\CitizenReport;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CitizenReportCsvExporter
{
    private const HEADERS = [
        'ID',
        'Waktu Lapor (WIB)',
        'Kategori',
        'Keparahan',
        'Status',
        'Lokasi Lapangan',
        'Latitude',
        'Longitude',
        'Deskripsi',
        'Pelapor',
        'Email Pelapor',
        'Tautan BMKG',
        'Catatan Admin',
        'Diverifikasi Oleh',
        'Waktu Moderasi (WIB)',
    ];

    /**
     * Stream matching Citizen Reports as an Excel-safe UTF-8 BOM CSV download.
     */
    public function stream(?ReportStatus $status = null, ?ReportCategory $category = null): StreamedResponse
    {
        $filename = sprintf(
            'siagatara-laporan-warga-%s.csv',
            now('Asia/Jakarta')->format('Ymd-Hi'),
        );

        $query = CitizenReport::query()
            ->with(['user', 'verifier', 'earthquake', 'weatherAlert'])
            ->when($status !== null, fn (Builder $builder) => $builder->where('status', $status->value))
            ->when($category !== null, fn (Builder $builder) => $builder->where('category', $category->value))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM ensures Microsoft Excel renders Indonesian characters cleanly.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADERS);

            $query->chunk(200, function ($reports) use ($handle): void {
                foreach ($reports as $report) {
                    fputcsv($handle, $this->formatRow($report));
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return list<int|string>
     */
    private function formatRow(CitizenReport $report): array
    {
        return [
            $report->id,
            $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? '',
            $this->sanitizeCell($report->category->label()),
            $this->sanitizeCell($report->severity->label()),
            $this->sanitizeCell($report->status->label()),
            $this->sanitizeCell($report->location_name),
            $report->latitude !== null ? number_format($report->latitude, 6, '.', '') : '',
            $report->longitude !== null ? number_format($report->longitude, 6, '.', '') : '',
            $this->sanitizeCell($report->description),
            $this->sanitizeCell($report->user?->name ?? ''),
            $this->sanitizeCell($report->user?->email ?? ''),
            $this->sanitizeCell($this->formatBmkgLink($report)),
            $this->sanitizeCell($report->admin_note ?? ''),
            $this->sanitizeCell($report->verifier?->name ?? ''),
            $report->verified_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? '',
        ];
    }

    private function formatBmkgLink(CitizenReport $report): string
    {
        if ($report->earthquake !== null) {
            return sprintf('Gempa M%.1f - %s', $report->earthquake->magnitude, $report->earthquake->region);
        }

        if ($report->weatherAlert !== null) {
            return sprintf('Peringatan Dini - %s', $report->weatherAlert->title);
        }

        return '';
    }

    /**
     * Neutralize spreadsheet formula injection payloads on exported string cells.
     */
    private function sanitizeCell(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (strpbrk($value[0], "=+-@\t\r") !== false) {
            return "'".$value;
        }

        return $value;
    }
}
