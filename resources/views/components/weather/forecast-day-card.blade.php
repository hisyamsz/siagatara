<div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:col-span-7">
    <template x-for="(day, index) in (forecast?.days || []).slice(0, 3)" :key="day.date">
        <button
            type="button"
            @click="activeDayIndex = index"
            :class="activeDayIndex === index ? 'border-brand-primary bg-brand-primary-tint/40' : 'border-border-hairline bg-bg-surface hover:border-border-strong'"
            class="flex flex-col justify-between rounded-md border p-4 text-left transition-colors"
        >
            <div>
                <p class="text-label font-semibold text-text-primary" x-text="formatDayHeading(day.date)"></p>
                <p class="font-mono text-telemetry font-telemetry text-text-secondary" x-text="day.date"></p>
            </div>

            <div class="my-3 flex items-center gap-3">
                <template x-if="day.dominant_icon_url">
                    <img :src="day.dominant_icon_url" :alt="day.dominant_weather_desc" class="h-10 w-10 shrink-0">
                </template>
                <div>
                    <p class="text-body font-semibold text-text-primary" x-text="day.dominant_weather_desc"></p>
                    <p class="font-mono text-telemetry font-telemetry text-text-secondary" x-text="summarizeDayTelemetry(day)"></p>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-border-hairline pt-2.5 font-mono text-telemetry font-telemetry">
                <span class="text-text-secondary">Suhu Min–Maks</span>
                <span class="font-semibold text-text-primary">
                    <span x-text="day.temp_min_c"></span>° – <span x-text="day.temp_max_c"></span>°C
                </span>
            </div>
        </button>
    </template>
</div>
