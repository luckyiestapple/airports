# GSG Flight Desk Overview

GSG Flight Desk adalah dashboard operasional untuk pesawat dan jadwal penerbangan.

## Domain data

- `aircraft`: pesawat beridentitas ICAO24, callsign, negara asal, kategori OpenSky, dan URL sumber.
- `flight_schedules`: nomor penerbangan, pesawat, bandara asal/tujuan, waktu UTC, status, dan URL sumber.

## Alur utama

1. Operator masuk memakai `APP_ADMIN_PASSWORD`.
2. Operator mencari posisi live dari ADSB.lol; OpenSky digunakan sebagai cadangan.
3. Operator dapat menguji koneksi server ke OpenSky satu kali dari halaman `/opensky-test`.
4. Operator menyimpan pesawat yang nyata ke database GSG.
5. Operator membuat jadwal yang mengacu pada pesawat tersimpan.
6. GSG membaca Pilot dan Wisata API untuk panel Network overview.
7. Panel ini tersedia juga pada Pilot Registry dan Wisata Workspace dengan kombinasi endpoint yang relevan untuk app tersebut.

## Sumber nyata

- ADSB.lol: posisi pesawat live dari titik pantau regional.
- OpenSky: posisi pesawat live, ICAO24, dan fallback/test koneksi server.
- OurAirports: referensi kode bandara dan data open data.
- Jadwal: hanya record operator yang menyertakan sumber URL.

## Batas

OpenSky free tier tidak menyediakan jadwal penerbangan mendatang secara gratis. Jadwal GSG dibuat oleh operator berdasarkan sumber yang dicantumkan.
