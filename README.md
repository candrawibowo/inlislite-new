# Iopri Library

Sistem informasi perpustakaan untuk **Perpustakaan Pusat Penelitian Kelapa Sawit (PPKS)** berbasis Laravel 13 dan Vue 3. Aplikasi ini mengadopsi alur kerja operasional, struktur metadata MARC21, dan protokol interoperabilitas **INLISLite v3** dengan pemisahan backend API dan frontend SPA.

- **Portal Layanan Publik**: [https://ioprilibrary.vercel.app](https://ioprilibrary.vercel.app)
- **API Gateway**: [https://api-inlislite.vercel.app/api/v2](https://api-inlislite.vercel.app/api/v2)
- **OAI-PMH Repository**: [https://api-inlislite.vercel.app/api/v2/public/oai?verb=Identify](https://api-inlislite.vercel.app/api/v2/public/oai?verb=Identify)

---

## Arsitektur & Stack

| Bagian | Teknologi | Keterangan |
|---|---|---|
| `api/` | Laravel 13, PHP 8.5, Sanctum | REST API v2, transaksi sirkulasi atomik, OAI-PMH, SRU/ISBN copy cataloging |
| `frontend/` | Vue 3, TypeScript, Vite, Tailwind CSS v4, TanStack Query | Portal layanan publik, OPAC, dan panel operasional Back Office |
| Database | PostgreSQL (Supabase) / SQLite (lokal) | Row Level Security (RLS) aktif pada tabel publik, index query untuk skala puluhan ribu baris |
| Deployment | Vercel | Backend serverless (`api/vercel.json`) dan static SPA (`frontend/`) |

---

## Daftar Layanan

### Portal Publik (`/`)
- **OPAC** (`/opac`, `/opac/:id`) — Pencarian katalog, filter jenis bahan & ketersediaan, tampilan 1/2 kolom, sitasi APA, tampung, ekspor MARC, dan karya terkait.
- **Layanan Koleksi Digital** (`/layanan-digital`) — Pencarian sederhana/lanjutan, browse kategori, facet *Lebih Spesifik*, serta daftar file digital per katalog.
- **Indeks Artikel** (`/artikel`, `/artikel/:id`) — Pencarian artikel ilmiah, filter sumber katalog induk, metadata lengkap, sitasi, dan MARC induk.
- **Buku Tamu** (`/buku-tamu`) — Pemilihan lokasi (Pusat Penelitian Kelapa Sawit / Perpustakaan Keliling) dengan 3 tab: Anggota, Non Anggota, dan Rombongan.
- **Baca Ditempat** (`/baca-ditempat`) — Pemindaian kartu anggota / non-anggota dan barcode koleksi dengan ringkasan baca harian.
- **Pendaftaran Anggota** (`/pendaftaran-anggota`) — Ketentuan pendaftaran, formulir identitas, dropdown wilayah (Provinsi/Kabupaten), dan cetak slip registrasi.
- **Keanggotaan Online** (`/keanggotaan-online`) — Login terpisah anggota (`X-Member-Token`), aktivasi password, profil, riwayat pinjaman & perpanjangan mandiri, pelanggaran, pemesanan, favorit, usulan koleksi, dan kunjungan.
- **Statistik Perpustakaan** (`/statistik`) — Filter bulanan/tahunan dengan 10 grafik perkembangan kunjungan, anggota, koleksi, peminjaman, dan baca di tempat.

### Back Office (`/backoffice`)
- Katalog & Salin Katalog Eksternal (ISBN/SRU), Akuisisi & Entri Koleksi, Keanggotaan (Entri, Daftar, Import/Export Excel, Perpanjangan, Sumbangan), Sirkulasi (Peminjaman, Pengembalian, Pelanggaran, Stock Opname), Laporan, Buku Tamu, Baca Ditempat, Riwayat OPAC, dan RBAC.

---

## Menjalankan di Lokal

### Prasyarat
- PHP >= 8.2, Composer
- Node.js >= 20, npm

### 1. Backend (`http://127.0.0.1:8000`)
```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

### 2. Frontend (`http://localhost:5173`)
```bash
cd frontend
npm install
npm run dev
```

Pada mode development, Vite meneruskan request `/api` dan `/storage` ke `http://127.0.0.1:8000` (konfigurasi di `frontend/vite.config.ts`).

---

## Konfigurasi Production

### Backend (`api/`)
- `DB_CONNECTION=pgsql` dengan kredensial pooler Supabase
- `DB_SSLMODE=require`
- `CORS_ALLOWED_ORIGINS=https://ioprilibrary.vercel.app`
- `CACHE_STORE=database` (atau `file` untuk lokal)

### Frontend (`frontend/`)
- `VITE_API_BASE_URL=https://api-inlislite.vercel.app/api/v2`

---

## Verifikasi Build

```bash
# Cek sintaks PHP
find api/app -name "*.php" -print0 | xargs -0 -n1 php -l

# Cek status migrasi
cd api && php artisan migrate:status

# Cek tipe TypeScript dan build produksi
cd frontend && npm run build
```

---

## Dokumentasi Teknis (`docs/`)
- [docs/README.md](./docs/README.md) — Ringkasan arsitektur sistem
- [docs/01-alur-bisnis-existing-vs-optimasi.md](./docs/01-alur-bisnis-existing-vs-optimasi.md) — Pemetaan alur bisnis
- [docs/02-spesifikasi-api-backend.md](./docs/02-spesifikasi-api-backend.md) — Spesifikasi endpoint REST API v2
- [docs/03-panduan-redesign-interface.md](./docs/03-panduan-redesign-interface.md) — Standar antarmuka
- [docs/04-peta-progres-modernisasi.md](./docs/04-peta-progres-modernisasi.md) — Peta modul
- [docs/05-laporan-audit-dan-referensi-final.md](./docs/05-laporan-audit-dan-referensi-final.md) — Catatan audit dan perbaikan

---

## Lisensi & Atribusi

Sistem ini dikembangkan dengan mengacu pada alur bisnis dan standar metadata MARC21 dari **INLISLite v3** (*Integrated Library System*).

- © Perpustakaan Nasional Republik Indonesia (INLISLite Open Source).
- Tidak untuk diperjualbelikan sesuai ketentuan distribusi dan modifikasi perangkat lunak INLISLite.
