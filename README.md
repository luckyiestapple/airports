# GSG Flight Desk

GSG Flight Desk mengelola armada pesawat, jadwal penerbangan, dan integrasi lintas aplikasi. Ini adalah fullstack CodeIgniter 4, bukan API-only.

## Jalankan

```bash
cp .env.example .env
php spark migrate --all
php spark serve --host 127.0.0.1 --port 8080
```

Login operator: http://localhost:8080/login

## Fitur

- CRUD pesawat dengan sumber OpenSky/ICAO24.
- CRUD jadwal penerbangan dengan sumber operator.
- Ringkasan live OpenSky.
- Network overview yang mengambil data dari Pilot Registry dan Wisata melalui server-side API call.
- Tautan ke dua aplikasi lain.

## Integrasi

Lihat `.env.example` untuk `PILOTS_API_URL`, `PILOTS_API_TOKEN`, `WISATA_API_URL`, dan `WISATA_API_KEY`.

## Dokumentasi

- [Overview](docs/OVERVIEW.md)
- [API compatibility](docs/API.md)
- [Neon/Railway](docs/DEPLOYMENT.md)
- [Arsitektur workspace](../docs/ARCHITECTURE.md)
