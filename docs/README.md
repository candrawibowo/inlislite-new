# Dokumentasi Modernisasi Backend INLISLite v3

Dokumentasi ini menjadi acuan teknis dan bisnis untuk memodernisasi **Back Office INLISLite v3** (`backend/`) dengan memisahkan **Frontend (SPA)** dan **Backend (REST API)**, sekaligus mengoptimalkan alur proses bisnis perpustakaan.

---

## 1. Tujuan Modernisasi

1. **Pemisahan Frontend & Backend (Decoupled Architecture)**  
   Menggantikan rendering server-side Yii2 + AdminLTE + jQuery yang terikat erat dengan logika controller, menjadi antarmuka modern berbasis **API-first**.
2. **Optimasi Alur Proses Bisnis**  
   Menghilangkan ketergantungan pada `$_SESSION` di sirkulasi, menyatukan transaksi pengembalian & pelanggaran secara atomik, serta merapikan alur akuisisi ke pengkatalogan.
3. **Skalabilitas & Maintainability**  
   Memungkinkan pengembangan paralel antara tim Frontend dan Backend serta membuka jalan untuk konsolidasi layanan publik (`opac`, `keanggotaan`, `digitalcollection`, dan kiosk mandiri) di fase berikutnya.

---

## 2. Rekomendasi Stack Teknologi

| Komponen                    | Stack yang Direkomendasikan                                                 | Keterangan                                                                                                                                             |
| :-------------------------- | :-------------------------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Frontend (Back Office)**  | **React + TypeScript + Vite**                                               | SPA cepat, modular, dan _type-safe_.                                                                                                                   |
| **UI & Styling**            | **Tailwind CSS + shadcn/ui**                                                | Desain modern, aksesibel, berbasis design tokens.                                                                                                      |
| **State & Data Table**      | **TanStack Query + TanStack Table + React Hook Form + Zod**                 | Ideal untuk tabel data perpustakaan yang besar (server-side pagination, filter, sorting) dan validasi form kompleks.                                   |
| **Backend API**             | **Laravel 11+ (PHP 8.2+)** (atau jembatan **Yii2 REST** pada fase transisi) | Tetap di ekosistem PHP agar migrasi logika dari `common/components/` dan 362 model di `common/models/` berjalan bertahap tanpa menulis ulang dari nol. |
| **Autentikasi & Otorisasi** | **JWT / Bearer Token + RBAC**                                               | Menggantikan `DbSession` dan `mdmsoft/yii2-admin` untuk akses API yang _stateless_.                                                                    |
| **Database & Search**       | **MySQL** (existing) + **Elasticsearch**                                    | Mempertahankan skema data utama INLISLite dan optimasi pencarian katalog.                                                                              |

---

## 3. Strategi Migrasi Bertahap (_Strangler Fig Pattern_)

```mermaid
flowchart LR
    User["Petugas / Pustakawan"] --> Proxy["Reverse Proxy / API Gateway"]
    Proxy -->|Modul Baru| FE["Frontend SPA<br/>(React + TypeScript)"]
    FE -->|JSON / REST| API["Backend REST API<br/>(PHP 8.2+ / Laravel)"]
    Proxy -->|Modul Belum Dimigrasi| Legacy["Backend Yii2 Existing<br/>(AdminLTE)"]
    API --> DB[("MySQL INLISLite")]
    Legacy --> DB
    API --> ES[("Elasticsearch")]
```

Urutan prioritas migrasi modul yang disarankan:

1. **Fase 1 (Core Operasional)**: Autentikasi/RBAC, **Sirkulasi**, dan **Keanggotaan (`member`)**.
2. **Fase 2 (Pengolahan Koleksi)**: **Akuisisi** dan **Pengkatalogan (MARC & Konten Digital)**.
3. **Fase 3 (Layanan Pendukung & Kontrol)**: **Baca di Tempat**, **Loker**, **Deposit**, **Survey**, **Laporan**, dan **Setting**.

---

## 4. Daftar Dokumen

1. [01-alur-bisnis-existing-vs-optimasi.md](./01-alur-bisnis-existing-vs-optimasi.md) — Pemetaan alur proses bisnis _As-Is (Existing)_ vs _To-Be (Optimized)_ lengkap dengan flowchart Mermaid.
2. [02-spesifikasi-api-backend.md](./02-spesifikasi-api-backend.md) — Standar kontrak REST API, autentikasi, format response, dan daftar endpoint per modul backend.
3. [03-panduan-redesign-interface.md](./03-panduan-redesign-interface.md) — Panduan desain UI/UX Back Office modern, komponen utama, dan pola interaksi (khususnya alur _scan-first_).
