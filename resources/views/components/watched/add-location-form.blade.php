@props([
    'locationCount' => 0,
    'maxQuota' => 5,
    'prefillAdm4' => '',
    'prefillLocation' => null,
])

@php
    $remaining = max(0, $maxQuota - $locationCount);
    $isFull = $locationCount >= $maxQuota;
    $initialAdm4 = old('adm4_code', $prefillAdm4);
    $initialLabel = old('label', $prefillLocation['label'] ?? $prefillLocation['village'] ?? '');
    $initialProvince = old('province', $prefillLocation['province'] ?? '');
    $initialRegency = old('regency', $prefillLocation['regency'] ?? '');
    $initialDistrict = old('district', $prefillLocation['district'] ?? '');
    $initialVillage = old('village', $prefillLocation['village'] ?? '');
@endphp

<section id="tambah-wilayah" class="scroll-mt-20">
    @if ($isFull)
        <x-ui.card class="border-semantic-nowcast-border bg-semantic-nowcast-bg/40">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-title font-semibold text-text-primary">Kuota Wilayah Pantauan Penuh ({{ $locationCount }} / {{ $maxQuota }})</h2>
                    <p class="mt-1 text-body text-text-secondary">
                        Anda telah mencapai batas maksimal 5 wilayah pantauan. Hapus salah satu kartu wilayah di atas apabila ingin menambahkan kelurahan atau desa baru.
                    </p>
                </div>
                <x-ui.badge variant="nowcast">Maksimal 5 Wilayah</x-ui.badge>
            </div>
        </x-ui.card>
    @else
        <x-ui.card>
            <div class="mb-4 flex flex-wrap items-start justify-between gap-2 border-b border-border-hairline pb-3">
                <div>
                    <h2 class="text-title font-semibold text-text-primary">
                        Tambah Wilayah Pantauan Baru (Tersisa {{ $remaining }} dari {{ $maxQuota }} Slot)
                    </h2>
                    <p class="mt-1 text-label text-text-secondary">
                        Pilih wilayah hingga tingkat kelurahan/desa (<span class="font-mono font-telemetry">adm4</span>) dan berikan label khusus agar mudah dikenali.
                    </p>
                </div>
                <span class="text-telemetry text-text-secondary">
                    Sumber wilayah: wilayah.id
                </span>
            </div>

            @if ($errors->any())
                <x-ui.alert variant="danger" class="mb-4">
                    <p class="font-semibold">Gagal menyimpan wilayah pantauan:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5 text-label">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            <form
                method="POST"
                action="{{ route('watched-locations.store') }}"
                x-data='watchedLocationForm(@js([
                    'regionsApiBase' => url('/api/v1/regions'),
                    'initialAdm4' => $initialAdm4,
                    'initialLabel' => $initialLabel,
                    'initialProvince' => $initialProvince,
                    'initialRegency' => $initialRegency,
                    'initialDistrict' => $initialDistrict,
                    'initialVillage' => $initialVillage,
                    'shouldAutoScroll' => $prefillAdm4 !== '',
                ]))'
                class="space-y-4"
            >
                @csrf

                <input type="hidden" name="adm4_code" x-model="adm4Code">
                <input type="hidden" name="province" x-model="provinceName">
                <input type="hidden" name="regency" x-model="regencyName">
                <input type="hidden" name="district" x-model="districtName">
                <input type="hidden" name="village" x-model="villageName">

                <x-weather.region-cascade-select />

                <p x-show="regionError" x-text="regionError" class="text-label text-semantic-seismic"></p>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 sm:items-end">
                    <div class="sm:col-span-2">
                        <label for="watched-label" class="mb-1 block text-label font-semibold text-text-primary">
                            Label Wilayah Pantauan
                        </label>
                        <x-ui.input
                            id="watched-label"
                            name="label"
                            type="text"
                            maxlength="100"
                            x-model="labelValue"
                            placeholder="Contoh: Rumah Orang Tua, Kantor Pusat, Kampus"
                            required
                        />
                    </div>

                    <div class="flex items-center justify-between gap-2 sm:justify-end">
                        <span x-show="adm4Code" class="font-mono text-telemetry font-telemetry text-text-secondary">
                            ADM4: <span x-text="adm4Code" class="font-semibold text-text-primary"></span>
                        </span>
                        <x-ui.button type="submit" variant="primary" size="md">
                            Simpan ke Pantauan
                        </x-ui.button>
                    </div>
                </div>
            </form>
        </x-ui.card>
    @endif
</section>
