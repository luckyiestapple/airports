# GSG Flight Desk Overview

GSG Flight Desk adalah dashboard operasional untuk pesawat dan jadwal penerbangan.

## Domain data

- `aircraft`: pesawat beridentitas ICAO24, callsign, negara asal, kategori OpenSky, dan URL sumber.
- `flight_schedules`: nomor penerbangan, pesawat, bandara asal/tujuan, waktu UTC, status, dan URL sumber.

## Alur utama

1. Operator masuk memakai `APP_ADMIN_PASSWORD`.
2. Operator membuka pencarian live OpenSky.
3. Operator menyimpan pesawat yang nyata ke database GSG.
4. Operator membuat jadwal yang mengacu pada pesawat tersimpan.
5. GSG membaca Pilot dan Wisata API untuk panel Network overview.
6. Panel ini tersedia juga pada Pilot Registry dan Wisata Workspace dengan kombinasi endpoint yang relevan untuk app tersebut.

## Sumber nyata

- OpenSky: posisi pesawat live dan ICAO24.
- OurAirports: referensi kode bandara dan data open data.
- Jadwal: hanya record operator yang menyertakan sumber URL.

## Batas

OpenSky free tier tidak menyediakan jadwal penerbangan mendatang secara gratis. Jadwal GSG dibuat oleh operator berdasarkan sumber yang dicantumkan.
