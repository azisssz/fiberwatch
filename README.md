# fiberwatch Laravel + Livewire (localhost)

fiberwatch proyek Laravel 13 + Livewire starter kit berbasis Docker, jalan di
`http://localhost:8080`

## Cara pakai

```bash
cp .env.example .env   # sesuaikan password bila perlu
docker compose up -d
```

Tunggu scaffold + migration selesai (pantau `docker compose logs -f php`),
lalu buka http://localhost:8080.

## Port

| Layanan          | Alamat                                                          |
| ---------------- | --------------------------------------------------------------- |
| Aplikasi (nginx) | http://localhost:8080                                           |
| Vite dev server  | http://localhost:5173 (jalankan `npm run dev` di container php) |
| MariaDB          | localhost:13306                                                 |

Ganti port aplikasi lewat `APP_PORT` di `.env` (mis. `APP_PORT=8081`),
lalu `docker compose up -d` ulang. `APP_URL` di `src/.env` mengikuti otomatis.

## Catatan

- Satu sumber password: `DB_PASSWORD` di `.env` dipakai Laravel sekaligus jadi password root MariaDB.
- Hanya satu stack fiberwatch yang bisa naik bersamaan (port DB 13306 sama).
- `src/.env` ditulis ulang entrypoint tiap container start; `APP_KEY` dipertahankan.
- Perintah artisan: `docker compose exec php php artisan ...`
- Ganti nama proyek: ubah `PROJECT_NAME`, `container_name`, dan
  `MYSQL_DATABASE` di `docker-compose.yml` sebelum pertama kali `up`.
