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
OPENSKY_CLIENT_ID=<OpenSky API client ID>
OPENSKY_CLIENT_SECRET=<OpenSky API client secret>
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

Endpoint live mencoba ADSB.lol tanpa API key di empat titik pantau (maksimal
250 NM per titik), lalu OpenSky Network sebagai cadangan. Hasil sukses
disimpan selama 15 menit. ADSB.lol menyatakan kuota anonim 500 request per
24 jam per IP; empat titik setiap 15 menit dapat menggunakan hingga 384
request/hari per replica saat cache selalu kedaluwarsa. Beberapa replica atau
request ulang setelah kegagalan dapat meningkatkan pemakaian. Posisi dari
ADSB.lol menggunakan data ODbL 1.0.

Jika ADSB.lol mengembalikan HTTP 429, aplikasi menghormati `Retry-After` bila
tersedia; bila tidak, provider didinginkan selama 24 jam agar tombol cari
tidak mengulang request dan memperburuk limit. Jika kedua provider gagal,
aplikasi mengembalikan data live terakhir yang tersimpan hingga enam jam dan
menandainya sebagai cache; bila belum ada data tersimpan, endpoint mengirim
HTTP 502 dengan diagnosis provider.

Jika `OPENSKY_CLIENT_ID` dan `OPENSKY_CLIENT_SECRET` terisi, aplikasi meminta
token OpenSky melalui OAuth2 client-credentials dan menggunakannya untuk
autentikasi pada endpoint data. Token disimpan di cache server hingga 29 menit
(token OpenSky berlaku 30 menit). Jika kedua variabel kosong,
aplikasi menggunakan akses anonim; jika hanya satu yang diisi, request OpenSky
dihentikan dengan diagnosis konfigurasi. Simpan kedua nilai sebagai Railway
Variables/secrets, bukan di source control.

Halaman operator `/opensky-test` menguji satu koneksi server ke OpenSky per
klik, melewati cache, dan menampilkan status HTTP, waktu, jumlah posisi, serta
negara yang diterima dan metode autentikasi. Dengan OAuth aktif, tes akan
meminta token bila belum tersedia di cache, kemudian mengirim satu request
data ke OpenSky. Tes ini tidak mengubah data armada. Jika gagal, tahap dan
kode diagnosis aman tampil di browser dan detail teknis dicatat pada Railway
application logs. Kegagalan dari jaringan Railway sementara OpenSky berhasil
dari komputer lokal menunjukkan perbedaan akses keluar jaringan/container,
bukan CORS browser.
