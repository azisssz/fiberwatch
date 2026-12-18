<?php

namespace App\Livewire;

use App\Models\Gangguan;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Analisis FiberWatch')]
class Analisis extends Component
{
    public string $bulan = '';

    public function updatedBulan(): void
    {
        $dasar = Gangguan::query();
        if ($this->bulan !== '') {
            [$tahun, $bulan] = explode('-', $this->bulan);
            $dasar->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
        }

        $rekap = $dasar->select('penyebab', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('penyebab')->orderByDesc('jumlah')->get();

        $this->dispatch(
            'grafik-diperbarui',
            label: $rekap->pluck('penyebab')->all(),
            data: $rekap->pluck('jumlah')->map(fn($j) => (int) $j)->all(),
        );
    }

    public function eksporCsv(): StreamedResponse
    {
        $query = Gangguan::query()->orderBy('tanggal');
        if ($this->bulan !== '') {
            [$tahun, $bulan] = explode('-', $this->bulan);
            $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
        }
        $baris = $query->get();

        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['tanggal', 'dp', 'penyebab', 'durasi_jam', 'status']);
            foreach ($baris as $g) {
                fputcsv($out, [$g->tanggal->format('Y-m-d'), $g->dp_nama, $g->penyebab, $g->durasi_jam, $g->status]);
            }
            fclose($out);
        }, 'fiberwatch-gangguan' . ($this->bulan ? '-' . $this->bulan : '') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function render()
    {
        $dasar = Gangguan::query();
        if ($this->bulan !== '') {
            [$tahun, $bulan] = explode('-', $this->bulan);
            $dasar->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
        }

        $rekapPenyebab = (clone $dasar)
            ->select('penyebab', DB::raw('COUNT(*) as jumlah'), DB::raw('ROUND(AVG(durasi_jam), 1) as rata_durasi'))
            ->groupBy('penyebab')->orderByDesc('jumlah')->get();

        $rekapDp = (clone $dasar)
            ->select('dp_nama', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('dp_nama')->orderByDesc('jumlah')->limit(10)->get();

        // Dikelompokkan di PHP agar portabel MariaDB (demo) dan SQLite (test).
        $rekapPeriode = Gangguan::query()->pluck('tanggal')
            ->groupBy(fn($tanggal) => $tanggal->format('Y-m'))
            ->map(fn($grup, $periode) => (object) ['periode' => $periode, 'jumlah' => $grup->count()])
            ->sortKeys()->values();

        $daftarBulan = $rekapPeriode->pluck('periode');

        return view('livewire.analisis', [
            'total' => (clone $dasar)->count(),
            'rekapPenyebab' => $rekapPenyebab,
            'rekapDp' => $rekapDp,
            'rekapPeriode' => $rekapPeriode,
            'daftarBulan' => $daftarBulan,
            'rataDurasi' => round((float) (clone $dasar)->avg('durasi_jam'), 1),
        ]);
    }
}
