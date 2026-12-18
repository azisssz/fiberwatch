<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Analisis Gangguan</h1>
            <p class="text-sm text-fw-redup">
                {{ $total }} data gangguan sintetis · rata-rata durasi {{ $rataDurasi }} jam.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 print:hidden">
            <select wire:model.live="bulan" class="rounded-xl border px-3 py-2 text-sm border-fw-garis bg-fw-panel2">
                <option value="">Semua periode</option>
                @foreach ($daftarBulan as $periode)
                    <option value="{{ $periode }}">{{ \Illuminate\Support\Carbon::parse($periode . '-01')->translatedFormat('F Y') }}</option>
                @endforeach
            </select>
            <button type="button" wire:click="eksporCsv"
                class="rounded-xl border px-4 py-2 text-sm font-medium border-fw-garis">Ekspor CSV</button>
            <button type="button" onclick="window.print()"
                class="rounded-xl border px-4 py-2 text-sm font-medium border-fw-garis">Cetak / PDF</button>
        </div>
    </div>

    <section class="rounded-2xl border p-4 border-fw-garis">
        <h2 class="font-semibold">Gangguan per Penyebab</h2>
        <div class="relative mt-3 h-72" wire:ignore>
            <canvas id="grafik-penyebab"></canvas>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border p-4 border-fw-garis">
            <h2 class="font-semibold">Rekap Penyebab</h2>
            <table class="mt-3 w-full text-sm">
                <thead><tr class="text-left text-fw-redup">
                    <th class="py-1 font-medium">Penyebab</th><th class="font-medium">Jumlah</th><th class="font-medium">Rata-rata durasi</th>
                </tr></thead>
                <tbody>
                    @foreach ($rekapPenyebab as $baris)
                        <tr class="border-t border-fw-garis">
                            <td class="py-1.5">{{ $baris->penyebab }}</td>
                            <td>{{ $baris->jumlah }}</td>
                            <td>{{ $baris->rata_durasi }} jam</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rounded-2xl border p-4 border-fw-garis">
            <h2 class="font-semibold">DP Paling Sering Terganggu</h2>
            <table class="mt-3 w-full text-sm">
                <thead><tr class="text-left text-fw-redup">
                    <th class="py-1 font-medium">DP/ODP</th><th class="font-medium">Jumlah</th>
                </tr></thead>
                <tbody>
                    @foreach ($rekapDp as $baris)
                        <tr class="border-t border-fw-garis">
                            <td class="py-1.5">{{ $baris->dp_nama }}</td>
                            <td>{{ $baris->jumlah }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>

    <section class="rounded-2xl border p-4 border-fw-garis">
        <h2 class="font-semibold">Rekap per Periode</h2>
        <table class="mt-3 w-full text-sm">
            <thead><tr class="text-left text-fw-redup">
                <th class="py-1 font-medium">Periode</th><th class="font-medium">Jumlah gangguan</th>
            </tr></thead>
            <tbody>
                @foreach ($rekapPeriode as $baris)
                    <tr class="border-t border-fw-garis">
                        <td class="py-1.5">{{ \Illuminate\Support\Carbon::parse($baris->periode . '-01')->translatedFormat('F Y') }}</td>
                        <td>{{ $baris->jumlah }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    @assets
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    @endassets

    @script
    <script>
        const label = @json($rekapPenyebab->pluck('penyebab'));
        const data = @json($rekapPenyebab->pluck('jumlah'));
        const grafik = new Chart(document.getElementById('grafik-penyebab'), {
            type: 'bar',
            data: { labels: label, datasets: [{ label: 'Jumlah gangguan', data: data,
                backgroundColor: 'rgba(251, 113, 133, 0.55)', borderColor: 'rgb(251, 113, 133)', borderWidth: 1 }] },
            options: { responsive: true, maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } },
        });

        window.addEventListener('grafik-diperbarui', (event) => {
            grafik.data.labels = event.detail.label;
            grafik.data.datasets[0].data = event.detail.data;
            grafik.update();
        });
    </script>
    @endscript
</div>
