# GSG API Compatibility (testing)

## Health

```http
GET /health
```

Tidak memerlukan credential.

## Pilot compatibility

```http
Authorization: Bearer <API_ACCESS_TOKEN>
```

Endpoint: `/api/pilots`, `/api/countries`, `/api/ranks`.

`API_BEARER_TOKEN` didukung sebagai alias bila `API_ACCESS_TOKEN` kosong.

## Wisata compatibility

```http
X-API-Key: <API_KEY>
```

Endpoint: `/api/places`, `/api/users`, `/api/ratings`.

## Network overview

Network overview bukan endpoint publik. GSG server menggunakan variabel:

```env
PILOTS_API_URL=
PILOTS_API_TOKEN=
WISATA_API_URL=
WISATA_API_KEY=
```

Credential tidak ditempatkan pada browser atau URL.
