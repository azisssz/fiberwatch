<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Analisis;
use App\Livewire\Tiket as TiketComponent;
use App\Models\Gangguan;
use App\Models\Ont;
use App\Models\Peringatan;
use App\Models\Tiket;
use App\Models\TitikJaringan;
use App\Models\User;
use Database\Seeders\FiberWatchSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FiberWatchTest extends TestCase
{
    use RefreshDatabase;

    /** Skenario 1 proposal: 20 data ONT, 5 Rx di bawah -27 dBm terdeteksi kritis. */
    public function test_skenario_1_deteksi_ambang_kritis(): void
    {
        $this->artisan('fiberwatch:simulasi', ['--uji-deteksi' => true])
            ->expectsOutputToContain('Terdeteksi kritis: 5/5')
            ->assertExitCode(0);

        $titik = TitikJaringan::create([
            'kode' => 'DP-TEST', 'nama' => 'DP Test', 'jenis' => 'dp',
            'lat' => -6.2, 'lng' => 106.8,
        ]);
        $ont = Ont::create([
            'titik_jaringan_id' => $titik->id, 'kode' => 'ONT-TEST',
            'rx' => -27.1, 'tx' => 2.1, 'dl' => 10, 'ul' => 5,
        ]);
        $this->assertSame('kritis', $ont->status());

        $ont->update(['rx' => -27.0]);
        $this->assertSame('warning', $ont->fresh()->status());
    }

    /** Skenario 2 proposal: siklus tiket sampai selesai, MTTR terhitung. */
    public function test_skenario_2_siklus_tiket_dan_mttr(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $teknisi = User::factory()->create(['role' => UserRole::Teknisi]);
        $titik = TitikJaringan::create([
            'kode' => 'DP-TEST', 'nama' => 'DP Test', 'jenis' => 'dp',
            'lat' => -6.2, 'lng' => 106.8,
        ]);
        $ont = Ont::create([
            'titik_jaringan_id' => $titik->id, 'kode' => 'ONT-TEST',
            'rx' => -28.5, 'tx' => 2.1, 'dl' => 10, 'ul' => 5,
        ]);
        $peringatan = Peringatan::create([
            'ont_id' => $ont->id, 'jenis' => 'kritis', 'status' => 'aktif',
            'pesan' => 'Rx kritis -28,5 dBm', 'terdeteksi_pada' => now(),
        ]);

        Livewire::actingAs($admin)->test(TiketComponent::class)
            ->set('peringatanId', $peringatan->id)
            ->set('teknisiId', $teknisi->id)
            ->call('buatTiket');

        $tiket = Tiket::firstOrFail();
        $this->assertSame('ditugaskan', $tiket->status);

        Livewire::actingAs($teknisi)->test(TiketComponent::class)
            ->call('kerjakan', $tiket->id)
            ->call('selesaikan', $tiket->id);

        $tiket->refresh();
        $this->assertSame('selesai', $tiket->status);
        $this->assertNotNull($tiket->selesai_pada);
        $this->assertSame('selesai', $peringatan->fresh()->status);
    }

    /** Teknisi tidak boleh mengubah tiket milik teknisi lain. */
    public function test_teknisi_tidak_bisa_ubah_tiket_orang_lain(): void
    {
        $pemilik = User::factory()->create(['role' => UserRole::Teknisi]);
        $orangLain = User::factory()->create(['role' => UserRole::Teknisi]);
        $titik = TitikJaringan::create([
            'kode' => 'DP-TEST', 'nama' => 'DP Test', 'jenis' => 'dp',
            'lat' => -6.2, 'lng' => 106.8,
        ]);
        $ont = Ont::create([
            'titik_jaringan_id' => $titik->id, 'kode' => 'ONT-TEST',
            'rx' => -28.5, 'tx' => 2.1, 'dl' => 10, 'ul' => 5,
        ]);
        $tiket = Tiket::create([
            'kode' => 'TKT-999', 'ont_id' => $ont->id, 'teknisi_id' => $pemilik->id,
            'masalah' => 'Rx kritis', 'status' => 'ditugaskan', 'ditugaskan_pada' => now(),
        ]);

        Livewire::actingAs($orangLain)->test(TiketComponent::class)
            ->call('kerjakan', $tiket->id)
            ->assertForbidden();
    }

    /** Skenario 3 proposal: 50 data gangguan, rekap cocok hitungan manual. */
    public function test_skenario_3_rekap_gangguan(): void
    {
        $this->seed(FiberWatchSeeder::class);

        $this->assertSame(50, Gangguan::count());
        $this->assertSame(22, Gangguan::where('penyebab', 'Redaman tinggi')->count());
        $this->assertSame(12, Gangguan::where('penyebab', 'Gangguan daya')->count());
        $this->assertSame(6, Gangguan::where('penyebab', 'Splitter bermasalah')->count());
        $this->assertSame(5, Gangguan::where('penyebab', 'Kabel putus')->count());
        $this->assertSame(3, Gangguan::where('penyebab', 'ONT rusak')->count());
        $this->assertSame(2, Gangguan::where('penyebab', 'Konektor kotor/longgar')->count());

        $admin = User::where('email', 'admin@fiberwatch.test')->firstOrFail();
        Livewire::actingAs($admin)->test(Analisis::class)
            ->assertSee('Redaman tinggi')
            ->call('eksporCsv')
            ->assertFileDownloaded('fiberwatch-gangguan.csv');
    }

    /** Data seeder utuh: 99 titik, 39 jalur, 214 ONT, 28 peringatan aktif. */
    public function test_seeder_data_utuh(): void
    {
        $this->seed(FiberWatchSeeder::class);

        $this->assertDatabaseCount('titik_jaringan', 99);
        $this->assertDatabaseCount('jalur_kabel', 39);
        $this->assertDatabaseCount('ont', 214);
        $this->assertSame(28, Peringatan::where('status', 'aktif')->count());
    }
}
