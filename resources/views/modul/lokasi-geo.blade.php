<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
    crossorigin="anonymous"
>

<style>
    #lokasiMap {
        width: 100%;
        height: 390px;
        min-height: 300px;
        border: 1px solid #dce3ec;
        border-radius: .75rem;
        background: #eef2f7;
        z-index: 0;
    }

    #lokasiMap .leaflet-control-attribution {
        font-size: 10px;
    }

    #hasilPencarianLokasi {
        max-height: 230px;
        overflow-y: auto;
    }

    .lokasi-map-help {
        font-size: .82rem;
    }

    @media (max-width: 575.98px) {
        #lokasiMap { height: 320px; }
    }
</style>

<div class="card border bg-light-subtle mt-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h2 class="h6 mb-1">Tentukan Titik Lokasi pada Peta</h2>
                <p class="text-secondary small mb-0">Tidak perlu mengetik koordinat. Cari alamat, klik peta, geser pin, atau gunakan GPS.</p>
            </div>
            <span class="badge text-bg-light border">OpenStreetMap</span>
        </div>

        <div id="formCariAlamatLokasi" class="row g-2 align-items-end" role="search">
            <div class="col-md">
                <label for="cariAlamatLokasi" class="form-label small fw-semibold">Cari nama tempat atau alamat</label>
                <input
                    type="search"
                    id="cariAlamatLokasi"
                    class="form-control"
                    maxlength="200"
                    placeholder="Contoh: Gedung, nama jalan, atau alamat lengkap"
                    autocomplete="off"
                >
            </div>
            <div class="col-md-auto d-grid">
                <button type="button" class="btn btn-primary" id="btnCariAlamatLokasi">
                    <span class="me-1" aria-hidden="true">⌕</span> Cari Alamat
                </button>
            </div>
        </div>

        <div id="hasilPencarianLokasi" class="list-group mt-2 d-none" aria-live="polite"></div>

        <div class="d-flex flex-wrap gap-2 mt-3 mb-2">
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnGpsLokasi">
                <span aria-hidden="true">◎</span> Gunakan Lokasi Saya (GPS)
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnHapusTitikLokasi">
                Hapus Titik Terpilih
            </button>
        </div>

        <div id="infoLokasi" class="small text-secondary mb-2" role="status" aria-live="polite">
            Pilih hasil pencarian atau klik titik yang sesuai pada peta. Pin dapat digeser untuk menyesuaikan posisi.
        </div>

        <div id="lokasiMap" aria-label="Peta pemilihan lokasi penempatan"></div>

        <div class="d-flex flex-wrap justify-content-between gap-2 mt-2 lokasi-map-help text-secondary">
            <span>Tip: letakkan pin pada gerbang atau titik masuk karyawan.</span>
            <span id="ringkasanKoordinatLokasi">Belum ada titik yang dipilih.</span>
        </div>
        <p class="small text-secondary mt-2 mb-0">
            Peta dan data pencarian alamat menggunakan OpenStreetMap. Pencarian dijalankan saat tombol Cari Alamat ditekan, bukan otomatis saat mengetik.
        </p>
    </div>
</div>

<script
    src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin="anonymous"
></script>

