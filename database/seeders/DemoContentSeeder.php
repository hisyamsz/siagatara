<?php

namespace Database\Seeders;

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Models\CitizenReport;
use App\Models\User;
use App\Models\WatchedLocation;
use Illuminate\Database\Seeder;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $citizenUser = User::where('email', 'warga@siagatara.id')->first();
        $admin = User::where('email', 'admin@siagatara.id')->first();

        if (! $citizenUser || ! $admin) {
            return;
        }

        $watchedLocations = [
            [
                'label' => 'Rumah Kemayoran',
                'adm4_code' => '31.71.03.1001',
                'province' => 'DKI Jakarta',
                'regency' => 'Kota Adm. Jakarta Pusat',
                'district' => 'Kemayoran',
                'village' => 'Kemayoran',
                'latitude' => -6.1647215,
                'longitude' => 106.8453838,
            ],
            [
                'label' => 'Kampus Bandung',
                'adm4_code' => '32.73.09.1001',
                'province' => 'Jawa Barat',
                'regency' => 'Kota Bandung',
                'district' => 'Bandung Wetan',
                'village' => 'Cihapit',
                'latitude' => -6.9082700,
                'longitude' => 107.6269708,
            ],
            [
                'label' => 'Kantor Padang',
                'adm4_code' => '13.71.01.1001',
                'province' => 'Sumatera Barat',
                'regency' => 'Kota Padang',
                'district' => 'Padang Selatan',
                'village' => 'Belakang Pondok',
                'latitude' => -0.9556524,
                'longitude' => 100.3624567,
            ],
        ];

        foreach ($watchedLocations as $location) {
            WatchedLocation::updateOrCreate(
                ['user_id' => $citizenUser->id, 'adm4_code' => $location['adm4_code']],
                $location
            );
        }

        $reports = [
            [
                'category' => ReportCategory::Banjir,
                'severity' => ReportSeverity::Tinggi,
                'location_name' => 'Jl. Letjen Suprapto, Kemayoran, Jakarta Pusat',
                'latitude' => -6.1695000,
                'longitude' => 106.8542000,
                'description' => 'Genangan air setinggi 45 cm di jalur lambat setelah hujan lebat sejak sore hari. Lalu lintas tersendat.',
                'status' => ReportStatus::Verified,
                'verified_by' => $admin->id,
                'admin_note' => 'Laporan terkonfirmasi sesuai pantauan kondisi drainase Kemayoran.',
                'verified_at' => now()->subHours(4),
            ],
            [
                'category' => ReportCategory::AnginKencang,
                'severity' => ReportSeverity::Sedang,
                'location_name' => 'Jl. Diponegoro, Cihapit, Kota Bandung',
                'latitude' => -6.9022000,
                'longitude' => 107.6188000,
                'description' => 'Angin kencang menumbangkan satu dahan pohon di bahu jalan dan menyebabkan kabel penerangan bergoyang kuat.',
                'status' => ReportStatus::Verified,
                'verified_by' => $admin->id,
                'admin_note' => 'Diteruskan ke petugas lapangan untuk pemangkasan dahan.',
                'verified_at' => now()->subHours(8),
            ],
            [
                'category' => ReportCategory::Gempa,
                'severity' => ReportSeverity::Sedang,
                'location_name' => 'Pasar Raya Padang, Padang Barat',
                'latitude' => -0.9478000,
                'longitude' => 100.3602000,
                'description' => 'Getaran gempa terasa sekitar 5 detik di lantai dua gedung pertokoan, warga sempat keluar bangunan dengan tertib.',
                'status' => ReportStatus::Verified,
                'verified_by' => $admin->id,
                'admin_note' => 'Terverifikasi dengan catatan getaran ringan tanpa kerusakan struktur.',
                'verified_at' => now()->subHours(12),
            ],
            [
                'category' => ReportCategory::HujanEkstrem,
                'severity' => ReportSeverity::Tinggi,
                'location_name' => 'Simpang Lima, Semarang Tengah',
                'latitude' => -6.9904000,
                'longitude' => 110.4229000,
                'description' => 'Hujan sangat deras disertai petir dan jarak pandang di bawah 50 meter di sekitar bundaran Simpang Lima.',
                'status' => ReportStatus::Pending,
                'verified_by' => null,
                'admin_note' => null,
                'verified_at' => null,
            ],
            [
                'category' => ReportCategory::Longsor,
                'severity' => ReportSeverity::Tinggi,
                'location_name' => 'Jalur Puncak KM 82, Cisarua, Bogor',
                'latitude' => -6.6789000,
                'longitude' => 106.9512000,
                'description' => 'Material tanah dan batu menutup separuh badan jalan arah Puncak setelah hujan berkepanjangan.',
                'status' => ReportStatus::Resolved,
                'verified_by' => $admin->id,
                'admin_note' => 'Material longsor telah dibersihkan oleh tim gabungan dan jalur kembali dibuka.',
                'verified_at' => now()->subDay(),
            ],
            [
                'category' => ReportCategory::Banjir,
                'severity' => ReportSeverity::Rendah,
                'location_name' => 'Area Perumahan Manggar, Balikpapan Timur',
                'latitude' => -1.2165000,
                'longitude' => 116.9410000,
                'description' => 'Laporan awal genangan air di gang permukiman, namun lokasi koordinat tidak sesuai titik lapangan.',
                'status' => ReportStatus::Rejected,
                'verified_by' => $admin->id,
                'admin_note' => 'Koordinat pin peta tidak sesuai dengan nama lokasi yang dicantumkan.',
                'verified_at' => now()->subDays(2),
            ],
        ];

        foreach ($reports as $report) {
            CitizenReport::firstOrCreate(
                [
                    'user_id' => $citizenUser->id,
                    'location_name' => $report['location_name'],
                    'category' => $report['category'],
                ],
                $report
            );
        }
    }
}
