<div class="flex flex-col gap-6" wire:poll.15s>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Peringatan</h1>
            <p class="text-sm text-fw-redup">
                {{ $aktif->total() }} peringatan aktif — Rx &lt; -27 dBm, LOS, dan ONT offline.
                Log notifikasi berformat Telegram (simulasi, belum terkirim ke Telegram asli).
            </p>
        </div>
        @if (auth()->user()->isAdmin())
            <button type="button" wire:click="jalankanSimulator"
                class="rounded-xl border px-4 py-2 text-sm font-medium border-fw-garis">
                Jalankan Simulator
            </button>
        @endif
    </div>

    @if ($pesanTiket)
        <p class="rounded-xl border border-green-300 px-4 py-3 text-sm text-green-700 dark:border-green-800 dark:text-green-400">
            {{ $pesanTiket }}
        </p>
    @endif

    @if ($pesanSimulasi)
        <p class="rounded-xl border border-green-300 px-4 py-3 text-sm text-green-700 dark:border-green-800 dark:text-green-400">
            {{ $pesanSimulasi }}
        </p>
    @endif

    <div class="grid gap-4 xl:grid-cols-2">
        <section class="flex flex-col gap-3">
            <h2 class="font-semibold">Peringatan aktif</h2>
            @forelse ($aktif as $peringatan)
                @php
                    $gaya = [
                        'kritis' => ['border-l-red-500', 'bg-red-500/15 text-red-500', 'Kritis'],
                        'los' => ['border-l-violet-400', 'bg-violet-400/15 text-violet-400', 'LOS'],
                        'offline' => ['border-l-slate-500', 'bg-slate-500/20 text-slate-400', 'Offline'],
                    ][$peringatan->jenis];
                @endphp
                <article class="rounded-2xl border border-l-4 border-fw-garis bg-fw-panel p-4 {{ $gaya[0] }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold">{{ $peringatan->ont->kode }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $gaya[1] }}">{{ $gaya[2] }}</span>
                    </div>
                    <p class="mt-1.5 text-sm text-fw-redup">
                        DP/ODP {{ $peringatan->ont->titikJaringan->nama }} · Rx {{ $peringatan->ont->rx !== null ? number_format((float) $peringatan->ont->rx, 1, ',', '.') . ' dBm' : '—' }}
                    </p>
                    <p class="mt-0.5 text-sm text-fw-redup">{{ $peringatan->pesan }}</p>
                    @if (auth()->user()->isAdmin())
                        <div class="mt-3">
                            @if ($peringatan->tiket_berjalan > 0)
                                <button type="button" disabled
                                    class="cursor-not-allowed rounded-lg bg-fw-hover px-3 py-1.5 text-[13px] font-medium text-fw-redup opacity-70">
                                    Tiket Sudah Ada
                                </button>
                            @else
                                <button type="button" wire:click="buatTiket({{ $peringatan->id }})"
                                    class="cursor-pointer rounded-lg bg-fw-aksen px-3 py-1.5 text-[13px] font-bold text-fw-aksen-gelap">
                                    Buat Tiket
                                </button>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <p class="text-sm text-fw-redup">Tidak ada peringatan aktif. Jaringan sehat.</p>
            @endforelse
            {{ $aktif->links() }}
        </section>

        <section class="flex flex-col gap-3">
            <h2 class="font-semibold">Log notifikasi Telegram (simulasi)</h2>
            @forelse ($aktif->take(10) as $peringatan)
                <article class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm dark:border-sky-900 dark:bg-sky-950">
                    <p class="font-semibold">🚨 [FiberWatch] Peringatan Gangguan</p>
                    <p class="mt-1">ONT: {{ $peringatan->ont->kode }} ({{ $peringatan->ont->titikJaringan->nama }})</p>
                    <p>{{ $peringatan->pesan }}</p>
                    <p class="mt-1 text-xs text-fw-redup">
                        {{ $peringatan->terdeteksi_pada->translatedFormat('j M Y, H.i') }} WIB · simulasi — belum terkirim ke Telegram
                    </p>
                </article>
            @empty
                <p class="text-sm text-fw-redup">Belum ada notifikasi.</p>
            @endforelse

            @if ($selesai->isNotEmpty())
                <h2 class="mt-4 font-semibold">Baru pulih</h2>
                @foreach ($selesai as $peringatan)
                    <p class="text-sm text-fw-redup">
                        ✓ {{ $peringatan->ont->kode }} — pulih {{ $peringatan->diselesaikan_pada?->translatedFormat('j M Y, H.i') }} WIB
                    </p>
                @endforeach
            @endif
        </section>
    </div>
</div>
