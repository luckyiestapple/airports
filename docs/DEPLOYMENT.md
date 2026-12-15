# GSG Deployment

Deployment menggunakan Dockerfile dengan Nginx dan PHP-FPM. Konfigurasi ini dapat
dipakai di Railway maupun platform lain yang menjalankan container.

## Environment penting

```env
CI_ENVIRONMENT=production
app.baseURL=https://gsg-domain.up.railway.app/
DATABASE_URL=postgresql://...neon.tech/neondb?sslmode=require
# DB_SSLMODE=require juga dapat dipakai bila DATABASE_URL tidak memuat sslmode.
DB_SSLMODE=require
APP_ADMIN_PASSWORD=<private password 16+ chars>
PILOTS_API_URL=https://pilots-domain.up.railway.app
PILOTS_API_TOKEN=<pilot API bearer>
WISATA_API_URL=https://wisata-domain.up.railway.app
WISATA_API_KEY=<wisata API key>
APPS_PILOTS_URL=https://pilots-domain.up.railway.app/
APPS_WISATA_URL=https://wisata-domain.up.railway.app/
```

## Railway

`railway.json` menggunakan:

- builder `DOCKERFILE` dari `Dockerfile`
- pre-deploy `php spark migrate --all`
- Nginx + PHP-FPM; Nginx mendengarkan pada `$PORT` Railway
- health `/health`

Container memasang ekstensi PHP yang dibutuhkan aplikasi, termasuk cURL,
Intl, mbstring, dan PostgreSQL. `.dockerignore` mencegah `.env`, dependency
lokal, log, dan data session lokal ikut masuk ke image.

Database eksternal harus dapat dijangkau dari platform dan mengizinkan koneksi
TLS bila memakai PostgreSQL production. Gunakan `sslmode=require` pada URL
database atau set `DB_SSLMODE=require`.

Session dan cache masih memakai penyimpanan file lokal. Gunakan satu replica
untuk saat ini; sebelum menjalankan beberapa replica, pindahkan session dan
cache ke penyimpanan bersama seperti database atau Redis.

## Feed pesawat live

Endpoint live mencoba ADSB.lol lebih dahulu untuk delapan titik pantau Indonesia
(radius maksimal 250 NM per titik), lalu memakai OpenSky Network sebagai
cadangan. Hasil sukses disimpan di cache selama 15 menit. Cakupan titik pantau
ini tidak mencakup seluruh wilayah Indonesia dan hasil kosong tidak selalu
berarti tidak ada pesawat di wilayah yang lebih luas.

ADSB.lol menyediakan API publik tanpa API key dengan batas penggunaan
dinamis yang bergantung pada beban layanan. Dengan satu replica dan cache
yang berfungsi, delapan titik pantau setiap 15 menit berarti sekitar 768
request per hari saat cache selalu kedaluwarsa; cache hit tidak menambah
request upstream, tetapi kegagalan yang dicoba ulang dapat menambahnya.
Beberapa replica dengan cache lokal masing-masing meningkatkan jumlah request.
Ikuti ketentuan penggunaan dan atribusi ADSB.lol/ODbL 1.0. Jika provider tidak
terjangkau, API mencoba OpenSky; bila keduanya gagal, endpoint mengembalikan
HTTP 502 dengan kode diagnosis aman di respons JSON dan log server. Detail
exception mentah hanya dicatat di log server, bukan dikirim ke browser.
