export async function fetchRegionLevel(regionsApiBase, level, parent = '') {
    const url = parent
        ? `${regionsApiBase}/${level}?parent=${encodeURIComponent(parent)}`
        : `${regionsApiBase}/${level}`;

    const response = await fetch(url, { headers: { Accept: 'application/json' } });

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    const payload = await response.json();

    return Array.isArray(payload.data) ? payload.data : [];
}

export async function resolveCascadeByAdm4(regionsApiBase, adm4Code, existingProvinces = []) {
    const parts = String(adm4Code || '').split('.');

    if (parts.length !== 4) {
        const provinces = existingProvinces.length
            ? existingProvinces
            : await fetchRegionLevel(regionsApiBase, 'provinces');

        return { valid: false, provinces };
    }

    const provinceCode = parts[0];
    const regencyCode = `${parts[0]}.${parts[1]}`;
    const districtCode = `${parts[0]}.${parts[1]}.${parts[2]}`;

    const [provinces, regencies, districts, villages] = await Promise.all([
        existingProvinces.length
            ? Promise.resolve(existingProvinces)
            : fetchRegionLevel(regionsApiBase, 'provinces'),
        fetchRegionLevel(regionsApiBase, 'regencies', provinceCode),
        fetchRegionLevel(regionsApiBase, 'districts', regencyCode),
        fetchRegionLevel(regionsApiBase, 'villages', districtCode),
    ]);

    return {
        valid: true,
        provinces,
        regencies,
        districts,
        villages,
        selectedProvince: provinceCode,
        selectedRegency: regencyCode,
        selectedDistrict: districtCode,
        selectedVillage: adm4Code,
    };
}
