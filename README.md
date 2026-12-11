# INLISLite New — Back Office Modern (100% Back Office Complete)

Proyek modernisasi **Back Office INLISLite v3** dengan arsitektur terpisah (*API-first*):
- **`api/`**: **Laravel 13 (`v13.46.0`)** + PHP 8.5 + Sanctum Bearer Auth + RBAC Permission Middleware + transaksi database atomik (**78 REST API v2 endpoints**).
- **`frontend/`**: **Vue 3 + TypeScript + Vite + Tailwind CSS v4 + Pinia + Vue Router + TanStack Vue Query**.
- **`docs/`**: Dokumentasi lengkap arsitektur, alur bisnis, kontrak API, peta progres, dan laporan audit bug.

---

## Cara Menjalankan (Local Development)

### 1. Backend API (`http://127.0.0.1:8000`)
```bash
cd api
php artisan storage:link
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

### 2. Frontend Vue 3 (`http://localhost:5173`)
```bash
cd frontend
npm install
npm run dev
```

Vite sudah dikonfigurasi dengan proxy `/api` dan `/storage` → `http://127.0.0.1:8000`.

### Akun Demo Seeder
- **Super Admin** (akses penuh termasuk RBAC & Pengaturan): `admin@inlislite.local` / `password`
- **Pustakawan Sirkulasi** (dibatasi RBAC, tidak bisa ubah admin/pengaturan): `sirkulasi@inlislite.local` / `password`

### Pengujian & Verifikasi
- Backend: `cd api && php artisan test` (**17 passed, 159 assertions**)
- Frontend: `cd frontend && npm run build` (`vue-tsc -b && vite build`)
- Cek MySQL Legacy: `cd api && php artisan inlis:check-legacy-db` (lihat `api/.env.mysql.example`)

---

## Indeks Dokumentasi (`docs/`)
1. [docs/README.md](./docs/README.md) — Arsitektur & rekomendasi stack.
2. [docs/01-alur-bisnis-existing-vs-optimasi.md](./docs/01-alur-bisnis-existing-vs-optimasi.md) — Flowchart proses bisnis *As-Is vs To-Be*.
3. [docs/02-spesifikasi-api-backend.md](./docs/02-spesifikasi-api-backend.md) — Standar kontrak REST API v2.
4. [docs/03-panduan-redesign-interface.md](./docs/03-panduan-redesign-interface.md) — Panduan desain UI/UX Back Office Vue 3.
5. [docs/04-peta-progres-modernisasi.md](./docs/04-peta-progres-modernisasi.md) — Peta status 100% Back Office & roadmap publik/kiosk.
6. [docs/05-laporan-audit-dan-referensi-final.md](./docs/05-laporan-audit-dan-referensi-final.md) — Laporan hasil cek bug, perbaikan keamanan, dan daftar modul final.
