document.addEventListener('DOMContentLoaded', async () => {
    const semuaHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    let hariAktif = 'Semua';
    let rutePetaAktif = null;
    let peta = null;
    let layerRute = null;
    let renderPetaToken = 0;
    const roadGeometryCache = {};
    let dataPublik = {
        total_truk: 0,
        total_titik_lokasi: 0,
        total_kecamatan: 0,
        total_desa: 0,
        jadwal_rute: [],
        cakupan_per_kecamatan: []
    };

    const jadwalContainer = document.getElementById('daftarJadwalRute');
    const jadwalSearchInput = document.getElementById('inputCariJadwal');
    const dayTabsWrap = document.getElementById('dayTabs');
    const wilayahContainer = document.getElementById('daftarKecamatan');
    const wilayahSearchInput = document.getElementById('inputCariKecamatan');

    function setStatAngka(id, nilai) {
        const el = document.getElementById(id);
        if (!el) return;
        const angka = Number(nilai);
        el.textContent = Number.isFinite(angka) ? String(angka) : '0';
    }

    function renderStats() {
        setStatAngka('statTotalTruk', dataPublik.total_truk);
        setStatAngka('statTotalTitikLokasi', dataPublik.total_titik_lokasi);
        setStatAngka('statTotalKecamatan', dataPublik.total_kecamatan);
        setStatAngka('statTotalDesa', dataPublik.total_desa);
    }

    function getJadwalTersaring() {
        const keyword = String(jadwalSearchInput ? jadwalSearchInput.value : '').trim().toLowerCase();
        const jadwal = Array.isArray(dataPublik.jadwal_rute) ? dataPublik.jadwal_rute : [];
        return jadwal.filter((item) => {
            const hariList = Array.isArray(item.hari_operasi) ? item.hari_operasi : [];
            const matchHari = hariAktif === 'Semua' || hariList.includes(hariAktif);
            if (!matchHari) return false;
            if (!keyword) return true;
            const teksCari = [item.kode_rute, item.nama_rute, item.kecamatan, item.cakupan_ringkas, ...hariList].filter(Boolean).join(' ').toLowerCase();
            return teksCari.includes(keyword);
        });
    }

    function initPeta() {
        const el = document.getElementById('petaPublik');
        if (!el || typeof L === 'undefined') {
            return;
        }
        if (peta) { setTimeout(() => peta.invalidateSize(), 60); return; }
        peta = L.map(el, { scrollWheelZoom: true }).setView([-6.8364, 108.2274], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(peta);
        layerRute = L.layerGroup().addTo(peta);
    }

    async function getRoadGeometry(latlngs) {
        if (!Array.isArray(latlngs) || latlngs.length < 2) return latlngs;
        const coordString = latlngs.map((c) => `${c[1]},${c[0]}`).join(';');
        if (roadGeometryCache[coordString]) return roadGeometryCache[coordString];
        const url = `https://router.project-osrm.org/route/v1/driving/${coordString}?overview=full&geometries=geojson`;
        try {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 12000);
            let res;
            try { res = await fetch(url, { signal: controller.signal }); }
            finally { clearTimeout(timeoutId); }
            if (!res.ok) throw new Error('OSRM error');
            const data = await res.json();
            if (data.routes && data.routes[0] && data.routes[0].geometry && Array.isArray(data.routes[0].geometry.coordinates)) {
                const road = data.routes[0].geometry.coordinates.map((c) => [c[1], c[0]]);
                roadGeometryCache[coordString] = road;
                return road;
            }
        } catch (_) { /* fallback ke garis lurus */ }
        return latlngs;
    }

    async function renderPeta(filtered) {
        if (!peta || !layerRute) return;
        const token = ++renderPetaToken;
        layerRute.clearLayers();

        const items = Array.isArray(filtered) ? filtered : [];
        if (rutePetaAktif && !items.some((r) => String(r.id || r.kode_rute) === String(rutePetaAktif))) {
            rutePetaAktif = null;
        }

        const tampil = rutePetaAktif ? items.filter((r) => String(r.id || r.kode_rute) === String(rutePetaAktif)) : items;
        const bounds = [];

        for (const rute of tampil) {
            if (token !== renderPetaToken) return;
            const titik = (Array.isArray(rute.titik) ? rute.titik : [])
                .filter((t) => Number.isFinite(Number(t.lat)) && Number.isFinite(Number(t.lng)));
            if (!titik.length) continue;
            const latlngs = titik.map((t) => [Number(t.lat), Number(t.lng)]);
            const warna = '#069cf9';

            const statusOp = String(rute.status_operasional || 'aktif');
            const warnaGaris = statusOp === 'nonaktif' ? '#9ca3af' : (statusOp === 'dicover' ? '#f59e0b' : warna);
            const dash = statusOp === 'nonaktif' ? '8 10' : null;
            if (latlngs.length > 1) {
                const road = await getRoadGeometry(latlngs);
                if (token !== renderPetaToken) return;
                L.polyline(road, { color: '#ffffff', weight: 6, opacity: 0.9, lineJoin: 'round' }).addTo(layerRute);
                L.polyline(road, { color: warnaGaris, weight: 4, opacity: 0.95, lineJoin: 'round', dashArray: dash }).addTo(layerRute);
            }

            titik.forEach((t, idx) => {
                const isTPA = String(t.tipe || '').toUpperCase() === 'TPA';
                const marker = L.circleMarker([Number(t.lat), Number(t.lng)], {
                    radius: isTPA ? 8 : 6,
                    color: '#fff',
                    weight: 2,
                    fillColor: isTPA ? '#dc2626' : warnaGaris,
                    fillOpacity: 0.95
                }).addTo(layerRute);
                const statusInfo = statusOp === 'dicover' ? `<br><span style="color:#92400e">Diganti: ${String(rute.nama_supir || '-')}</span>` : (statusOp === 'nonaktif' ? `<br><span style="color:#991b1b">Rute nonaktif (${String(rute.status_gangguan || 'gangguan')})</span>` : '');
                marker.bindPopup(
                    `<strong>${(idx + 1)}. ${String(t.nama || '-')}</strong><br>` +
                    `${String(t.desa || '-')}, ${String(t.kec || '-')}<br>` +
                    `<span style="color:#536860">${String(rute.kode_rute || '')} - ${String(rute.nama_rute || '')}</span>${statusInfo}`
                );
                bounds.push([Number(t.lat), Number(t.lng)]);
            });
        }

        if (token !== renderPetaToken) return;

        if (bounds.length) {
            peta.fitBounds(bounds, { padding: [24, 24], maxZoom: 14 });
        } else {
            peta.setView([-6.8364, 108.2274], 11);
        }

        setTimeout(() => peta.invalidateSize(), 60);
    }

    function renderJadwal() {
        if (!jadwalContainer) return;
        jadwalContainer.innerHTML = '';
        const filtered = getJadwalTersaring();

        if (rutePetaAktif && !filtered.some((r) => String(r.id || r.kode_rute) === String(rutePetaAktif))) {
            rutePetaAktif = null;
        }
        renderPeta(filtered);

        if (!filtered.length) {
            const empty = document.createElement('div');
            empty.className = 'empty-state';
            empty.textContent = hariAktif === 'Semua'
                ? 'Tidak ada jadwal rute yang sesuai dengan pencarian.'
                : `Tidak ada jadwal rute pengangkutan pada hari ${hariAktif} untuk kata kunci tersebut.`;
            jadwalContainer.appendChild(empty);
            return;
        }

        filtered.forEach((item) => {
            const id = String(item.id || item.kode_rute || '');
            const statusOp = String(item.status_operasional || 'aktif');
            const card = document.createElement('article');
            card.className = 'jadwal-item jadwal-item--clickable'
                + (rutePetaAktif === id ? ' is-selected' : '')
                + (statusOp === 'nonaktif' ? ' is-nonaktif' : '')
                + (statusOp === 'dicover' ? ' is-dicover' : '');
            card.setAttribute('role', 'button');
            card.setAttribute('tabindex', '0');
            card.setAttribute('aria-pressed', rutePetaAktif === id ? 'true' : 'false');
            card.title = 'Klik untuk menampilkan rute di peta';

            const top = document.createElement('div');
            top.className = 'jadwal-item__top';
            const code = document.createElement('div');
            code.className = 'jadwal-code';
            code.textContent = item.kode_rute || 'RUTE';
            top.appendChild(code);
            if (statusOp !== 'aktif') {
                const badge = document.createElement('span');
                badge.className = 'jadwal-status jadwal-status--' + statusOp;
                badge.textContent = statusOp === 'dicover' ? 'Diganti Armada' : 'Nonaktif';
                top.appendChild(badge);
            }

            const title = document.createElement('h3');
            title.className = 'jadwal-title';
            title.textContent = item.nama_rute || 'Rute Tanpa Nama';

            const meta = document.createElement('p');
            meta.className = 'jadwal-meta';
            const kec = item.kecamatan || '-';
            const cakupan = item.cakupan_ringkas || '-';
            meta.textContent = `${kec} - ${cakupan}`;

            const details = document.createElement('div');
            details.className = 'jadwal-details';
            const rows = [
                ['Supir', item.nama_supir || '-'],
                ['No. HP', item.no_hp || '-'],
                ['Jenis Truk', item.jenis_truk || '-'],
                ['No. Polisi', item.no_polisi || '-'],
                ['Ritasi', item.ritasi || '-']
            ];
            if (statusOp === 'dicover' && item.armada_asli) rows.push(['Armada Asli', item.armada_asli]);
            if (statusOp === 'nonaktif' && item.status_gangguan) rows.push(['Gangguan', item.status_gangguan]);
            rows.forEach(([label, value]) => {
                const row = document.createElement('div');
                row.className = 'detail-row';
                const l = document.createElement('span');
                l.textContent = label;
                const v = document.createElement('strong');
                v.textContent = String(value);
                row.append(l, v);
                details.appendChild(row);
            });

            const pilih = () => {
                rutePetaAktif = rutePetaAktif === id ? null : id;
                renderJadwal();
                const mapEl = document.getElementById('petaPublik');
                if (rutePetaAktif && mapEl) mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            };
            card.addEventListener('click', pilih);
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pilih(); }
            });

            card.append(top, title, meta, details);
            jadwalContainer.appendChild(card);
        });
    }

    function renderWilayah(items) {
        if (!wilayahContainer) return;
        wilayahContainer.innerHTML = '';
        if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'empty-state';
            empty.textContent = 'Tidak ada data kecamatan atau desa yang cocok dengan pencarian.';
            wilayahContainer.appendChild(empty);
            return;
        }

        items.forEach((item) => {
            const card = document.createElement('article');
            card.className = 'wilayah-item';
            const top = document.createElement('div');
            top.className = 'wilayah-item__top';
            const title = document.createElement('h3');
            title.className = 'wilayah-item__title';
            title.textContent = item.kecamatan || '-';
            const badge = document.createElement('span');
            badge.className = 'badge-aktif';
            badge.textContent = item.status_layanan || 'Aktif';
            top.append(title, badge);

            const meta = document.createElement('div');
            meta.className = 'wilayah-item__meta';
            meta.textContent = `${Number(item.jumlah_truk || 0)} Armada - ${Number(item.jumlah_desa || 0)} Desa Tercover`;

            const tagsWrap = document.createElement('div');
            tagsWrap.className = 'desa-tags';
            (Array.isArray(item.desa_tercover) ? item.desa_tercover : []).forEach((namaDesa) => {
                const tag = document.createElement('span');
                tag.className = 'desa-tag';
                tag.textContent = String(namaDesa);
                tagsWrap.appendChild(tag);
            });

            card.append(top, meta, tagsWrap);
            wilayahContainer.appendChild(card);
        });
    }

    if (dayTabsWrap) {
        dayTabsWrap.addEventListener('click', (event) => {
            const btn = event.target.closest('.day-tab');
            if (!btn) return;
            hariAktif = btn.dataset.day || 'Semua';
            dayTabsWrap.querySelectorAll('.day-tab').forEach((tab) => {
                const aktif = tab === btn;
                tab.classList.toggle('is-active', aktif);
                tab.setAttribute('aria-selected', aktif ? 'true' : 'false');
            });
            renderJadwal();
        });
    }

    if (jadwalSearchInput) jadwalSearchInput.addEventListener('input', renderJadwal);

    if (wilayahSearchInput) {
        wilayahSearchInput.addEventListener('input', (event) => {
            const keyword = String(event.target.value || '').trim().toLowerCase();
            const cakupan = Array.isArray(dataPublik.cakupan_per_kecamatan) ? dataPublik.cakupan_per_kecamatan : [];
            if (!keyword) { renderWilayah(cakupan); return; }
            renderWilayah(cakupan.filter((item) => {
                const kecMatch = String(item.kecamatan || '').toLowerCase().includes(keyword);
                const desaList = Array.isArray(item.desa_tercover) ? item.desa_tercover : [];
                return kecMatch || desaList.some((d) => String(d).toLowerCase().includes(keyword));
            }));
        });
    }

    async function muatPublik() {
        try {
            const res = await fetch('/api/publik', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            if (json && typeof json === 'object') dataPublik = { ...dataPublik, ...json };
        } catch (_) {
            // Biarkan nilai default 0; publik tetap render.
        }
        initPeta();
        renderStats();
        renderJadwal();
        renderWilayah(Array.isArray(dataPublik.cakupan_per_kecamatan) ? dataPublik.cakupan_per_kecamatan : []);
    }

    await muatPublik();
});