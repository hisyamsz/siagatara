import { fetchRegionLevel, resolveCascadeByAdm4 } from './region-cascade';

export function registerWatchedLocationForm(Alpine) {
    Alpine.data('watchedLocationForm', (config) => ({
        regionsApiBase: config.regionsApiBase || '/api/v1/regions',
        initialAdm4: config.initialAdm4 || '',
        shouldAutoScroll: Boolean(config.shouldAutoScroll),

        provinces: [],
        regencies: [],
        districts: [],
        villages: [],

        selectedProvince: '',
        selectedRegency: '',
        selectedDistrict: '',
        selectedVillage: '',

        labelValue: config.initialLabel || '',
        adm4Code: config.initialAdm4 || '',
        provinceName: config.initialProvince || '',
        regencyName: config.initialRegency || '',
        districtName: config.initialDistrict || '',
        villageName: config.initialVillage || '',

        loadingRegions: false,
        regionError: '',

        async init() {
            this.bindHeaderScrollTrigger();

            if (this.initialAdm4) {
                await this.syncCascadeFromAdm4(this.initialAdm4);
                if (this.shouldAutoScroll) {
                    this.$nextTick(() => this.scrollToForm());
                }
            } else {
                await this.fetchProvinces();
            }
        },

        bindHeaderScrollTrigger() {
            document.querySelectorAll('[data-scroll-add-watched]').forEach((trigger) => {
                trigger.addEventListener('click', (event) => {
                    event.preventDefault();
                    this.scrollToForm();
                });
            });
        },

        scrollToForm() {
            const container = document.getElementById('tambah-wilayah');
            if (container) {
                container.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            const labelInput = document.getElementById('watched-label');
            if (labelInput) {
                setTimeout(() => labelInput.focus({ preventScroll: true }), 250);
            }
        },

        async fetchProvinces() {
            this.provinces = await this.loadLevel('provinces');
        },

        async loadLevel(level, parent = '') {
            this.loadingRegions = true;
            this.regionError = '';

            try {
                return await fetchRegionLevel(this.regionsApiBase, level, parent);
            } catch {
                this.regionError = 'Daftar wilayah gagal dimuat dari server.';

                return [];
            } finally {
                this.loadingRegions = false;
            }
        },

        async syncCascadeFromAdm4(adm4Code) {
            this.loadingRegions = true;
            this.regionError = '';

            try {
                const resolved = await resolveCascadeByAdm4(this.regionsApiBase, adm4Code, this.provinces);
                this.provinces = resolved.provinces;

                if (!resolved.valid) {
                    return;
                }

                this.regencies = resolved.regencies;
                this.districts = resolved.districts;
                this.villages = resolved.villages;
                this.selectedProvince = resolved.selectedProvince;
                this.selectedRegency = resolved.selectedRegency;
                this.selectedDistrict = resolved.selectedDistrict;
                this.selectedVillage = resolved.selectedVillage;
                this.syncHiddenRegionFields(true);
            } catch {
                this.regionError = 'Daftar wilayah gagal dimuat dari server.';
            } finally {
                this.loadingRegions = false;
            }
        },

        async onProvinceChange() {
            this.selectedRegency = '';
            this.selectedDistrict = '';
            this.selectedVillage = '';
            this.regencies = [];
            this.districts = [];
            this.villages = [];
            this.adm4Code = '';
            this.syncHiddenRegionFields(false);

            if (this.selectedProvince) {
                this.regencies = await this.loadLevel('regencies', this.selectedProvince);
            }
        },

        async onRegencyChange() {
            this.selectedDistrict = '';
            this.selectedVillage = '';
            this.districts = [];
            this.villages = [];
            this.adm4Code = '';
            this.syncHiddenRegionFields(false);

            if (this.selectedRegency) {
                this.districts = await this.loadLevel('districts', this.selectedRegency);
            }
        },

        async onDistrictChange() {
            this.selectedVillage = '';
            this.villages = [];
            this.adm4Code = '';
            this.syncHiddenRegionFields(false);

            if (this.selectedDistrict) {
                this.villages = await this.loadLevel('villages', this.selectedDistrict);
            }
        },

        onVillageChange() {
            this.adm4Code = this.selectedVillage || '';
            this.syncHiddenRegionFields(true);
        },

        syncHiddenRegionFields(suggestLabel) {
            const province = this.provinces.find((item) => item.code === this.selectedProvince);
            const regency = this.regencies.find((item) => item.code === this.selectedRegency);
            const district = this.districts.find((item) => item.code === this.selectedDistrict);
            const village = this.villages.find((item) => item.code === this.selectedVillage);

            if (province) {
                this.provinceName = province.name;
            } else if (!this.selectedProvince) {
                this.provinceName = '';
            }

            if (regency) {
                this.regencyName = regency.name;
            } else if (!this.selectedRegency) {
                this.regencyName = '';
            }

            if (district) {
                this.districtName = district.name;
            } else if (!this.selectedDistrict) {
                this.districtName = '';
            }

            if (village) {
                this.villageName = village.name;
                if (suggestLabel && !this.labelValue.trim()) {
                    this.labelValue = village.name;
                }
            } else if (!this.selectedVillage) {
                this.villageName = '';
            }
        },
    }));
}
