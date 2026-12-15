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
ADSB_LOL_API_KEY=<ADSB.lol API key with sufficient daily quota>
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

Endpoint live mencoba ADSB.lol lebih dahulu dengan grid 34 permintaan titik
yang tumpang tindih untuk mencakup wilayah Indonesia (lintang -11 sampai 6.5,
bujur 95 sampai 141), lalu memakai OpenSky Network sebagai cadangan. ADSB.lol
membatasi setiap permintaan titik hingga 250 NM; grid memperluas cakupan
keseluruhan, bukan radius satu permintaan. Hasil sukses disimpan selama 15
menit. Cakupan receiver komunitas tidak menjamin semua pesawat terdeteksi.

Set `ADSB_LOL_API_KEY` di Railway sebelum mengaktifkan cakupan penuh. Tanpa key,
endpoint tidak menjalankan grid dan tidak menghabiskan kuota anonim, lalu
mencoba OpenSky. Dokumentasi ADSB.lol menyebut kuota tanpa key 500 request per
24 jam, adhoc 1.000/hari, dan feeder 7.200/hari. Grid memerlukan hingga 34
request setiap cache miss, atau sekitar 3.264 request/hari jika cache selalu
kedaluwarsa setiap 15 menit; gunakan key dengan kuota setidaknya sebesar itu.
Cache lokal multi-replica dapat meningkatkan penggunaan. Simpan key hanya
sebagai environment secret, jangan di source code, dan ikuti ketentuan
atribusi ADSB.lol/ODbL 1.0. Bila provider tidak terjangkau, endpoint mencoba
OpenSky; bila keduanya gagal, endpoint mengembalikan HTTP 502 dengan kode
diagnosis aman. Detail exception mentah hanya dicatat di log server.
