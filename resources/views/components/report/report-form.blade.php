@props([
    'action',
    'method' => 'POST',
    'report' => null,
    'categories',
    'severities',
    'recentEarthquakes',
    'activeAlerts',
    'preselectedEarthquake' => null,
    'defaultCenter' => ['lat' => -2.5, 'lng' => 118.0, 'zoom' => 5],
    'submitLabel' => 'Kirim Laporan Kondisi',
    'submitVariant' => 'danger',
    'cancelUrl',
])

@php
    $selectedCategory = old('category', $report?->category?->value ?? ($preselectedEarthquake ? 'gempa' : 'banjir'));
    $selectedSeverity = old('severity', $report?->severity?->value ?? 'sedang');
    $selectedLocationName = old('location_name', $report?->location_name ?? '');
    $selectedDescription = old('description', $report?->description ?? '');
    $selectedLat = old('latitude', $report?->latitude !== null ? number_format((float) $report->latitude, 6, '.', '') : '');
    $selectedLng = old('longitude', $report?->longitude !== null ? number_format((float) $report->longitude, 6, '.', '') : '');

    $defaultRef = '';
    if ($report?->earthquake_id) {
        $defaultRef = 'earthquake:'.$report->earthquake_id;
    } elseif ($report?->weather_alert_id) {
        $defaultRef = 'weather_alert:'.$report->weather_alert_id;
    } elseif ($preselectedEarthquake) {
        $defaultRef = 'earthquake:'.$preselectedEarthquake->id;
    }
    $selectedReference = old('bmkg_reference', $defaultRef);

    $epicenter = $preselectedEarthquake ? [
        'lat' => $preselectedEarthquake->latitude,
        'lng' => $preselectedEarthquake->longitude,
        'label' => 'M '.number_format($preselectedEarthquake->magnitude, 1).' '.$preselectedEarthquake->region,
    ] : null;
@endphp

@if ($errors->any())
    <x-ui.alert variant="danger" class="mb-5">
        <p class="font-semibold">Periksa kembali data laporan Anda:</p>
        <ul class="mt-1 list-disc space-y-0.5 pl-5 text-label">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif

<form method="POST" action="{{ $action }}" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <div class="space-y-4 lg:col-span-5">
        <x-ui.card class="space-y-4">
            <x-report.category-severity-fields
                :categories="$categories"
                :severities="$severities"
                :selected-category="$selectedCategory"
                :selected-severity="$selectedSeverity"
            />

            <div>
                <label for="report-location-name" class="mb-1 block text-label font-semibold text-text-primary">
                    Lokasi Kejadian (Nama Jalan / Wilayah)
                </label>
                <x-ui.input
                    id="report-location-name"
                    name="location_name"
                    type="text"
                    maxlength="150"
                    :value="$selectedLocationName"
                    placeholder="Contoh: Jl. Letjen Suprapto, Kemayoran"
                    required
                />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="report-latitude" class="mb-1 block text-label font-semibold text-text-primary">Lintang (Latitude)</label>
                    <input
                        id="report-latitude"
                        name="latitude"
                        type="text"
                        readonly
                        value="{{ $selectedLat }}"
                        placeholder="Klik peta"
                        class="h-9 w-full rounded-sm border border-border-hairline bg-bg-subtle px-3 font-mono text-label font-telemetry text-text-primary focus:outline-none"
                        required
                    >
                </div>
                <div>
                    <label for="report-longitude" class="mb-1 block text-label font-semibold text-text-primary">Bujur (Longitude)</label>
                    <input
                        id="report-longitude"
                        name="longitude"
                        type="text"
                        readonly
                        value="{{ $selectedLng }}"
                        placeholder="Klik peta"
                        class="h-9 w-full rounded-sm border border-border-hairline bg-bg-subtle px-3 font-mono text-label font-telemetry text-text-primary focus:outline-none"
                        required
                    >
                </div>
            </div>

            <x-report.bmkg-reference-select
                :recent-earthquakes="$recentEarthquakes"
                :active-alerts="$activeAlerts"
                :selected-reference="$selectedReference"
            />

            <div>
                <label for="report-description" class="mb-1 block text-label font-semibold text-text-primary">Deskripsi Kondisi Lapangan</label>
                <x-ui.input
                    type="textarea"
                    id="report-description"
                    name="description"
                    rows="4"
                    minlength="10"
                    maxlength="2000"
                    placeholder="Jelaskan kondisi di lapangan, tinggi genangan, dampak bangunan, atau akses jalan..."
                    required
                >{{ $selectedDescription }}</x-ui.input>
            </div>

            <div class="rounded-sm border border-border-hairline bg-bg-subtle px-3 py-2.5 text-label text-text-secondary">
                Tanpa unggah foto · Laporan berbasis teks &amp; koordinat peta · Dapat diedit selama status Menunggu Verifikasi.
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-border-hairline pt-3">
                <x-ui.button variant="secondary" href="{{ $cancelUrl }}">Batal</x-ui.button>
                <x-ui.button type="submit" :variant="$submitVariant">{{ $submitLabel }}</x-ui.button>
            </div>
        </x-ui.card>
    </div>

    <div class="lg:col-span-7">
        <x-ui.card class="h-full">
            <x-maps.pin-picker
                :initial-lat="$selectedLat !== '' ? $selectedLat : null"
                :initial-lng="$selectedLng !== '' ? $selectedLng : null"
                :center-lat="$defaultCenter['lat']"
                :center-lng="$defaultCenter['lng']"
                :zoom="$defaultCenter['zoom']"
                :epicenter="$epicenter"
            />
        </x-ui.card>
    </div>
</form>
