<?php

namespace App\Livewire;

use App\Models\JalurKabel;
use App\Models\Ont;
use App\Models\TitikJaringan;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Peta Jaringan FiberWatch')]
class PetaJaringan extends Component
{
    public function render()
    {
        $urutanSeverity = ['normal' => 0, 'warning' => 1, 'offline' => 2, 'kritis' => 3, 'los' => 4];

        $titik = TitikJaringan::with('ont')->orderBy('kode')->get()->map(function (TitikJaringan $t) use ($urutanSeverity) {
            $statusTerburuk = $t->ont
                ->map(fn (Ont $ont) => $ont->status())
                ->sortByDesc(fn (string $status) => $urutanSeverity[$status])
                ->first();

            return [
                'id' => $t->id,
                'kode' => $t->kode,
                'nama' => $t->nama,
                'jenis' => $t->jenis,
                'lat' => (float) $t->lat,
                'lng' => (float) $t->lng,
                'folder' => $t->folder,
                'keterangan' => $t->keterangan,
                'status' => $statusTerburuk,
                'ont' => $t->ont->map(fn (Ont $ont) => [
                    'kode' => $ont->kode,
                    'rx' => $ont->rx === null ? null : (float) $ont->rx,
                    'tx' => $ont->tx === null ? null : (float) $ont->tx,
                    'dl' => (float) $ont->dl,
                    'ul' => (float) $ont->ul,
                    'status' => $ont->status(),
                ])->values(),
            ];
        });

        $jalur = JalurKabel::orderBy('kode')->get()->map(fn (JalurKabel $j) => [
            'kode' => $j->kode,
            'nama' => $j->nama,
            'core' => $j->core,
            'folder' => $j->folder,
            'koordinat' => $j->koordinat,
        ]);

        return view('livewire.peta-jaringan', [
            'titik' => $titik,
            'jalur' => $jalur,
            'jumlahDp' => $titik->where('jenis', 'DP')->count(),
        ]);
    }
}
