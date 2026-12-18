<?php

namespace App\Livewire;

use App\Models\Ont;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard FiberWatch')]
class Dashboard extends Component
{
    public string $cari = '';

    public string $filterStatus = '';

    public int $halaman = 1;

    public int $perHalaman = 25;

    public function updatedCari(): void
    {
        $this->halaman = 1;
    }

    public function updatedFilterStatus(): void
    {
        $this->halaman = 1;
    }

    public function halamanBerikutnya(): void
    {
        $this->halaman++;
    }

    public function halamanSebelumnya(): void
    {
        $this->halaman = max(1, $this->halaman - 1);
    }

    /** Geser traffic ONT yang hidup sedikit, meniru pembacaan berkala dari OLT. */
    public function segarkanTraffic(): void
    {
        Ont::query()
            ->whereNull('status_khusus')
            ->inRandomOrder()
            ->limit(60)
            ->get()
            ->each(function (Ont $ont) {
                $ont->update([
                    'dl' => max(0.1, min(9.9, round($ont->dl + (mt_rand(-8, 8) / 10), 1))),
                    'ul' => max(0.1, min(4.9, round($ont->ul + (mt_rand(-4, 4) / 10), 1))),
                ]);
            });
    }

    public function render()
    {
        $semua = Ont::with('titikJaringan')->orderBy('kode')->get();

        $ringkasan = collect(['normal', 'warning', 'kritis', 'los', 'offline'])
            ->mapWithKeys(fn (string $status) => [
                $status => $semua->filter(fn (Ont $ont) => $ont->status() === $status)->count(),
            ]);

        $hasil = $semua
            ->when($this->cari !== '', fn (Collection $c) => $c->filter(
                fn (Ont $ont) => str_contains(strtolower($ont->kode), strtolower($this->cari))
                    || str_contains(strtolower($ont->titikJaringan->nama), strtolower($this->cari))
            ))
            ->when($this->filterStatus !== '', fn (Collection $c) => $c->filter(
                fn (Ont $ont) => $ont->status() === $this->filterStatus
            ))
            ->values();

        $totalHalaman = max(1, (int) ceil($hasil->count() / $this->perHalaman));
        $this->halaman = min($this->halaman, $totalHalaman);

        return view('livewire.dashboard', [
            'ringkasan' => $ringkasan,
            'totalOnt' => $semua->count(),
            'totalDp' => $semua->pluck('titik_jaringan_id')->unique()->count(),
            'totalTraffic' => round($semua->sum('dl') + $semua->sum('ul'), 1),
            'daftarOnt' => $hasil->forPage($this->halaman, $this->perHalaman),
            'totalHasil' => $hasil->count(),
            'totalHalaman' => $totalHalaman,
        ]);
    }
}
