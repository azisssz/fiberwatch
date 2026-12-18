<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FiberWatchSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/fiberwatch.json')), true);
        $kini = now();

        $pengguna = [
            ['name' => 'Admin FiberWatch', 'email' => 'admin@fiberwatch.test', 'role' => 'admin', 'password' => Hash::make('admin123')],
            ['name' => 'Teknisi 1', 'email' => 'teknisi1@fiberwatch.test', 'role' => 'teknisi', 'password' => Hash::make('teknisi123')],
            ['name' => 'Teknisi 2', 'email' => 'teknisi2@fiberwatch.test', 'role' => 'teknisi', 'password' => Hash::make('teknisi123')],
        ];
        foreach ($pengguna as $p) {
            DB::table('users')->updateOrInsert(
                ['email' => $p['email']],
                $p + ['email_verified_at' => $kini, 'created_at' => $kini, 'updated_at' => $kini]
            );
        }
        $teknisi1 = DB::table('users')->where('email', 'teknisi1@fiberwatch.test')->value('id');
        $teknisi2 = DB::table('users')->where('email', 'teknisi2@fiberwatch.test')->value('id');

        foreach ($data['titik'] as $t) {
            DB::table('titik_jaringan')->updateOrInsert(['kode' => $t['id']], [
                'nama' => $t['nama'], 'jenis' => $t['jenis'], 'lat' => $t['lat'], 'lng' => $t['lng'],
                'folder' => $t['folder'] ?: null, 'keterangan' => $t['keterangan'] ?: null,
                'created_at' => $kini, 'updated_at' => $kini,
            ]);
        }
        foreach ($data['jalur'] as $j) {
            DB::table('jalur_kabel')->updateOrInsert(['kode' => $j['id']], [
                'nama' => $j['nama'], 'core' => $j['core'], 'folder' => $j['folder'] ?: null,
                'keterangan' => $j['keterangan'] ?: null, 'koordinat' => json_encode($j['koordinat']),
                'created_at' => $kini, 'updated_at' => $kini,
            ]);
        }

        $titikId = DB::table('titik_jaringan')->pluck('id', 'kode');
        DB::table('tiket')->delete();
        DB::table('peringatan')->delete();
        DB::table('pembacaan_ont')->delete();
        DB::table('ont')->delete();

        $ontBermasalah = [];
        foreach ($data['ont'] as $o) {
            $status = $this->statusOnt($o);
            $ontId = DB::table('ont')->insertGetId([
                'titik_jaringan_id' => $titikId[$o['titik_kode']], 'kode' => $o['kode'],
                'rx' => $o['rx'], 'tx' => $o['tx'], 'status_khusus' => $o['status_khusus'],
                'dl' => $o['dl'], 'ul' => $o['ul'], 'created_at' => $kini, 'updated_at' => $kini,
            ]);
            DB::table('pembacaan_ont')->insert([
                'ont_id' => $ontId, 'rx' => $o['rx'], 'tx' => $o['tx'], 'dl' => $o['dl'], 'ul' => $o['ul'],
                'status' => $status, 'diukur_pada' => $kini, 'created_at' => $kini, 'updated_at' => $kini,
            ]);
            if (in_array($status, ['kritis', 'los', 'offline'])) {
                $pesan = $this->pesanPeringatan($o, $status);
                $peringatanId = DB::table('peringatan')->insertGetId([
                    'ont_id' => $ontId, 'jenis' => $status, 'status' => 'aktif', 'pesan' => $pesan,
                    'terdeteksi_pada' => $kini, 'created_at' => $kini, 'updated_at' => $kini,
                ]);
                $ontBermasalah[] = ['ont_id' => $ontId, 'peringatan_id' => $peringatanId, 'pesan' => $pesan];
            }
        }

        $contoh = array_slice($ontBermasalah, 0, 3);
        $tiket = [];
        if (isset($contoh[0])) {
            $tiket[] = ['kode' => 'TKT-001', 'ont_id' => $contoh[0]['ont_id'], 'peringatan_id' => $contoh[0]['peringatan_id'],
                'teknisi_id' => $teknisi1, 'masalah' => $contoh[0]['pesan'], 'status' => 'dikerjakan',
                'created_at' => $kini->copy()->subHours(5), 'ditugaskan_pada' => $kini->copy()->subMinutes(270),
                'dikerjakan_pada' => $kini->copy()->subHours(3), 'selesai_pada' => null, 'updated_at' => $kini];
        }
        if (isset($contoh[1])) {
            $tiket[] = ['kode' => 'TKT-002', 'ont_id' => $contoh[1]['ont_id'], 'peringatan_id' => $contoh[1]['peringatan_id'],
                'teknisi_id' => $teknisi2, 'masalah' => $contoh[1]['pesan'], 'status' => 'ditugaskan',
                'created_at' => $kini->copy()->subHours(2), 'ditugaskan_pada' => $kini->copy()->subMinutes(90),
                'dikerjakan_pada' => null, 'selesai_pada' => null, 'updated_at' => $kini];
        }
        if (isset($contoh[2])) {
            $tiket[] = ['kode' => 'TKT-003', 'ont_id' => $contoh[2]['ont_id'], 'peringatan_id' => $contoh[2]['peringatan_id'],
                'teknisi_id' => null, 'masalah' => $contoh[2]['pesan'], 'status' => 'baru',
                'created_at' => $kini->copy()->subMinutes(30), 'ditugaskan_pada' => null,
                'dikerjakan_pada' => null, 'selesai_pada' => null, 'updated_at' => $kini];
        }
        $ontSelesai = DB::table('ont')->where('kode', 'ONT-MLW020101-01')->value('id');
        if ($ontSelesai) {
            $tiket[] = ['kode' => 'TKT-000', 'ont_id' => $ontSelesai, 'peringatan_id' => null,
                'teknisi_id' => $teknisi1, 'masalah' => 'Redaman optik kritis: Rx -28,4 dBm (ambang < -27 dBm).',
                'status' => 'selesai', 'created_at' => $kini->copy()->subHours(30),
                'ditugaskan_pada' => $kini->copy()->subHours(29), 'dikerjakan_pada' => $kini->copy()->subHours(28),
                'selesai_pada' => $kini->copy()->subMinutes(1590), 'updated_at' => $kini];
        }
        DB::table('tiket')->insert($tiket);

        DB::table('gangguan')->delete();
        foreach ($data['gangguan'] as $g) {
            DB::table('gangguan')->insert([
                'titik_jaringan_id' => $titikId[$g['titik_kode']] ?? null, 'tanggal' => $g['tanggal'],
                'dp_nama' => $g['dp_nama'], 'penyebab' => $g['penyebab'], 'durasi_jam' => $g['durasi_jam'],
                'status' => $g['status'], 'created_at' => $kini, 'updated_at' => $kini,
            ]);
        }
    }

    private function statusOnt(array $o): string
    {
        if ($o['status_khusus']) {
            return $o['status_khusus'];
        }
        if ($o['rx'] === null) {
            return 'los';
        }
        if ($o['rx'] >= -24) {
            return 'normal';
        }
        if ($o['rx'] >= -27) {
            return 'warning';
        }
        return 'kritis';
    }

    private function pesanPeringatan(array $o, string $status): string
    {
        return match ($status) {
            'kritis' => 'Redaman optik kritis: Rx ' . str_replace('.', ',', (string) $o['rx']) . ' dBm (ambang < -27 dBm).',
            'los' => 'LOS — sinyal optik hilang, Rx tidak terbaca.',
            default => 'ONT offline — tidak terhubung ke OLT (periksa daya/perangkat pelanggan).',
        };
    }
}
