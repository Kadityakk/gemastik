import L from 'leaflet';
import 'leaflet.markercluster';

// Bundler tidak ikut menyalin ikon marker default Leaflet, jadi ikonnya
// didaftarkan ulang dari aset paketnya.
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

// Surabaya sebagai titik awal default saat lokasi pengguna belum diketahui.
const DEFAULT_CENTER = [-7.2575, 112.7521];

function baseMap(element, options = {}) {
    const map = L.map(element, { scrollWheelZoom: options.scrollWheelZoom ?? true }).setView(
        options.center ?? DEFAULT_CENTER,
        options.zoom ?? 13,
    );

    L.tileLayer(TILE_URL, { attribution: TILE_ATTRIBUTION, maxZoom: 19 }).addTo(map);

    return map;
}

/**
 * Peta pemilih lokasi untuk form "Buat Laporan".
 *
 * Setiap klik/geser marker memanggil onPick(lat, lng) agar komponen Livewire
 * menyimpan koordinat dan menjalankan reverse geocoding.
 */
window.createLocationPicker = function (element, { latitude, longitude, onPick }) {
    const hasInitial = latitude !== null && longitude !== null && latitude !== '' && longitude !== '';
    const start = hasInitial ? [Number(latitude), Number(longitude)] : DEFAULT_CENTER;

    const map = baseMap(element, { center: start, zoom: hasInitial ? 17 : 13 });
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

            marker.bindPopup(`
                <div class="text-sm">
                    <p class="font-semibold">${escapeHtml(report.title)}</p>
                    <p class="text-slate-600">${escapeHtml(report.category ?? '-')} &middot; ${escapeHtml(report.status_label ?? '')}</p>
                    <p class="text-slate-500">${escapeHtml(report.address_text ?? '')}</p>
                    <p class="text-slate-500">Dilaporkan oleh ${report.reporter_count ?? 1} warga</p>
                </div>
            `);

            cluster.addLayer(marker);
        });

        map.addLayer(cluster);

        if (items.length > 0) {
            const bounds = cluster.getBounds();
            if (bounds.isValid()) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
        }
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
