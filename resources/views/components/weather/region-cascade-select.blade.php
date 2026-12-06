<div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div>
        <label for="region-province" class="mb-1 block text-label font-semibold text-text-primary">1 · Provinsi</label>
        <select
            id="region-province"
            x-model="selectedProvince"
            @change="onProvinceChange()"
            class="h-9 w-full rounded-sm border border-border-strong bg-bg-surface px-3 text-label text-text-primary focus:border-brand-primary focus:outline-none focus:ring-0 focus:shadow-[var(--shadow-input-focus)]"
        >
            <option value="">Pilih Provinsi</option>
            <template x-for="item in provinces" :key="item.code">
                <option :value="item.code" x-text="item.name"></option>
            </template>
        </select>
    </div>

    <div>
        <label for="region-regency" class="mb-1 block text-label font-semibold text-text-primary">2 · Kabupaten / Kota</label>
        <select
            id="region-regency"
            x-model="selectedRegency"
            @change="onRegencyChange()"
            :disabled="!selectedProvince || regencies.length === 0"
            class="h-9 w-full rounded-sm border border-border-strong bg-bg-surface px-3 text-label text-text-primary disabled:border-border-hairline disabled:bg-bg-subtle disabled:text-text-secondary focus:border-brand-primary focus:outline-none focus:ring-0 focus:shadow-[var(--shadow-input-focus)]"
        >
            <option value="">Pilih Kabupaten / Kota</option>
            <template x-for="item in regencies" :key="item.code">
                <option :value="item.code" x-text="item.name"></option>
            </template>
        </select>
    </div>

    <div>
        <label for="region-district" class="mb-1 block text-label font-semibold text-text-primary">3 · Kecamatan</label>
        <select
            id="region-district"
            x-model="selectedDistrict"
            @change="onDistrictChange()"
            :disabled="!selectedRegency || districts.length === 0"
            class="h-9 w-full rounded-sm border border-border-strong bg-bg-surface px-3 text-label text-text-primary disabled:border-border-hairline disabled:bg-bg-subtle disabled:text-text-secondary focus:border-brand-primary focus:outline-none focus:ring-0 focus:shadow-[var(--shadow-input-focus)]"
        >
            <option value="">Pilih Kecamatan</option>
            <template x-for="item in districts" :key="item.code">
                <option :value="item.code" x-text="item.name"></option>
            </template>
        </select>
    </div>

    <div>
        <label for="region-village" class="mb-1 block text-label font-semibold text-text-primary">4 · Kelurahan / Desa (adm4)</label>
        <select
            id="region-village"
            x-model="selectedVillage"
            @change="onVillageChange()"
            :disabled="!selectedDistrict || villages.length === 0"
            class="h-9 w-full rounded-sm border border-brand-primary bg-brand-primary-tint px-3 text-label font-semibold text-text-primary disabled:border-border-hairline disabled:bg-bg-subtle disabled:font-normal disabled:text-text-secondary focus:border-brand-primary focus:outline-none focus:ring-0 focus:shadow-[var(--shadow-input-focus)]"
        >
            <option value="">Pilih Kelurahan / Desa</option>
            <template x-for="item in villages" :key="item.code">
                <option :value="item.code" x-text="item.name"></option>
            </template>
        </select>
    </div>
</div>
