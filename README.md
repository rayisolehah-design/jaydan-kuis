# Camping Gear Rental

Aplikasi Laravel untuk pengelolaan penyewaan alat camping oleh petugas.

## Persyaratan
- PHP 8.2+
- Composer
- MySQL (atau SQLite untuk pengujian)

## Instalasi
```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi MySQL pada `.env`, lalu jalankan:
```bash
php artisan migrate --seed
php artisan serve
```

Untuk instalasi manual, `database/schema.sql` berisi struktur MySQL dan sample data.

## Akun demo
- Username: `petugas`
- Password: `petugas123`

## OmniRoute
Isi variabel berikut pada `.env`:
```env
OMNI_API_KEY=
OMNI_MODEL=
OMNI_ENDPOINT=
```
Key tidak boleh ditaruh di Blade atau JavaScript. Aplikasi membaca konfigurasi melalui `config('services.omni.*')`.

## Halaman
- `/login` - login petugas
- `/dashboard` - belum kembali dan riwayat HP
- `/inventory` - CRUD inventaris
- `/rentals/create` - form sewa dengan draft AI yang dapat diedit

Dokumentasi endpoint tersedia di [docs/API_ENDPOINTS.md](docs/API_ENDPOINTS.md).
