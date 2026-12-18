<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold">Peta Jaringan</h1>
        <p class="text-sm text-fw-redup">
            Jaringan FTTH Melawai/Wijaya dari KML asli — {{ $jumlahDp }} DP/ODP, {{ $titik->count() }} titik, {{ $jalur->count() }} jalur kabel.
            Warna cincin DP mengikuti status ONT terburuk di bawahnya. Klik titik untuk detail.
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-4 text-sm">
        @foreach (['POP', 'RK', 'DP', 'Closure', 'Pole', 'Lainnya'] as $jenis)
            <label class="flex items-center gap-1.5">
                <input type="checkbox" checked data-filter-jenis="{{ $jenis }}" class="rounded">
                {{ $jenis }}
            </label>
        @endforeach
        <label class="flex items-center gap-1.5">
            <input type="checkbox" checked id="tampil-jalur" class="rounded">
            Jalur kabel
        </label>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <div wire:ignore class="overflow-hidden rounded-2xl border xl:col-span-2 border-fw-garis">
            <div id="peta-fiberwatch" class="h-140 w-full"></div>
        </div>
        <aside class="rounded-2xl border p-4 border-fw-garis">
            <h2 class="font-semibold">Detail titik</h2>
            <div id="detail-titik" class="mt-2 text-sm text-fw-redup">
                Klik salah satu titik di peta untuk melihat detailnya. DP menampilkan daftar ONT beserta Rx dan statusnya.
            </div>
        </aside>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (() => {
            const titik = @js($titik);
            const jalur = @js($jalur);
            const warnaJenis = { POP: '#38bdf8', RK: '#f472b6', DP: '#22c55e', Closure: '#f59e0b', Pole: '#94a3b8', Lainnya: '#cbd5e1' };
            const warnaStatus = { normal: '#22c55e', warning: '#eab308', kritis: '#ef4444', los: '#a78bfa', offline: '#64748b' };
            const labelStatus = { normal: 'Normal', warning: 'Warning', kritis: 'Kritis', los: 'LOS', offline: 'Offline' };
            const fmt = (n) => n === null || n === undefined ? '-' : Number(n).toFixed(1).replace('.', ',');

            const peta = L.map('peta-fiberwatch');
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri — Source: Esri, OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(peta);

            const lapisanJalur = L.layerGroup().addTo(peta);
            for (const j of jalur) {
                const tebal = j.core ? Math.min(7, 1.5 + Math.log2(j.core)) : 2;
                L.polyline(j.koordinat, { color: '#0ea5e9', weight: tebal, opacity: 0.75 })
                    .bindTooltip(`${j.nama}${j.core ? ' — ' + j.core + ' core' : ''}`)
                    .addTo(lapisanJalur);
            }

            const lapisanJenis = {};
            const semuaKoordinat = [];
            for (const t of titik) {
                semuaKoordinat.push([t.lat, t.lng]);
                if (!lapisanJenis[t.jenis]) lapisanJenis[t.jenis] = L.layerGroup().addTo(peta);
                const cincin = t.jenis === 'DP' && t.status ? warnaStatus[t.status] : warnaJenis[t.jenis];
                const marker = L.circleMarker([t.lat, t.lng], {
                    radius: t.jenis === 'POP' || t.jenis === 'RK' ? 9 : t.jenis === 'DP' ? 6 : 4,
                    color: cincin,
                    weight: 3,
                    fillColor: warnaJenis[t.jenis],
                    fillOpacity: 0.9,
                }).bindTooltip(`${t.nama} (${t.jenis})`);
                marker.on('click', () => tampilDetail(t));
                marker.addTo(lapisanJenis[t.jenis]);
            }
            if (semuaKoordinat.length) peta.fitBounds(semuaKoordinat, { padding: [24, 24] });

            function tampilDetail(t) {
                const el = document.getElementById('detail-titik');
                let html = `<p class="text-base font-semibold text-fw-teks">${t.nama}</p>
                    <p>Jenis: ${t.jenis} · Kode: ${t.kode}</p>
                    <p>Koordinat: ${t.lat.toFixed(6)}, ${t.lng.toFixed(6)}</p>`;
                if (t.folder) html += `<p>Folder KML: ${t.folder}</p>`;
                if (t.keterangan) html += `<p>Keterangan: ${t.keterangan}</p>`;
                if (t.ont && t.ont.length) {
                    html += `<h3 class="mt-4 font-semibold text-fw-teks">ONT di DP ini (${t.ont.length})</h3><ul class="mt-2 flex flex-col gap-2">`;
                    for (const o of t.ont) {
                        html += `<li class="rounded-xl border p-3 border-fw-garis">
                            <span class="font-medium text-fw-teks">${o.kode}</span>
                            <span class="ml-2 rounded-full border px-2 py-0.5 text-xs" style="border-color:${warnaStatus[o.status]};color:${warnaStatus[o.status]}">${labelStatus[o.status]}</span>
                            <br>Rx ${fmt(o.rx)} dBm · Tx ${fmt(o.tx)} dBm · ↓ ${fmt(o.dl)} Mbps · ↑ ${fmt(o.ul)} Mbps
                        </li>`;
                    }
                    html += '</ul>';
                }
                el.innerHTML = html;
            }

            document.querySelectorAll('[data-filter-jenis]').forEach((kotak) => {
                kotak.addEventListener('change', () => {
                    const lapisan = lapisanJenis[kotak.dataset.filterJenis];
                    if (!lapisan) return;
                    if (kotak.checked) lapisan.addTo(peta); else peta.removeLayer(lapisan);
                });
            });
            document.getElementById('tampil-jalur').addEventListener('change', (e) => {
                if (e.target.checked) lapisanJalur.addTo(peta); else peta.removeLayer(lapisanJalur);
            });
        })();
    </script>
</div>
