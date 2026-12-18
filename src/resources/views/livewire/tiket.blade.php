<div class="flex flex-col gap-6">
    <div>
        <h1 class="text-2xl font-semibold">Tiket Gangguan</h1>
        <p class="text-sm text-fw-redup">
            Alur: Baru → Ditugaskan → Dikerjakan → Selesai.
            MTTR saat ini <span class="font-semibold text-fw-teks">{{ $mttr }}</span>
            dari {{ $jumlahSelesai }} tiket selesai.
        </p>
    </div>

    @if ($pesanGalat)
        <p class="rounded-xl border border-red-300 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:text-red-400">{{ $pesanGalat }}</p>
    @endif

    @if ($pesan)
        <p class="rounded-xl border border-green-300 px-4 py-3 text-sm text-green-700 dark:border-green-800 dark:text-green-400">{{ $pesan }}</p>
    @endif

    @if (auth()->user()->isAdmin())
        <section class="rounded-2xl border p-4 border-fw-garis">
            <h2 class="font-semibold">Buat tiket dari peringatan aktif</h2>
            <div class="mt-3 flex flex-wrap gap-3">
                <div class="relative w-full max-w-md">
                    <input type="search" wire:model.live.debounce.300ms="cariPeringatan"
                        placeholder="Cari kode ONT atau DP, mis. ONT-MLW030402"
                        class="w-full rounded-xl border px-3 py-2 text-sm border-fw-garis bg-fw-panel2">
                    @if ($cariPeringatan !== '' && ! $peringatanId)
                        <div class="absolute z-10 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-fw-garis bg-fw-panel shadow-lg">
                            @forelse ($peringatanTanpaTiket as $peringatan)
                                <button type="button" wire:click="pilihPeringatan({{ $peringatan->id }}, '{{ $peringatan->ont->kode }}')"
                                    class="block w-full cursor-pointer px-3 py-2 text-left text-sm hover:bg-fw-hover">
                                    <span class="font-medium">{{ $peringatan->ont->kode }}</span>
                                    <span class="text-fw-redup">({{ $peringatan->ont->titikJaringan->nama }}) — {{ $peringatan->pesan }}</span>
                                </button>
                            @empty
                                <p class="px-3 py-2 text-sm text-fw-redup">Tidak ada peringatan cocok.</p>
                            @endforelse
                        </div>
                    @endif
                </div>
                <select wire:model="teknisiId" class="rounded-xl border px-3 py-2 text-sm border-fw-garis bg-fw-panel2">
                    <option value="">Belum ditugaskan</option>
                    @foreach ($daftarTeknisi as $teknisi)
                        <option value="{{ $teknisi->id }}">{{ $teknisi->name }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="buatTiket"
                    class="rounded-xl border px-4 py-2 text-sm font-medium border-fw-garis">
                    Buat Tiket
                </button>
            </div>
            @error('peringatanId') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        </section>
    @endif

    <div class="flex flex-col gap-3">
        @forelse ($daftarTiket as $tiket)
            <article class="rounded-2xl border p-4 border-fw-garis">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold">{{ $tiket->kode }}</span>
                    <span class="font-medium">{{ $tiket->ont->kode }}</span>
                    <span class="text-sm text-fw-redup">{{ $tiket->ont->titikJaringan->nama }}</span>
                    @php
                        $warna = ['baru' => 'border-red-300 text-red-700 dark:border-red-800 dark:text-red-400',
                            'ditugaskan' => 'border-yellow-300 text-yellow-700 dark:border-yellow-800 dark:text-yellow-400',
                            'dikerjakan' => 'border-sky-300 text-sky-700 dark:border-sky-800 dark:text-sky-400',
                            'selesai' => 'border-green-300 text-green-700 dark:border-green-800 dark:text-green-400',
                            'dibatalkan' => 'border-fw-garis text-fw-redup'][$tiket->status];
                        $label = ['baru' => 'Baru', 'ditugaskan' => 'Ditugaskan', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'][$tiket->status];
                    @endphp
                    <span class="rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $warna }}">{{ $label }}</span>
                    @if (! in_array($tiket->status, ['selesai', 'dibatalkan']) && $tiket->peringatan?->status === 'selesai')
                        <span class="rounded-full border border-green-300 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:border-green-800 dark:text-green-400">Peringatan sudah pulih</span>
                    @endif
                </div>
                <p class="mt-1 text-sm">{{ $tiket->masalah }}</p>
                <p class="mt-1 text-xs text-fw-redup">
                    Dibuat {{ $tiket->created_at->translatedFormat('j M Y, H.i') }} WIB
                    · Teknisi: {{ $tiket->teknisi?->name ?? 'belum ditugaskan' }}
                    @if ($tiket->selesai_pada)
                        · Selesai {{ $tiket->selesai_pada->translatedFormat('j M Y, H.i') }} WIB
                        ({{ $tiket->created_at->diffForHumans($tiket->selesai_pada, true) }})
                    @endif
                </p>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @if (auth()->user()->isAdmin() && in_array($tiket->status, ['baru', 'ditugaskan']))
                        <select wire:model="pilihanTeknisi.{{ $tiket->id }}" class="rounded-xl border px-3 py-1.5 text-sm border-fw-garis bg-fw-panel2">
                            <option value="">Pilih teknisi…</option>
                            @foreach ($daftarTeknisi as $teknisi)
                                <option value="{{ $teknisi->id }}">{{ $teknisi->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="tugaskan({{ $tiket->id }})"
                            class="rounded-xl border px-3 py-1.5 text-sm font-medium border-fw-garis">Tugaskan</button>
                        <button type="button" wire:click="batalkan({{ $tiket->id }})" wire:confirm="Batalkan tiket {{ $tiket->kode }}?"
                            class="rounded-xl border border-red-300 px-3 py-1.5 text-sm font-medium text-red-700 dark:border-red-800 dark:text-red-400">Batalkan</button>
                        @error("pilihanTeknisi.{$tiket->id}")
                            <p class="w-full text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    @endif
                    @if ($tiket->status === 'ditugaskan' && (auth()->user()->isAdmin() || $tiket->teknisi_id === auth()->id()))
                        <button type="button" wire:click="kerjakan({{ $tiket->id }})"
                            class="rounded-xl border px-3 py-1.5 text-sm font-medium border-fw-garis">Mulai Kerjakan</button>
                    @endif
                    @if (($tiket->status === 'dikerjakan' || ($tiket->status === 'ditugaskan' && $tiket->peringatan?->status === 'selesai')) && (auth()->user()->isAdmin() || $tiket->teknisi_id === auth()->id()))
                        <button type="button" wire:click="selesaikan({{ $tiket->id }})"
                            class="rounded-xl border border-green-300 px-3 py-1.5 text-sm font-medium text-green-700 dark:border-green-800 dark:text-green-400">Selesaikan</button>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-sm text-fw-redup">Belum ada tiket.</p>
        @endforelse
    </div>
</div>
