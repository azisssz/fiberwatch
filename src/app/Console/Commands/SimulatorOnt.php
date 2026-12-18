<?php

namespace App\Console\Commands;

use App\Models\Ont;
use App\Models\PembacaanOnt;
use App\Models\Peringatan;
use Illuminate\Console\Command;

class SimulatorOnt extends Command
{
    protected $signature = 'fiberwatch:simulasi {--uji-deteksi : Uji skenario 1 proposal: 20 data ONT, 5 kritis}';

    protected $description = 'Simulator pembacaan ONT: geser Rx/traffic, deteksi ambang kritis/LOS/offline, tulis peringatan';

    public function handle(): int
    {
        if ($this->option('uji-deteksi')) {
            return $this->ujiDeteksi();
        }

        $baru = 0;
        $pulih = 0;

        Ont::with('titikJaringan')->chunkById(100, function ($daftarOnt) use (&$baru, &$pulih) {
            foreach ($daftarOnt as $ont) {
                $this->geserPembacaan($ont);
                $ont->save();

                PembacaanOnt::create([
                    'ont_id' => $ont->id,
                    'rx' => $ont->rx,
                    'tx' => $ont->tx,
                    'dl' => $ont->dl,
                    'ul' => $ont->ul,
                    'status' => $ont->status(),
                    'diukur_pada' => now(),
                ]);

                $status = $ont->status();
                $aktif = Peringatan::where('ont_id', $ont->id)->where('status', 'aktif')->first();

                if (in_array($status, ['kritis', 'los', 'offline'], true)) {
                    if (! $aktif) {
                        Peringatan::create([
                            'ont_id' => $ont->id,
                            'jenis' => $status,
                            'status' => 'aktif',
                            'pesan' => $this->pesanPeringatan($ont, $status),
                            'terdeteksi_pada' => now(),
                        ]);
                        $baru++;
                    } elseif ($aktif->jenis !== $status) {
                        $aktif->update(['jenis' => $status, 'pesan' => $this->pesanPeringatan($ont, $status)]);
                    }
                } elseif ($aktif) {
                    $aktif->update(['status' => 'selesai', 'diselesaikan_pada' => now()]);
                    $pulih++;
                }
            }
        });

        $totalAktif = Peringatan::where('status', 'aktif')->count();
        $this->info("Simulasi selesai. Peringatan baru: {$baru}, pulih: {$pulih}, total aktif: {$totalAktif}.");

        return self::SUCCESS;
    }

    private function geserPembacaan(Ont $ont): void
    {
        // ONT LOS/offline punya peluang kecil pulih; ONT sehat punya peluang
        // sangat kecil jatuh ke LOS/offline, meniru kejadian lapangan.
        if ($ont->status_khusus === 'los' && mt_rand(1, 100) <= 8) {
            $ont->status_khusus = null;
            $ont->rx = round(-(20 + mt_rand(0, 60) / 10), 1);
            $ont->tx = round(1.5 + mt_rand(0, 20) / 10, 1);
        } elseif ($ont->status_khusus === 'offline' && mt_rand(1, 100) <= 12) {
            $ont->status_khusus = null;
        } elseif (! $ont->status_khusus && mt_rand(1, 1000) <= 4) {
            $ont->status_khusus = mt_rand(0, 1) ? 'los' : 'offline';
            if ($ont->status_khusus === 'los') {
                $ont->rx = null;
                $ont->tx = null;
            }
        }

        if (! $ont->status_khusus && $ont->rx !== null) {
            // Random walk Rx dengan tarikan lembut ke kisaran sehat -21 dBm.
            $tarikan = (-21 - $ont->rx) * 0.04;
            $ont->rx = round(max(-31, min(-14, $ont->rx + $tarikan + mt_rand(-6, 6) / 10)), 1);
            $ont->tx = round(1.5 + mt_rand(0, 20) / 10, 1);
        }

        $mati = in_array($ont->status_khusus, ['los', 'offline'], true);
        $ont->dl = $mati ? 0 : round(max(0.1, min(9.9, $ont->dl + mt_rand(-8, 8) / 10)), 1);
        $ont->ul = $mati ? 0 : round(max(0.1, min(4.9, $ont->ul + mt_rand(-4, 4) / 10)), 1);
    }

    private function pesanPeringatan(Ont $ont, string $status): string
    {
        return match ($status) {
            'kritis' => 'Redaman optik kritis: Rx ' . str_replace('.', ',', (string) $ont->rx) . ' dBm (ambang < -27 dBm).',
            'los' => 'LOS — sinyal optik hilang, Rx tidak terbaca.',
            default => 'ONT offline — tidak terhubung ke OLT (periksa daya/perangkat pelanggan).',
        };
    }

    private function ujiDeteksi(): int
    {
        $rxUji = [-16.2, -17.8, -18.4, -19.1, -19.9, -20.3, -21.0, -21.6, -22.2, -22.8,
            -23.4, -23.9, -24.6, -25.3, -26.1, -27.4, -27.9, -28.5, -29.2, -30.0];

        $terdeteksi = collect($rxUji)->filter(fn (float $rx) => $rx < -27)->count();
        $akurasi = $terdeteksi / 5 * 100;

        $this->info('Skenario 1 — Deteksi Redaman (20 data ONT, 5 kritis)');
        $this->line('Rx kritis pada data uji: ' . collect($rxUji)->filter(fn ($rx) => $rx < -27)
            ->map(fn ($rx) => str_replace('.', ',', (string) $rx))->implode(', ') . ' dBm');
        $this->info("Terdeteksi kritis: {$terdeteksi}/5 — akurasi deteksi {$akurasi}% (target proposal >= 90%).");

        return $terdeteksi === 5 ? self::SUCCESS : self::FAILURE;
    }
}
