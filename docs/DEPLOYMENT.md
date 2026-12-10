# GSG Deployment

Gunakan `.env.example`, Neon PostgreSQL, dan Railway Nixpacks. Jangan Docker.

## Environment penting

```env
CI_ENVIRONMENT=production
app.baseURL=https://gsg-domain.up.railway.app/
DATABASE_URL=postgresql://...neon.tech/neondb?sslmode=require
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

- `NIXPACKS`
- pre-deploy `php spark migrate --all`
- start `php -S 0.0.0.0:$PORT -t public`
- health `/health`

Migrasi membuat tabel armada dan jadwal.
