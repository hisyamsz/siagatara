@props([
    'recentEarthquakes',
    'activeAlerts',
    'selectedReference' => '',
])

@php
    use App\Support\TelemetryFormatter;
    use Illuminate\Support\Str;
@endphp

<div>
    <label for="bmkg-reference" class="mb-1 block text-label font-semibold text-text-primary">
        Tautkan ke Data Resmi BMKG (Opsional)
    </label>
    <x-ui.input type="select" id="bmkg-reference" name="bmkg_reference">
        <option value="">Tidak ditautkan ke kejadian BMKG tertentu</option>
        @if ($recentEarthquakes->isNotEmpty())
            <optgroup label="Gempa Terbaru BMKG">
                @foreach ($recentEarthquakes as $earthquake)
                    @php $val = 'earthquake:'.$earthquake->id; @endphp
                    <option value="{{ $val }}" @selected($selectedReference === $val)>
                        M {{ number_format($earthquake->magnitude, 1) }} · {{ Str::limit($earthquake->region, 45) }} ({{ TelemetryFormatter::formatWib($earthquake->occurred_at, 'd M H:i') }})
                    </option>
                @endforeach
            </optgroup>
        @endif
        @if ($activeAlerts->isNotEmpty())
            <optgroup label="Peringatan Dini Cuaca Aktif">
                @foreach ($activeAlerts as $alert)
                    @php $val = 'weather_alert:'.$alert->id; @endphp
                    <option value="{{ $val }}" @selected($selectedReference === $val)>
                        {{ $alert->province }} · {{ Str::limit($alert->title, 50) }}
                    </option>
                @endforeach
            </optgroup>
        @endif
    </x-ui.input>
</div>
