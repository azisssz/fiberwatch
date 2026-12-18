<?php

namespace App\Livewire;

use App\Models\Peringatan as PeringatanModel;
use App\Models\Tiket;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Peringatan FiberWatch')]
class Peringatan extends Component
{
    use WithPagination;

    public ?string $pesanSimulasi = null;

    public ?string $pesanTiket = null;

    public function jalankanSimulator(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        abort_unless($user?->isAdmin(), 403);

        Artisan::call('fiberwatch:simulasi');
        $this->pesanSimulasi = trim(Artisan::output());
    }

    public function buatTiket(int $peringatanId): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        abort_unless($user?->isAdmin(), 403);

        $peringatan = PeringatanModel::where('status', 'aktif')->findOrFail($peringatanId);

        if ($peringatan->tiket()->whereNotIn('status', ['selesai', 'dibatalkan'])->exists()) {
            $this->pesanTiket = 'Peringatan ini sudah punya tiket berjalan.';

            return;
        }

        $nomor = (int) substr((string) Tiket::max('kode'), 4) + 1;
        $kode = 'TKT-' . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);

        Tiket::create([
            'kode' => $kode,
            'ont_id' => $peringatan->ont_id,
            'peringatan_id' => $peringatan->id,
            'teknisi_id' => null,
            'masalah' => $peringatan->pesan,
            'status' => 'baru',
        ]);

        $this->pesanTiket = "Tiket {$kode} dibuat. Tugaskan ke teknisi di halaman Tiket.";
    }

    public function render()
    {
        return view('livewire.peringatan', [
            'aktif' => PeringatanModel::with('ont.titikJaringan')
                ->withCount(['tiket as tiket_berjalan' => fn($q) => $q->whereNotIn('status', ['selesai', 'dibatalkan'])])
                ->where('status', 'aktif')
                ->orderByDesc('terdeteksi_pada')
                ->paginate(10, pageName: 'peringatan'),
            'selesai' => PeringatanModel::with('ont.titikJaringan')
                ->where('status', 'selesai')
                ->orderByDesc('diselesaikan_pada')
                ->limit(10)
                ->get(),
        ]);
    }
}
