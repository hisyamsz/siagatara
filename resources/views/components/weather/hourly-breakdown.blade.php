<x-ui.card>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border-hairline pb-3">
        <div>
            <h2 class="text-title font-semibold text-text-primary">Rincian Prakiraan Per 3 Jam</h2>
            <p class="text-label font-normal text-text-secondary">Pilih hari untuk melihat detail cuaca setiap 3 jam.</p>
        </div>
        <div class="flex flex-wrap gap-1.5">
            <template x-for="(day, index) in (forecast?.days || []).slice(0, 3)" :key="'tab-' + day.date">
                <button
                    type="button"
                    @click="activeDayIndex = index"
                    :class="activeDayIndex === index ? 'border-shell-dark bg-shell-dark text-text-on-dark' : 'border-border-hairline bg-bg-subtle text-text-primary'"
                    class="rounded-sm border px-3 py-1.5 text-label font-semibold transition-colors"
                    x-text="formatDayHeading(day.date)"
                ></button>
            </template>
        </div>
    </div>

    <div class="mt-4 overflow-x-auto">
        <table class="w-full min-w-[600px] border-collapse text-left text-label">
            <thead>
                <tr class="border-b border-border-hairline text-telemetry font-medium text-text-secondary">
                    <th class="py-2 pr-3">Jam</th>
                    <th class="py-2 pr-3">Kondisi Cuaca</th>
                    <th class="py-2 pr-3">Suhu</th>
                    <th class="py-2 pr-3">Kelembapan</th>
                    <th class="py-2 pr-3">Angin</th>
                    <th class="py-2">Awan / Hujan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-hairline">
                <template x-for="slot in ((forecast?.days || [])[activeDayIndex]?.forecasts || [])" :key="slot.local_datetime">
                    <tr>
                        <td class="py-2.5 pr-3 font-mono font-telemetry font-semibold text-text-primary" x-text="formatSlotTime(slot.local_datetime)"></td>
                        <td class="py-2.5 pr-3">
                            <div class="flex items-center gap-2">
                                <template x-if="slot.icon_url">
                                    <img :src="slot.icon_url" :alt="slot.weather_desc" class="h-6 w-6 shrink-0">
                                </template>
                                <span class="text-text-primary" x-text="slot.weather_desc"></span>
                            </div>
                        </td>
                        <td class="py-2.5 pr-3 font-mono font-telemetry font-semibold text-text-primary" x-text="slot.temperature_c + '°C'"></td>
                        <td class="py-2.5 pr-3 font-mono font-telemetry text-text-secondary" x-text="slot.humidity_pct + '%'"></td>
                        <td class="py-2.5 pr-3 font-mono font-telemetry text-text-secondary" x-text="slot.wind_speed_kmh + ' km/j ' + slot.wind_direction"></td>
                        <td class="py-2.5 font-mono font-telemetry text-text-secondary" x-text="slot.cloud_cover_pct + '% · ' + slot.precipitation_mm + ' mm'"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</x-ui.card>
