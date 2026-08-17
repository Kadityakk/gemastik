import L from 'leaflet';
import 'leaflet.markercluster';

// Bundler tidak ikut menyalin ikon marker default Leaflet, jadi ikonnya
// didaftarkan ulang dari aset paketnya.
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

// Icon.Default menempelkan hasil deteksi imagePath ("/build/assets/") di depan
// iconUrl. URL dari bundler sudah absolut, jadi hasilnya jadi ganda dan
// gambarnya 404 — override-nya dibuang supaya URL dipakai apa adanya.
delete L.Icon.Default.prototype._getIconUrl;

L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

/*
 * Ruang lingkup BAIKI hanya Provinsi Bali. Nilai sebenarnya di-inject layout
 * dari config/baiki.php lewat window.BAIKI; literal di bawah hanya cadangan
 * agar peta tetap hidup bila skrip layout gagal dimuat.
 */
const REGION = window.BAIKI?.region ?? {
    center: [-8.4095, 115.1889],
    bounds: { south: -8.95, west: 114.3, north: -7.95, east: 115.8 },
    default_zoom: 9,
    min_zoom: 9,
};

const REGION_CENTER = REGION.center;
const REGION_BOUNDS = L.latLngBounds(
    [REGION.bounds.south, REGION.bounds.west],
    [REGION.bounds.north, REGION.bounds.east],
);

// Jarak aman (piksel) supaya batas geser selalu sedikit lebih besar daripada
// kanvas, bukan pas-pasan — Leaflet menoleransi selisih 1 px saja.
const BOUNDS_PADDING = 16;

/**
 * Menghitung ulang maxBounds peta.
 *
 * Kotak Bali pada zoom minimum (9) hanya ~546x368 px, jauh lebih kecil daripada
 * kanvas peta halaman /peta yang setinggi 70vh. maxBounds yang lebih sempit
 * daripada viewport membuat Leaflet menarik ulang center di setiap `moveend`
 * (`panInsideBounds`); koreksinya menyisakan selisih setengah piksel sehingga
 * jadi lingkaran pan -> moveend -> pan: peta bergetar dan melompat balik begitu
 * di-scroll. Jadi kotaknya dilebarkan dulu sampai minimal seukuran kanvas pada
 * zoom minimum. Seluruh Bali tetap terlihat, geser tetap terkunci di sekitar
 * Bali, tapi Leaflet tidak lagi punya alasan untuk mengoreksi diri sendiri.
 */
function lockToRegion(map) {
    const zoom = map.getMinZoom();
    const canvas = map.getSize().divideBy(2).add([BOUNDS_PADDING, BOUNDS_PADDING]);

    // Dihitung di ruang piksel, bukan derajat: titik tengah lintang bukan titik
    // tengah proyeksi Mercator, jadi kotak simetris versi derajat akan memotong
    // tipis sisi selatan Bali.
    const northWest = map.project(REGION_BOUNDS.getNorthWest(), zoom);
    const southEast = map.project(REGION_BOUNDS.getSouthEast(), zoom);
    const center = northWest.add(southEast).divideBy(2);

    const half = L.point(
        Math.max(Math.ceil((southEast.x - northWest.x) / 2), canvas.x),
        Math.max(Math.ceil((southEast.y - northWest.y) / 2), canvas.y),
    );

    map.setMaxBounds(L.latLngBounds(
        map.unproject(center.subtract(half), zoom),
        map.unproject(center.add(half), zoom),
    ));
}

function baseMap(element, options = {}) {
    const map = L.map(element, {
        scrollWheelZoom: options.scrollWheelZoom ?? true,

        // Peta terkunci di Bali: digeser sejauh apa pun akan memantul kembali,
        // dan zoom out berhenti tepat saat seluruh pulau terlihat.
        maxBoundsViscosity: 1,
        minZoom: options.minZoom ?? REGION.min_zoom,
    }).setView(options.center ?? REGION_CENTER, options.zoom ?? REGION.default_zoom);

    L.tileLayer(TILE_URL, { attribution: TILE_ATTRIBUTION, maxZoom: 19 }).addTo(map);

    // Batas geser bergantung ukuran kanvas, jadi ikut dihitung ulang setiap
    // kanvasnya berubah (rotasi layar, resize jendela, invalidateSize()).
    lockToRegion(map);
    map.on('resize', () => lockToRegion(map));

    return map;
}

