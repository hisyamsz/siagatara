import { destroyTemperatureChart, renderTemperatureChart } from './temperature-chart';

export function registerWeatherExplorer(Alpine) {
    Alpine.data('weatherExplorer', (config) => ({
        activeAdm4: config.initialAdm4 || '31.71.03.1001',
        weatherApiBase: config.weatherApiBase || '/api/v1/weather',
        regionsApiBase: config.regionsApiBase || '/api/v1/regions',
        watchedBaseUrl: config.watchedBaseUrl || '/pantauan',
        isAuthenticated: Boolean(config.isAuthenticated),

        provinces: [],
        regencies: [],
        districts: [],
        villages: [],

        selectedProvince: '',
        selectedRegency: '',
        selectedDistrict: '',
        selectedVillage: '',

        loading: true,
        errorMessage: '',
        forecast: null,
        activeDayIndex: 0,
        chartSummaryText: 'Memuat data grafik...',

        async init() {
            await this.loadForecastAndSync(this.activeAdm4, false);
        },

        get watchedCtaHref() {
            if (!this.isAuthenticated) {
                return config.loginUrl || '/login';
            }

            return `${this.watchedBaseUrl}?adm4=${encodeURIComponent(this.activeAdm4)}`;
        },

        async selectPopular(adm4Code) {
            await this.loadForecastAndSync(adm4Code, true);
        },

        async loadForecastAndSync(adm4Code, pushUrl) {
            this.activeAdm4 = adm4Code;
            if (pushUrl) {
                const nextUrl = `${window.location.pathname}?adm4=${encodeURIComponent(adm4Code)}`;
                window.history.replaceState({}, '', nextUrl);
            }

            await Promise.all([
                this.fetchWeather(adm4Code),
                this.syncCascadeFromAdm4(adm4Code),
            ]);
        },

        async fetchWeather(adm4Code) {
            this.loading = true;
            this.errorMessage = '';
            this.activeDayIndex = 0;

            try {
                const response = await fetch(`${this.weatherApiBase}/${encodeURIComponent(adm4Code)}`, {
                    headers: { Accept: 'application/json' },
                });

                if (response.status === 404) {
                    this.forecast = null;
                    this.errorMessage = 'Data prakiraan cuaca tidak ditemukan untuk kode wilayah ini.';
                    destroyTemperatureChart(this.$refs.tempChartCanvas);
                    this.chartSummaryText = 'Data grafik tidak tersedia';
                    return;
                }

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const payload = await response.json();
                this.forecast = payload.data || null;

                this.$nextTick(() => {
                    const summary = renderTemperatureChart(
                        this.$refs.tempChartCanvas,
                        this.forecast?.days || []
                    );
                    if (summary.count > 0) {
                        this.chartSummaryText = `Min ${summary.min}°C · Maks ${summary.max}°C · ${summary.count} Titik Prakiraan BMKG`;
                    } else {
                        this.chartSummaryText = 'Belum ada titik prakiraan';
                    }
                });
            } catch {
                this.forecast = null;
                this.errorMessage = 'Layanan prakiraan cuaca BMKG sedang tidak dapat diakses. Silakan coba lagi beberapa saat lagi.';
                destroyTemperatureChart(this.$refs.tempChartCanvas);
                this.chartSummaryText = 'Gagal memuat grafik';
            } finally {
                this.loading = false;
            }
        },

        async fetchRegions(level, parent = '') {
            const url = parent
                ? `${this.regionsApiBase}/${level}?parent=${encodeURIComponent(parent)}`
                : `${this.regionsApiBase}/${level}`;

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    return [];
                }
                const payload = await response.json();
                return Array.isArray(payload.data) ? payload.data : [];
            } catch {
                return [];
            }
        },

        async syncCascadeFromAdm4(adm4Code) {
            const parts = String(adm4Code || '').split('.');
            if (parts.length !== 4) {
                if (this.provinces.length === 0) {
                    this.provinces = await this.fetchRegions('provinces');
                }
                return;
            }

            const provCode = parts[0];
            const regCode = `${parts[0]}.${parts[1]}`;
            const distCode = `${parts[0]}.${parts[1]}.${parts[2]}`;

            const [provinces, regencies, districts, villages] = await Promise.all([
                this.provinces.length ? Promise.resolve(this.provinces) : this.fetchRegions('provinces'),
                this.fetchRegions('regencies', provCode),
                this.fetchRegions('districts', regCode),
                this.fetchRegions('villages', distCode),
            ]);

            this.provinces = provinces;
            this.regencies = regencies;
            this.districts = districts;
            this.villages = villages;

            this.selectedProvince = provCode;
            this.selectedRegency = regCode;
            this.selectedDistrict = distCode;
            this.selectedVillage = adm4Code;
        },

        async onProvinceChange() {
            this.selectedRegency = '';
            this.selectedDistrict = '';
            this.selectedVillage = '';
            this.regencies = [];
            this.districts = [];
            this.villages = [];

            if (this.selectedProvince) {
                this.regencies = await this.fetchRegions('regencies', this.selectedProvince);
            }
        },

        async onRegencyChange() {
            this.selectedDistrict = '';
            this.selectedVillage = '';
            this.districts = [];
            this.villages = [];

            if (this.selectedRegency) {
                this.districts = await this.fetchRegions('districts', this.selectedRegency);
            }
        },

        async onDistrictChange() {
            this.selectedVillage = '';
            this.villages = [];

            if (this.selectedDistrict) {
                this.villages = await this.fetchRegions('villages', this.selectedDistrict);
            }
        },

        async onVillageChange() {
            if (!this.selectedVillage) {
                return;
            }

            this.activeAdm4 = this.selectedVillage;
            const nextUrl = `${window.location.pathname}?adm4=${encodeURIComponent(this.selectedVillage)}`;
            window.history.replaceState({}, '', nextUrl);
            await this.fetchWeather(this.selectedVillage);
        },

        formatDayHeading(dateStr) {
            if (!dateStr) {
                return '';
            }
            const date = new Date(`${dateStr}T00:00:00+07:00`);
            return new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'short',
                timeZone: 'Asia/Jakarta',
            }).format(date);
        },

        formatSlotTime(localDatetime) {
            if (!localDatetime || localDatetime.length < 16) {
                return localDatetime || '';
            }
            return localDatetime.slice(11, 16);
        },

        formatSyncTime(isoString) {
            if (!isoString) {
                return 'Sinkronisasi BMKG';
            }
            const date = new Date(isoString);
            if (Number.isNaN(date.getTime())) {
                return 'Sinkronisasi BMKG';
            }
            const formatted = new Intl.DateTimeFormat('id-ID', {
                day: '2-digit',
                month: 'short',
                hour: '2-digit',
                minute: '2-digit',
                timeZone: 'Asia/Jakarta',
            }).format(date);

            return `Update ${formatted} WIB`;
        },

        summarizeDayTelemetry(day) {
            const slots = day?.forecasts || [];
            if (slots.length === 0) {
                return '-';
            }
            const humidities = slots.map((s) => Number(s.humidity_pct)).filter((n) => Number.isFinite(n));
            const winds = slots.map((s) => Number(s.wind_speed_kmh)).filter((n) => Number.isFinite(n));
            const minHum = humidities.length ? Math.min(...humidities) : null;
            const maxHum = humidities.length ? Math.max(...humidities) : null;
            const maxWind = winds.length ? Math.max(...winds) : null;

            const humPart = minHum !== null ? `RH ${minHum}–${maxHum}%` : '';
            const windPart = maxWind !== null ? `Angin maks ${maxWind} km/j` : '';

            return [humPart, windPart].filter(Boolean).join(' · ') || '-';
        },
    }));
}
