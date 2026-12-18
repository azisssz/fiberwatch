# FiberWatch

**Sistem Monitoring dan Analisis Gangguan Jaringan FTTH Berbasis Web**
*Gangguan terdeteksi, penanganan lebih cepat.*

FiberWatch adalah aplikasi web untuk memantau kondisi jaringan FTTH (Fiber to the Home): status ONT/ODP, redaman optik (Rx), deteksi gangguan otomatis, manajemen tiket penanganan, dan analisis riwayat gangguan. Aplikasi ini dikembangkan sebagai tugas kelompok mata kuliah — Kelompok 12, kelas IF 703, Informatika PJJ S1.

Topologi jaringan yang ditampilkan berasal dari file KML asli area **Melawai/Wijaya, Jakarta Selatan** (99 titik jaringan, 39 jalur kabel, 73 DP/ODP). Data ONT dan riwayat gangguan bersifat simulasi/sintetis karena tidak ada akses ke OLT operasional.

## Fitur

- **Login berbasis peran** — Admin (NOC) dan Teknisi, dengan hak akses berbeda. Registrasi publik dimatikan; akun dibuat oleh admin (akun demo dibuat seeder).
- **Dashboard Monitoring** — ringkasan 214 ONT (Normal, Warning, Kritis, LOS, Offline), total traffic yang diperbarui berkala, pencarian kode ONT/DP, dan filter status.
- **Peta Jaringan** — peta interaktif (Leaflet + OpenStreetMap) dari data KML asli: POP, RK, DP/ODP, closure, pole, dan jalur kabel dengan ketebalan mengikuti jumlah core. Klik DP untuk melihat daftar ONT beserta Rx/traffic/statusnya.
- **Peringatan Otomatis** — deteksi ONT kritis (Rx < -27 dBm), LOS, dan offline; log notifikasi berformat Telegram (simulasi); tombol **Buat Tiket** langsung dari kartu peringatan; pagination 10 per halaman.
- **Simulator Pembacaan ONT** — command `fiberwatch:simulasi` menggeser nilai Rx/traffic dan mengelola peringatan aktif, meniru data dari perangkat.
- **Manajemen Tiket** — alur Baru → Ditugaskan → Dikerjakan → Selesai, penugasan ke teknisi, dan perhitungan **MTTR** (Mean Time to Repair) otomatis. Teknisi hanya melihat dan mengubah tiket yang ditugaskan kepadanya; admin melihat semua tiket, dapat membatalkan tiket Baru/Ditugaskan, dan menugaskan ulang tiket Ditugaskan ke teknisi lain. Menyelesaikan tiket memulihkan status ONT dan menutup peringatan terkait; bila peringatan pulih sendiri lewat simulator, tiketnya berlabel "Peringatan sudah pulih" dan dapat langsung ditutup.
- **Analisis Gangguan** — rekap per penyebab, DP paling sering terganggu, dan per periode dari 50 data gangguan sintetis; grafik batang (Chart.js) yang mengikuti filter bulan; ekspor **CSV** dan cetak/**PDF**.
- **Tema terang/gelap** — mode Rose/Crimson dengan pilihan Light/Dark di Pengaturan → Appearance.

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13, Livewire, Laravel Fortify |
| Frontend | Tailwind CSS v4, Flux UI, Chart.js, Leaflet |
| Database | MariaDB |
| Lingkungan | Docker (PHP 8.4, Nginx, Vite) |

## Menjalankan Aplikasi

Prasyarat: Docker dan Docker Compose.

```bash
# 1. Clone repository
git clone <url-repository>
cd fiberwatch

# 2. Salin konfigurasi environment
cp .env.example .env

# 3. Nyalakan container (php, nginx, db, vite)
docker compose up -d

# 4. Isi data demo (topologi KML, ONT, peringatan, tiket, gangguan, akun demo)
docker compose exec php php artisan db:seed --class=FiberWatchSeeder --force
```

Aplikasi dapat diakses di **http://localhost:8080**. Migration berjalan otomatis saat container php menyala.

> Catatan: jangan mengganti nama file migration yang sudah pernah dijalankan — Laravel mengenali migration dari nama filenya, dan urutan nama menentukan urutan eksekusi (penting untuk foreign key).

## Akun Demo

| Peran | Email | Password |
|---|---|---|
| Admin NOC | `admin@fiberwatch.test` | `admin123` |
| Teknisi 1 | `teknisi1@fiberwatch.test` | `teknisi123` |
| Teknisi 2 | `teknisi2@fiberwatch.test` | `teknisi123` |

## Simulator dan Pengujian

```bash
# Jalankan satu putaran simulasi pembacaan ONT
docker compose exec php php artisan fiberwatch:simulasi

# Uji skenario deteksi proposal: 20 data uji, 5 di antaranya Rx < -27 dBm
docker compose exec php php artisan fiberwatch:simulasi --uji-deteksi

# Feature test tiga skenario proposal
docker compose exec php php artisan test --filter=FiberWatchTest
```

Skenario pengujian sesuai proposal:

1. **Deteksi ambang batas** — 20 data ONT, 5 dengan Rx di bawah -27 dBm; kelimanya terdeteksi kritis (akurasi 100%).
2. **Siklus tiket** — peringatan → tiket dibuat dan ditugaskan → dikerjakan teknisi → selesai; MTTR terhitung otomatis dan peringatan ikut terselesaikan.
3. **Analisis** — rekap 50 data gangguan per penyebab/DP/periode cocok dengan hitungan manual; ekspor CSV berhasil (51 baris termasuk header).

## Struktur Data

| Tabel | Isi |
|---|---|
| `users` | Akun admin/teknisi (`role`: admin, teknisi) |
| `titik_jaringan` | 99 titik dari KML (POP, RK, DP, closure, pole) |
| `jalur_kabel` | 39 jalur kabel beserta koordinat dan jumlah core |
| `ont` | 214 ONT simulasi di 73 DP/ODP (Rx, Tx, traffic, status) |
| `pembacaan_ont` | Riwayat pembacaan hasil simulator |
| `peringatan` | Peringatan kritis/LOS/offline (aktif dan selesai) |
| `tiket` | Tiket penanganan beserta teknisi dan waktu penyelesaian |
| `gangguan` | 50 data gangguan sintetis untuk analisis |

Ambang status ONT: **Normal** Rx ≥ -24 dBm, **Warning** -24 s.d. -27 dBm, **Kritis** Rx < -27 dBm, ditambah status khusus **LOS** dan **Offline**.

## Batasan

- Data ONT, traffic, dan riwayat gangguan adalah simulasi/sintetis — belum terhubung ke OLT/SNMP perangkat asli, dan sistem belum mengonfigurasi perangkat.
- Notifikasi Telegram masih berupa log simulasi di halaman Peringatan, belum terkirim ke Telegram asli.
- Basemap peta dan grafik Chart.js dimuat dari CDN sehingga membutuhkan koneksi internet; data dan tabel tetap tampil tanpanya.
- Aplikasi dijalankan lokal (localhost) untuk keperluan demo; belum di-deploy ke server publik.
- Kode DP `MLW 030304` muncul pada dua titik berbeda di file KML asli dan ditampilkan apa adanya.

## Rencana Pengembangan

- Integrasi bot Telegram asli untuk notifikasi peringatan.
- Pengambilan data perangkat melalui SNMP dari OLT operasional.
- Deploy ke server publik agar dapat diakses tim NOC/teknisi di lapangan.
- Uji terima pengguna (UAT) bersama calon pengguna ISP lokal/RT-RW Net.

## Tim

Kelompok 12 — IF 703, Informatika PJJ S1

| Nama | NIM | Kontribusi |
|---|---|---|
| _Sifana Candra A. Mukti_
| _Yoggy Harmanda_
| _Azis Ramadana Putra_
| _Rabiah Al-Adawiyah_
