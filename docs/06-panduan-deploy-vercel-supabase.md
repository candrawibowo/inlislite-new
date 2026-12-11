# Panduan Deploy Full Vercel (Frontend + Backend API) + Supabase (PostgreSQL)

Konfigurasi ini memungkinkan **Frontend Vue 3** dan **Backend Laravel 13 API** berjalan langsung di **Vercel**, terhubung ke **Supabase PostgreSQL** (tanpa perlu Railway/Render/VPS).

## 1. Database Supabase (Sudah Selesai)
- Database PostgreSQL Supabase (`aws-1-ap-southeast-1.pooler.supabase.com`) sudah dimigrasi dan di-seed.

## 2. Push `inislite-new` ke GitHub
1. Buat repository baru di GitHub (misalnya `inislite-new`).
2. Di folder `inislite-new`, file `.gitignore` sudah disiapkan agar `.env`, `vendor/`, `node_modules/`, dan `database.sqlite` tidak ikut ter-push.

## 3. Deploy Backend Laravel API (`api/`) ke Vercel (Project 1)
1. Di dashboard **Vercel**, klik **Add New → Project** → pilih repo `inislite-new`.
2. Atur **Project Name** misalnya `inislite-new-api`.
3. Pada **Root Directory**, pilih **`api`**.
4. Pada **Environment Variables**, masukkan:
   - `APP_NAME` = `INLISLite Back Office API`
   - `APP_ENV` = `production`
   - `APP_DEBUG` = `false`
   - `APP_KEY` = *(generate di lokal pakai `php artisan key:generate --show`)*
   - `DB_CONNECTION` = `pgsql`
   - `DB_HOST` = `aws-1-ap-southeast-1.pooler.supabase.com`
   - `DB_PORT` = `5432`
   - `DB_DATABASE` = `postgres`
   - `DB_USERNAME` = `postgres.cqsytakjexbcccbregja`
   - `DB_PASSWORD` = *(password database Supabase Anda)*
   - `DB_SSLMODE` = `require`
   - `SESSION_DRIVER` = `cookie`
   - `CACHE_STORE` = `array`
   - `CORS_ALLOWED_ORIGINS` = `*` *(nanti setelah frontend jadi, ganti dengan URL Vercel frontend Anda)*
5. Klik **Deploy**. Catat URL hasil deploy (misal: `https://inislite-new-api.vercel.app`).

## 4. Deploy Frontend Vue 3 (`frontend/`) ke Vercel (Project 2)
1. Di dashboard **Vercel**, klik **Add New → Project** → pilih repo `inislite-new` yang sama.
2. Atur **Project Name** misalnya `inislite-new`.
3. Pada **Root Directory**, pilih **`frontend`**.
4. Tambahkan **Environment Variable**:
   - `VITE_API_BASE_URL` = `https://inislite-new-api.vercel.app/api/v2` *(sesuaikan dengan URL Project 1)*
5. Klik **Deploy**.

## 5. Catatan Serverless Vercel
- Filesystem Vercel bersifat *read-only* selain `/tmp`. Semua fitur database (CRUD, Sirkulasi, Akuisisi, Katalog, Keanggotaan, Laporan, Audit Log, Export Excel/CSV/MARC) berjalan normal di Supabase.
- Untuk penyimpanan file upload permanen (foto anggota, cover buku, PDF koleksi digital) di mode produksi Vercel, nantinya dapat diarahkan ke **Supabase Storage** (S3-compatible) karena file di `/tmp` bersifat sementara.