<script>
(function () {
    'use strict';

    const mapElement = document.getElementById('lokasiMap');
    const latitudeInput = document.getElementById('f_latitude');
    const longitudeInput = document.getElementById('f_longitude');
    const radiusInput = document.getElementById('f_radius_m');
    const addressInput = document.getElementById('f_address');
    const searchInput = document.getElementById('cariAlamatLokasi');
    const searchButton = document.getElementById('btnCariAlamatLokasi');
    const resultsElement = document.getElementById('hasilPencarianLokasi');
    const gpsButton = document.getElementById('btnGpsLokasi');
    const clearButton = document.getElementById('btnHapusTitikLokasi');
    const statusElement = document.getElementById('infoLokasi');
    const coordinateSummary = document.getElementById('ringkasanKoordinatLokasi');
    const geocodeUrl = @json(route('lokasi.geocode'));

    if (!mapElement || !latitudeInput || !longitudeInput) return;

    if (typeof L === 'undefined') {
        statusElement.textContent = 'Pustaka peta tidak berhasil dimuat. Periksa koneksi internet, lalu muat ulang halaman. Kolom koordinat tetap dapat diisi manual.';
        return;
    }

    const defaultCenter = [-2.5, 118];
    const savedLatitude = Number.parseFloat(latitudeInput.value);
    const savedLongitude = Number.parseFloat(longitudeInput.value);
    const hasSavedPoint = Number.isFinite(savedLatitude) && Number.isFinite(savedLongitude)
        && savedLatitude >= -90 && savedLatitude <= 90
        && savedLongitude >= -180 && savedLongitude <= 180;

    const map = L.map(mapElement, { scrollWheelZoom: true })
        .setView(hasSavedPoint ? [savedLatitude, savedLongitude] : defaultCenter, hasSavedPoint ? 16 : 5);

    const tileUrl = @json(config('services.openstreetmap.tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'));
    L.tileLayer(tileUrl, {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    let marker = null;
    let radiusCircle = null;

    function currentRadius() {
        const radius = Number.parseInt(radiusInput?.value ?? '200', 10);
        return Number.isFinite(radius) && radius > 0 ? radius : 200;
    }

    function updateCoordinateSummary(latitude, longitude) {
        coordinateSummary.textContent = Number(latitude).toFixed(7) + ', ' + Number(longitude).toFixed(7);
    }

    function updateRadiusCircle(latitude, longitude) {
        if (!radiusCircle) {
            radiusCircle = L.circle([latitude, longitude], {
                radius: currentRadius(),
                color: '#1d6fd8',
                weight: 2,
                fillColor: '#1d6fd8',
                fillOpacity: 0.12,
            }).addTo(map);
        } else {
            radiusCircle.setLatLng([latitude, longitude]);
            radiusCircle.setRadius(currentRadius());
        }
    }

    function setPoint(latitude, longitude, options = {}) {
        const lat = Number(latitude);
        const lng = Number(longitude);

        if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
            statusElement.textContent = 'Titik tidak valid. Pilih lokasi lain pada peta.';
            return;
        }

        latitudeInput.value = lat.toFixed(7);
        longitudeInput.value = lng.toFixed(7);
        updateCoordinateSummary(lat, lng);

        if (!marker) {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', function (event) {
                const point = event.target.getLatLng();
                setPoint(point.lat, point.lng, { message: 'Posisi pin berhasil diperbarui.' });
            });
        } else {
            marker.setLatLng([lat, lng]);
        }

        updateRadiusCircle(lat, lng);
        map.setView([lat, lng], Math.max(map.getZoom(), options.zoom || 16));

        if (options.address && addressInput) {
            addressInput.value = String(options.address).slice(0, 500);
        }

        statusElement.textContent = options.message || 'Titik lokasi dipilih. Koordinat sudah terisi otomatis.';
    }

    if (hasSavedPoint) {
        setPoint(savedLatitude, savedLongitude, { zoom: 16, message: 'Menampilkan titik lokasi yang tersimpan. Geser pin untuk mengubahnya.' });
    }

    map.on('click', function (event) {
        setPoint(event.latlng.lat, event.latlng.lng, { message: 'Titik dipilih dari peta. Koordinat sudah terisi otomatis.' });
    });

    if (radiusInput) {
        radiusInput.addEventListener('input', function () {
            if (radiusCircle) radiusCircle.setRadius(currentRadius());
        });
    }

    function showResults(items) {
        resultsElement.replaceChildren();
        resultsElement.classList.remove('d-none');

        if (!Array.isArray(items) || items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'list-group-item small text-secondary';
            empty.textContent = 'Alamat tidak ditemukan. Coba kata kunci lain atau pilih titik langsung pada peta.';
            resultsElement.appendChild(empty);
            return;
        }

        items.forEach(function (item) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'list-group-item list-group-item-action text-start small';
            button.textContent = item.display_name || 'Lokasi tanpa nama';
            button.addEventListener('click', function () {
                setPoint(item.lat, item.lon, {
                    zoom: 17,
                    address: item.display_name,
                    message: 'Alamat dipilih. Periksa kembali pin dan sesuaikan posisinya bila diperlukan.',
                });
                resultsElement.replaceChildren();
                resultsElement.classList.add('d-none');
            });
            resultsElement.appendChild(button);
        });
    }

    async function searchAddress() {
        const query = searchInput.value.trim();

        if (query.length < 3) {
            statusElement.textContent = 'Masukkan minimal 3 karakter untuk mencari alamat.';
            searchInput.focus();
            return;
        }

        searchButton.disabled = true;
        searchButton.textContent = 'Mencari…';
        resultsElement.replaceChildren();
        resultsElement.classList.add('d-none');
        statusElement.textContent = 'Sedang mencari alamat di Indonesia…';

        try {
            const url = new URL(geocodeUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url.toString(), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Pencarian alamat gagal. Silakan coba kembali.');
            }

            const places = data.results || [];
            showResults(places);
            statusElement.textContent = places.length === 0
                ? 'Alamat tidak ditemukan. Coba kata kunci lain atau pilih titik langsung pada peta.'
                : (data.cached ? 'Hasil pencarian diambil dari cache.' : 'Pilih salah satu hasil pencarian untuk menempatkan pin.');
        } catch (error) {
            statusElement.textContent = error.message || 'Pencarian gagal. Anda tetap bisa memilih titik pada peta atau memakai GPS.';
        } finally {
            searchButton.disabled = false;
            searchButton.innerHTML = '<span class="me-1" aria-hidden="true">⌕</span> Cari Alamat';
        }
    }

    searchButton.addEventListener('click', searchAddress);
    searchInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            searchAddress();
        }
    });

    gpsButton.addEventListener('click', function () {
        if (!navigator.geolocation) {
            statusElement.textContent = 'Browser ini tidak mendukung GPS. Anda dapat memilih titik pada peta.';
            return;
        }

        gpsButton.disabled = true;
        gpsButton.textContent = 'Mengambil GPS…';
        statusElement.textContent = 'Meminta izin lokasi dari browser…';

        navigator.geolocation.getCurrentPosition(function (position) {
            setPoint(position.coords.latitude, position.coords.longitude, {
                zoom: 17,
                message: 'Lokasi GPS berhasil diambil (akurasi sekitar ' + Math.round(position.coords.accuracy) + ' meter). Periksa kembali posisi pin.',
            });
            gpsButton.disabled = false;
            gpsButton.innerHTML = '<span aria-hidden="true">◎</span> Gunakan Lokasi Saya (GPS)';
        }, function (error) {
            const messages = {
                1: 'Izin lokasi ditolak. Izinkan akses lokasi pada browser untuk menggunakan GPS.',
                2: 'Lokasi perangkat tidak tersedia. Coba lagi atau pilih titik pada peta.',
                3: 'Pengambilan GPS melewati batas waktu. Coba lagi atau pilih titik pada peta.',
            };
            statusElement.textContent = messages[error.code] || 'GPS gagal mengambil lokasi. Pilih titik pada peta.';
            gpsButton.disabled = false;
            gpsButton.innerHTML = '<span aria-hidden="true">◎</span> Gunakan Lokasi Saya (GPS)';
        }, {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 30000,
        });
    });

    clearButton.addEventListener('click', function () {
        latitudeInput.value = '';
        longitudeInput.value = '';
        coordinateSummary.textContent = 'Belum ada titik yang dipilih.';
        if (marker) { map.removeLayer(marker); marker = null; }
        if (radiusCircle) { map.removeLayer(radiusCircle); radiusCircle = null; }
        map.setView(defaultCenter, 5);
        statusElement.textContent = 'Titik koordinat dihapus. Pilih titik baru jika lokasi ini menggunakan validasi GPS.';
    });

    if (addressInput && addressInput.value.trim() !== '') {
        searchInput.value = addressInput.value.trim().slice(0, 200);
    }

    window.setTimeout(function () { map.invalidateSize(); }, 250);
})();
</script>
