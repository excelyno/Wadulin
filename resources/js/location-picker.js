/**
 * Pemilih lokasi (Leaflet + OpenStreetMap). Pilih titik → kecamatan dan alamat terisi sendiri.
 *
 * Markup contract, all inside one [data-location-picker] root:
 *   data-boundaries         JSON [{id, geometry}] batas kecamatan (GeoJSON, [lng, lat]), di root atau leluhurnya
 *   data-lazy               present = tunggu <details> terdekat dibuka sebelum membuat peta
 *   [data-picker-map]       element Leaflet draws into (required)
 *   [data-picker-lat]       hidden/teks input latitude (required)
 *   [data-picker-lng]       hidden/teks input longitude (required)
 *   [data-picker-readout]   teks status lokasi (optional)
 *   [data-picker-locate]    tombol "Pakai lokasi saya" (optional)
 *   [data-picker-address]   input alamat; tidak ditimpa setelah diedit pengguna (optional)
 *   [data-picker-district]  <select> kecamatan (optional)
 */

const JEMBER_CENTER = [-8.1724, 113.7008];
const GEOCODE_DELAY_MS = 1000;

function isInsideRing(lng, lat, ring) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const [xi, yi] = ring[i];
        const [xj, yj] = ring[j];
        if ((yi > lat) !== (yj > lat) && lng < ((xj - xi) * (lat - yi)) / (yj - yi) + xi) {
            inside = !inside;
        }
    }
    return inside;
}

export function findDistrictId(lat, lng, boundaries) {
    for (const { id, geometry } of boundaries) {
        const polygons = geometry.type === 'Polygon' ? [geometry.coordinates] : geometry.coordinates;
        // Ring luar saja; kecamatan Jember tidak punya lubang yang berarti.
        if (polygons.some((rings) => isInsideRing(lng, lat, rings[0]))) {
            return id;
        }
    }
    return null;
}

async function reverseGeocode(lat, lng) {
    const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=id&lat=${lat}&lon=${lng}`;
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!response.ok) {
        return '';
    }
    const { address = {} } = await response.json();
    return [address.road, address.suburb ?? address.village, address.city ?? address.town ?? address.county]
        .filter(Boolean)
        .join(', ');
}

export function initLocationPicker(root) {
    const latInput = root.querySelector('[data-picker-lat]');
    const lngInput = root.querySelector('[data-picker-lng]');
    const readout = root.querySelector('[data-picker-readout]');
    const addressInput = root.querySelector('[data-picker-address]');
    const districtSelect = root.querySelector('[data-picker-district]');
    // Boleh di root atau pembungkus bersama, agar banyak form di satu halaman tidak mengulang data 70 KB.
    const boundaries = JSON.parse(root.closest('[data-boundaries]')?.dataset.boundaries || '[]');

    const map = L.map(root.querySelector('[data-picker-map]')).setView(JEMBER_CENTER, 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    let marker = null;
    let geocodeTimer = null;

    addressInput?.addEventListener('input', () => {
        addressInput.dataset.touched = '1';
    });
    // Pilihan manual menang atas GADM yang meleset; change dari kode sendiri tidak isTrusted.
    districtSelect?.addEventListener('change', (e) => {
        if (e.isTrusted) {
            districtSelect.dataset.touched = '1';
        }
    });

    function fillAddress(lat, lng) {
        if (!addressInput || addressInput.dataset.touched) {
            return;
        }
        clearTimeout(geocodeTimer);
        geocodeTimer = setTimeout(async () => {
            try {
                const address = await reverseGeocode(lat, lng);
                if (address && !addressInput.dataset.touched) {
                    addressInput.value = address;
                }
            } catch {
                // Gagal jaringan: alamat tetap diisi manual.
            }
        }, GEOCODE_DELAY_MS);
    }

    function setPoint(lat, lng) {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        if (readout) {
            readout.textContent = 'Lokasi: ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
            readout.classList.remove('field-error');
        }

        const districtId = districtSelect && !districtSelect.dataset.touched ? findDistrictId(lat, lng, boundaries) : null;
        if (districtId !== null) {
            districtSelect.value = String(districtId);
            districtSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }

        fillAddress(lat, lng);

        if (marker) {
            marker.setLatLng([lat, lng]);
            return;
        }
        marker = L.marker([lat, lng], { draggable: true }).addTo(map);
        marker.on('dragend', (e) => {
            const point = e.target.getLatLng();
            setPoint(point.lat, point.lng);
        });
    }

    map.on('click', (e) => setPoint(e.latlng.lat, e.latlng.lng));

    // Input lat/lng tersembunyi tidak dicek browser; tanpa ini warga kembali dari server dan harus memilih foto ulang.
    root.closest('form')?.addEventListener('submit', (event) => {
        if (latInput.value && lngInput.value) {
            return;
        }
        event.preventDefault();
        if (readout) {
            readout.textContent = 'Tentukan lokasi dulu: klik peta atau tekan "Pakai lokasi saya".';
            readout.classList.add('field-error');
        }
        root.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    // Koordinat yang diketik (form QR) ikut menggeser penanda.
    [latInput, lngInput].forEach((input) => input.addEventListener('change', () => {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
            setPoint(lat, lng);
            map.setView([lat, lng], 15);
        }
    }));

    root.querySelector('[data-picker-locate]')?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            readout.textContent = 'Browser tidak mendukung lokasi. Pilih manual di peta.';
            return;
        }
        navigator.geolocation.getCurrentPosition((pos) => {
            setPoint(pos.coords.latitude, pos.coords.longitude);
            map.setView([pos.coords.latitude, pos.coords.longitude], 16);
        }, () => {
            readout.textContent = 'Izin lokasi ditolak. Pilih manual di peta.';
        }, { enableHighAccuracy: true, timeout: 10000 });
    });

    const lat = parseFloat(latInput.value);
    const lng = parseFloat(lngInput.value);
    if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
        // Isian lama / QR: jangan ubah alamat yang sudah ada, jangan timpa kecamatan yang sudah dipilih.
        if (addressInput?.value) {
            addressInput.dataset.touched = '1';
        }
        if (districtSelect?.value) {
            districtSelect.dataset.touched = '1';
        }
        setPoint(lat, lng);
        map.setView([lat, lng], 15);
    }
}

export function initLocationPickers() {
    document.querySelectorAll('[data-location-picker]').forEach((root) => {
        const details = root.dataset.lazy !== undefined ? root.closest('details') : null;
        if (!details || details.open) {
            initLocationPicker(root);
            return;
        }
        details.addEventListener('toggle', () => initLocationPicker(root), { once: true });
    });
}
