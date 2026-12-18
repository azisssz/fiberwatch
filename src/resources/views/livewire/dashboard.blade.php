<div class="flex flex-col gap-6" wire:poll.5s="segarkanTraffic">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Dashboard FiberWatch</h1>
            <p class="text-sm text-fw-redup">
                Monitoring ONT/ODP FTTH area Melawai/Wijaya — {{ $totalOnt }} ONT di {{ $totalDp }} DP/ODP.
                Data ONT simulasi, peta jaringan dari KML asli.
            </p>
        </div>
        <span class="rounded-full border px-3 py-1 text-xs font-medium border-fw-garis">
            {{ auth()->user()->name }} · {{ auth()->user()->role->label() }}
        </span>
    </div>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-2xl border border-t-[3px] border-fw-garis border-t-fw-aksen bg-fw-panel p-4">
            <p class="text-xs text-fw-redup">Total ONT</p>
            <p class="mt-1 text-2xl font-bold">{{ $totalOnt }}</p>
        </div>
        @foreach (['normal' => ['Normal', 'border-t-green-500'], 'warning' => ['Warning', 'border-t-yellow-500'], 'kritis' => ['Kritis', 'border-t-red-500'], 'los' => ['LOS', 'border-t-violet-400'], 'offline' => ['Offline', 'border-t-slate-500']] as $status => [$label, $garisAtas])
            <div class="rounded-2xl border border-t-[3px] border-fw-garis bg-fw-panel p-4 {{ $garisAtas }}">
                <p class="text-xs text-fw-redup">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold">{{ $ringkasan[$status] }}</p>
            </div>
        @endforeach
    </div>

    <p class="text-sm text-fw-redup">
        Total traffic saat ini {{ number_format($totalTraffic, 1, ',', '.') }} Mbps, diperbarui tiap 5 detik.
        Ambang kritis: Rx &lt; -27 dBm.
    </p>

    <div class="flex flex-wrap gap-3">
        <input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari kode ONT atau DP, mis. MLW 030304"
            class="w-full max-w-sm rounded-xl border px-3 py-2 text-sm border-fw-garis bg-fw-panel2">
        <select wire:model.live="filterStatus"
            class="rounded-xl border px-3 py-2 text-sm border-fw-garis bg-fw-panel2">
            <option value="">Semua status</option>
            <option value="normal">Normal</option>
            <option value="warning">Warning</option>
            <option value="kritis">Kritis</option>
            <option value="los">LOS</option>
            <option value="offline">Offline</option>
        </select>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-fw-garis bg-fw-panel">
        <table class="w-full text-left text-sm">
            <thead class="border-b text-xs uppercase tracking-wide text-fw-redup border-fw-garis">
                <tr>
                    <th class="px-4 py-3 font-medium">ONT</th>
                    <th class="px-4 py-3 font-medium">DP/ODP</th>
                    <th class="px-4 py-3 font-medium">Rx (dBm)</th>
                    <th class="px-4 py-3 font-medium">Tx (dBm)</th>
                    <th class="px-4 py-3 font-medium">Download</th>
                    <th class="px-4 py-3 font-medium">Upload</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarOnt as $ont)
                    <tr class="border-b border-fw-garis last:border-0">
                        <td class="px-4 py-3 font-medium">{{ $ont->kode }}</td>
                        <td class="px-4 py-3">{{ $ont->titikJaringan->nama }}</td>
                        <td class="px-4 py-3">{{ $ont->rx === null ? '-' : number_format($ont->rx, 1, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $ont->tx === null ? '-' : number_format($ont->tx, 1, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ number_format($ont->dl, 1, ',', '.') }} Mbps</td>
                        <td class="px-4 py-3">{{ number_format($ont->ul, 1, ',', '.') }} Mbps</td>
                        <td class="px-4 py-3">
                            @php
                                $warna = [
                                    'normal' => 'border-green-300 text-green-700 dark:border-green-800 dark:text-green-400',
                                    'warning' => 'border-yellow-300 text-yellow-700 dark:border-yellow-800 dark:text-yellow-400',
                                    'kritis' => 'border-red-300 text-red-700 dark:border-red-800 dark:text-red-400',
                                    'los' => 'border-violet-300 text-violet-700 dark:border-violet-800 dark:text-violet-400',
                                    'offline' => 'border-fw-garis text-fw-redup',
                                ][$ont->status()];
                                $labelStatus = ['normal' => 'Normal', 'warning' => 'Warning', 'kritis' => 'Kritis', 'los' => 'LOS', 'offline' => 'Offline'][$ont->status()];
                            @endphp
                            <span class="rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $warna }}">{{ $labelStatus }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-fw-redup">Tidak ada ONT yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-fw-redup">
        <p>Menampilkan {{ $daftarOnt->count() }} dari {{ $totalHasil }} ONT · halaman {{ $halaman }} dari {{ $totalHalaman }}</p>
        <div class="flex gap-2">
            <button type="button" wire:click="halamanSebelumnya" @disabled($halaman <= 1)
                class="rounded-xl border px-3 py-1.5 font-medium disabled:opacity-40 border-fw-garis">Sebelumnya</button>
            <button type="button" wire:click="halamanBerikutnya" @disabled($halaman >= $totalHalaman)
                class="rounded-xl border px-3 py-1.5 font-medium disabled:opacity-40 border-fw-garis">Berikutnya</button>
        </div>
    </div>
</div>