function withinRegion(latitude, longitude) {
    return REGION_BOUNDS.contains(L.latLng(latitude, longitude));
}

/**
 * Peta pemilih lokasi untuk form "Buat Laporan".
 *
 * Setiap klik/geser marker memanggil onPick(lat, lng) agar komponen Livewire
 * menyimpan koordinat dan menjalankan reverse geocoding.
 */
window.createLocationPicker = function (element, { latitude, longitude, onPick }) {
    const hasInitial = latitude !== null && longitude !== null && latitude !== '' && longitude !== '';
    const start = hasInitial ? [Number(latitude), Number(longitude)] : REGION_CENTER;

    const map = baseMap(element, { center: start, zoom: hasInitial ? 17 : REGION.default_zoom });
    const marker = L.marker(start, { draggable: true }).addTo(map);

    const publish = (latlng) => onPick(Number(latlng.lat.toFixed(7)), Number(latlng.lng.toFixed(7)));

    map.on('click', (event) => {
        marker.setLatLng(event.latlng);
        publish(event.latlng);
    });

    marker.on('dragend', () => publish(marker.getLatLng()));

    if (hasInitial) {
        publish(marker.getLatLng());
    } else if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                // Pengguna di luar Bali tetap melihat peta Bali: memindahkan pin
                // ke posisinya hanya akan menghasilkan laporan yang ditolak.
                if (!withinRegion(position.coords.latitude, position.coords.longitude)) return;

                const latlng = L.latLng(position.coords.latitude, position.coords.longitude);
                map.setView(latlng, 17);
                marker.setLatLng(latlng);
                publish(latlng);
            },
            () => {},
            { timeout: 8000 },
        );
    }

    // Peta yang dirender di dalam kontainer tersembunyi butuh recalculate ukuran.
    setTimeout(() => map.invalidateSize(), 200);

    return map;
};

/**
 * Peta laporan (publik & dashboard) dengan clustering marker agar tetap ringan
 * untuk ribuan titik.
 */
window.createReportMap = function (element, reports = []) {
    const map = baseMap(element);
    const cluster = L.markerClusterGroup({ maxClusterRadius: 60 });

    const render = (items) => {
        cluster.clearLayers();

        items.forEach((report) => {
            if (report.latitude === null || report.longitude === null) return;

            const marker = L.marker([Number(report.latitude), Number(report.longitude)]);

            const detail = report.url
                ? `<a href="${escapeHtml(report.url)}" class="baiki-popup-link">Lihat detail laporan</a>`
                : '';

            marker.bindPopup(`
                <div class="baiki-popup">
                    <p class="baiki-popup-title">${escapeHtml(report.title)}</p>
                    <p class="baiki-popup-meta">${escapeHtml(report.category ?? '-')} &middot; ${escapeHtml(report.status_label ?? '')}</p>
                    <p class="baiki-popup-meta">${escapeHtml(report.regency ?? '')}</p>
                    <p class="baiki-popup-meta">${escapeHtml(report.address_text ?? '')}</p>
                    <p class="baiki-popup-meta">Dilaporkan oleh ${report.reporter_count ?? 1} warga</p>
                    ${detail}
                </div>
            `);

            cluster.addLayer(marker);
        });

        map.addLayer(cluster);

        // Tanpa titik (mis. filter tidak menemukan apa pun) peta kembali
        // memperlihatkan seluruh Bali, bukan bertahan di zoom sebelumnya.
        if (items.length === 0) {
            map.setView(REGION_CENTER, REGION.default_zoom);

            return;
        }

        const bounds = cluster.getBounds();
        if (bounds.isValid()) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
    };

    render(reports);
    setTimeout(() => map.invalidateSize(), 200);

    return { map, render };
};

function escapeHtml(value) {
    return String(value ?? '').replace(
        /[&<>"']/g,
        (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char],
    );
}
