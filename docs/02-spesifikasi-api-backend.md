# Spesifikasi REST API Backend (`Iopri Library — /api/v2`)

Dokumen ini memuat seluruh endpoint aktual yang terdaftar pada [`api/routes/api.php`](../api/routes/api.php) dan [`api/routes/web.php`](../api/routes/web.php). Backend dibangun dengan **Laravel** (*stateless REST API* menggunakan **Laravel Sanctum** dan **Supabase Postgres + Storage**) untuk dikonsumsi oleh Frontend SPA **Vue 3 + TypeScript** serta integrasi eksternal (OPAC & OAI-PMH).

- **Base URL Production**: `https://api-inlislite.vercel.app/api/v2`
- **OAI-PMH Endpoint**: `https://api-inlislite.vercel.app/api/v2/public/oai` (alias: `https://api-inlislite.vercel.app/oai`)
- **Dokumentasi Interaktif (OpenAPI 3.0)**: `https://api-inlislite.vercel.app/api/docs`
- **Skema JSON OpenAPI**: `https://api-inlislite.vercel.app/api/openapi.json`

---

## 1. Standar Umum API

### A. Autentikasi & Otorisasi
- **Back Office**: `Authorization: Bearer <sanctum_token>` (`auth:sanctum`).
- **RBAC**: Middleware `permission:admin.*` dan `permission:settings.*` memverifikasi izin peran pengguna.
- **Rate Limiting**:
  - Login petugas & autentikasi anggota publik: `throttle:5,1`
  - Pendaftaran anggota publik: `throttle:30,1`
  - Endpoint publik baca/submit lainnya: `throttle:60,1`
- **Audit Log**: Mutasi data penting dicatat melalui `AuditLogger::record()`.

### B. Format Response Standar

**Sukses (Single / Action):**
```json
{
  "success": true,
  "message": "OK",
  "data": { ... }
}
```

**Sukses (List dengan Server-Side Pagination):**
```json
{
  "success": true,
  "data": [ ... ],
  "meta": {
    "page": 1,
    "per_page": 10,
    "total": 120,
    "total_pages": 12
  }
}
```

**Error Terstruktur:**
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Pesan error yang ramah pengguna."
  }
}
```

### C. Penyimpanan Media (Supabase Storage)
Endpoint upload (`members/{id}/photo`, `catalogs/{id}/cover`, `catalogs/{id}/upload-file`) menggunakan `SupabaseStorageService`:
- Di production, file diunggah ke bucket publik **`inlislite-media`** (`SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY`, `SUPABASE_STORAGE_BUCKET`).
- Di lingkungan lokal tanpa kredensial Supabase Storage, otomatis *fallback* ke disk `public` Laravel.
- Kompresi otomatis dilakukan di sisi klien (`pdf-lib` *lossless object streams* untuk PDF, Canvas WebP untuk cover/foto).

---

## 2. Endpoint Publik (Tanpa Token Petugas)

### A. OPAC & OAI-PMH
| Method | Endpoint | Rate Limit | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v2/public/opac/catalogs` | `60/mnt` | Pencarian & daftar katalog publik (pagination, facet, sort). |
| `GET` | `/api/v2/public/opac/browse` | `60/mnt` | Telusur katalog berdasarkan kategori/huruf. |
| `GET` | `/api/v2/public/opac/catalogs/{id}` | `60/mnt` | Detail katalog OPAC, eksemplar, konten digital, dan tag MARC. |
| `GET` / `POST` | `/api/v2/public/oai` | `60/mnt` | OAI-PMH 2.0 Repository (`Identify`, `ListRecords`, dll.). Alias: `/oai`. |

### B. Referensi Wilayah
| Method | Endpoint | Rate Limit | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v2/public/regions/provinces` | `60/mnt` | Daftar provinsi Indonesia. |
| `GET` | `/api/v2/public/regions/regencies/{provinceCode}` | `60/mnt` | Daftar kabupaten/kota berdasarkan kode provinsi. |

### C. Baca Ditempat (Publik / Kiosk)
| Method | Endpoint | Rate Limit | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v2/public/read-on-location/locations` | `60/mnt` | Daftar perpustakaan & ruang baca aktif. |
| `GET` | `/api/v2/public/read-on-location/stats` | `60/mnt` | Statistik baca di tempat hari ini. |
| `POST` | `/api/v2/public/read-on-location/check-member` | `60/mnt` | Validasi nomor anggota terdaftar. |
| `POST` | `/api/v2/public/read-on-location/scan` | `60/mnt` | Catat kunjungan baca di tempat berdasarkan barcode koleksi. |

### D. Buku Tamu (Publik / Kiosk)
| Method | Endpoint | Rate Limit | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v2/public/guestbook/options` | `60/mnt` | Opsi lokasi perpustakaan, tujuan, pekerjaan, & pendidikan. |
| `GET` | `/api/v2/public/guestbook/stats` | `60/mnt` | Statistik kunjungan buku tamu. |
| `POST` | `/api/v2/public/guestbook/check-member` | `60/mnt` | Validasi nomor anggota sebelum isi buku tamu anggota. |
| `POST` | `/api/v2/public/guestbook/submit` | `60/mnt` | Simpan kunjungan anggota, non-anggota, atau rombongan. |

### E. Keanggotaan Online (`/api/v2/public/member-portal`)
| Method | Endpoint | Rate Limit | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v2/public/member-portal/login` | `5/mnt` | Login anggota menggunakan nomor anggota & password. |
| `POST` | `/api/v2/public/member-portal/activate-password` | `5/mnt` | Aktivasi password pertama kali untuk anggota lama. |
| `POST` | `/api/v2/public/member-portal/forgot-lookup` | `5/mnt` | Cek data akun anggota untuk pemulihan password. |
| `POST` | `/api/v2/public/member-portal/change-password` | `60/mnt` | Ganti password akun anggota. |
| `GET` | `/api/v2/public/member-portal/dashboard` | `60/mnt` | Ringkasan dashboard keanggotaan online. |
| `GET` | `/api/v2/public/member-portal/loans` | `60/mnt` | Daftar peminjaman aktif & riwayat pinjam anggota. |
| `POST` | `/api/v2/public/member-portal/loans/{itemId}/renew` | `60/mnt` | Perpanjangan mandiri koleksi yang dipinjam. |
| `GET` | `/api/v2/public/member-portal/violations` | `60/mnt` | Daftar pelanggaran & denda anggota. |
| `GET` | `/api/v2/public/member-portal/bookings` | `60/mnt` | Daftar pemesanan koleksi oleh anggota. |
| `GET` | `/api/v2/public/member-portal/read-on-location` | `60/mnt` | Riwayat baca di tempat anggota. |
| `GET` | `/api/v2/public/member-portal/visits` | `60/mnt` | Riwayat kunjungan buku tamu anggota. |
| `GET` | `/api/v2/public/member-portal/donations` | `60/mnt` | Riwayat sumbangan koleksi oleh anggota. |
| `GET` | `/api/v2/public/member-portal/lockers` | `60/mnt` | Riwayat penggunaan loker anggota. |
| `GET` | `/api/v2/public/member-portal/profile` | `60/mnt` | Profil lengkap anggota. |
| `GET` | `/api/v2/public/member-portal/renewals` | `60/mnt` | Riwayat perpanjangan keanggotaan. |
| `GET` / `POST` | `/api/v2/public/member-portal/favorites` | `60/mnt` | Lihat & tambah koleksi favorit anggota. |
| `DELETE` | `/api/v2/public/member-portal/favorites/{id}` | `60/mnt` | Hapus koleksi dari favorit. |
| `GET` / `POST` | `/api/v2/public/member-portal/proposals` | `60/mnt` | Lihat & ajukan usulan koleksi baru. |
| `DELETE` | `/api/v2/public/member-portal/proposals/{id}` | `60/mnt` | Hapus usulan koleksi anggota. |

### F. Pendaftaran Anggota Mandiri
| Method | Endpoint | Rate Limit | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v2/public/member-registration/options` | `30/mnt` | Opsi form pendaftaran & ketentuan/persyaratan anggota. |
| `POST` | `/api/v2/public/member-registration/register` | `30/mnt` | Registrasi anggota baru mandiri. |

### G. Layanan Koleksi Digital, Artikel & Statistik
| Method | Endpoint | Rate Limit | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v2/public/digital-collection/home` | `60/mnt` | Koleksi digital terbaru, populer, dan unggulan. |
| `GET` | `/api/v2/public/digital-collection/search` | `60/mnt` | Pencarian koleksi digital dengan facet & pagination. |
| `GET` | `/api/v2/public/digital-collection/browse` | `60/mnt` | Telusur koleksi digital per kategori/tag. |
| `GET` | `/api/v2/public/articles/search` | `60/mnt` | Pencarian artikel dengan facet & pagination. |
| `GET` | `/api/v2/public/articles/browse` | `60/mnt` | Telusur indeks artikel. |
| `GET` | `/api/v2/public/articles/{id}` | `60/mnt` | Detail artikel beserta file digital & MARC (`id` numerik). |
| `GET` | `/api/v2/public/statistics` | `60/mnt` | Statistik perkembangan perpustakaan (`?periode=bulanan|tahunan`). |

---

## 3. Endpoint Back Office (`auth:sanctum`)

### A. Auth & Dashboard
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `POST` | `/api/v2/auth/login` | Login petugas & terbitkan Sanctum token (`throttle:5,1`). |
| `GET` | `/api/v2/auth/me` | Profil petugas & daftar izin RBAC aktif. |
| `POST` | `/api/v2/auth/logout` | Cabut token Sanctum aktif. |
| `POST` | `/api/v2/auth/change-password` | Ubah password petugas. |
| `GET` | `/api/v2/auth/my-logs` | Riwayat aktivitas petugas yang sedang login. |
| `GET` | `/api/v2/dashboard/summary` | Ringkasan metrik beranda Back Office. |

### B. Keanggotaan, Buku Tamu & Sumbangan
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` / `POST` | `/api/v2/members` | Daftar & tambah anggota baru. |
| `GET` | `/api/v2/members/renewals` | Daftar riwayat perpanjangan anggota. |
| `POST` | `/api/v2/members/batch-action` | Aksi massal anggota. |
| `GET` / `PATCH` / `DELETE` | `/api/v2/members/{id}` | Detail, ubah, dan hapus anggota. |
| `GET` / `POST` | `/api/v2/members/guests` | Daftar & tambah buku tamu. |
| `GET` | `/api/v2/members/guests/export` | Export data buku tamu. |
| `DELETE` | `/api/v2/members/guests/{id}` | Hapus entri buku tamu. |
| `GET` / `POST` | `/api/v2/members/donations` | Daftar & tambah sumbangan anggota. |
| `GET` | `/api/v2/members/import-template` | Unduh template Excel import anggota. |
| `POST` | `/api/v2/members/import-excel` | Import anggota via Excel. |
| `POST` | `/api/v2/members/import-csv` | Import anggota via CSV. |
| `GET` | `/api/v2/members/export` | Export data anggota. |

### C. Sirkulasi (`/api/v2/circulation`)
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` / `POST` | `/api/v2/circulation/loans` | Daftar & simpan transaksi peminjaman. |
| `POST` | `/api/v2/circulation/loans/continues` | Simpan peminjaman susulan. |
| `DELETE` | `/api/v2/circulation/loans/{id}` | Hapus item peminjaman. |
| `GET` | `/api/v2/circulation/members/{memberNo}/eligibility` | Cek kelayakan & kuota pinjam anggota. |
| `GET` | `/api/v2/circulation/collections/{barcode}/check` | Cek status barcode koleksi. |
| `POST` | `/api/v2/circulation/returns/preview` | Preview keterlambatan & estimasi denda. |
| `POST` | `/api/v2/circulation/returns/commit` | Commit pengembalian koleksi secara atomik. |
| `POST` | `/api/v2/circulation/renewals` | Perpanjang masa pinjam. |
| `GET` / `POST` | `/api/v2/circulation/violations` | Daftar & catat pelanggaran/denda. |
| `POST` | `/api/v2/circulation/violations/{id}/pay` | Catat pembayaran denda. |
| `DELETE` | `/api/v2/circulation/violations/{id}` | Hapus catatan pelanggaran. |
| `GET` / `POST` | `/api/v2/circulation/bookings` | Daftar & buat booking koleksi. |
| `POST` | `/api/v2/circulation/bookings/{id}/fulfill` | Penuhi booking menjadi peminjaman. |
| `DELETE` | `/api/v2/circulation/bookings/{id}` | Hapus booking koleksi. |
| `GET` / `POST` | `/api/v2/circulation/stock-opname/sessions` | Daftar & buat sesi stock opname. |
| `GET` | `/api/v2/circulation/stock-opname/sessions/{id}/detail` | Detail hasil scan stock opname. |
| `POST` | `/api/v2/circulation/stock-opname/sessions/{id}/scan` | Scan barcode stock opname. |
| `POST` | `/api/v2/circulation/stock-opname/sessions/{id}/close` | Tutup sesi stock opname. |
| `DELETE` | `/api/v2/circulation/stock-opname/sessions/{id}` | Hapus sesi stock opname. |
| `POST` | `/api/v2/circulation/shipments/verify-barcode` | Verifikasi kiriman/koleksi siap layan via barcode. |

### D. Akuisisi (`/api/v2/acquisitions`)
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` / `POST` | `/api/v2/acquisitions/proposals` | Daftar & tambah usulan koleksi. |
| `PATCH` | `/api/v2/acquisitions/proposals/{id}` | Update status usulan koleksi. |
| `GET` / `POST` | `/api/v2/acquisitions/collections` | Daftar & entri eksemplar koleksi baru. |
| `GET` | `/api/v2/acquisitions/collections/export` | Export data koleksi. |
| `GET` | `/api/v2/acquisitions/collections/import-template` | Unduh template Excel import koleksi. |
| `POST` | `/api/v2/acquisitions/collections/import-csv` | Import koleksi via CSV. |
| `POST` | `/api/v2/acquisitions/collections/import-excel` | Import koleksi via Excel. |
| `GET` / `PUT` | `/api/v2/acquisitions/collections/{id}` | Detail & update koleksi. |
| `POST` | `/api/v2/acquisitions/collections/{id}/quarantine` | Pindahkan koleksi ke karantina. |
| `POST` | `/api/v2/acquisitions/collections/{id}/restore` | Pulihkan koleksi dari karantina. |
| `POST` | `/api/v2/acquisitions/collections/{id}/change-title` | Ubah judul/katalog eksemplar koleksi. |
| `GET` / `POST` | `/api/v2/acquisitions/cardex` | Daftar & tambah kardeks terbitan berkala. |
| `PATCH` | `/api/v2/acquisitions/cardex/{id}/bind` | Penjilidan kardeks. |

### E. Katalog & Otoritas (`/api/v2/catalogs`)
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` / `POST` | `/api/v2/catalogs` | Daftar & buat katalog MARC. |
| `GET` / `PUT` | `/api/v2/catalogs/{id}` | Detail & perbarui tag MARC katalog. |
| `POST` | `/api/v2/catalogs/{id}/copy` | Salin/duplikasi katalog. |
| `POST` | `/api/v2/catalogs/{id}/publish` | Publikasikan katalog ke OPAC (`SIAP_LAYAN`). |
| `POST` | `/api/v2/catalogs/{id}/digital-assets` | Tambah tautan aset digital manual. |
| `POST` | `/api/v2/catalogs/batch-action` | Aksi massal katalog. |
| `GET` / `POST` | `/api/v2/catalogs/articles` | Daftar & tambah artikel katalog. |
| `GET` | `/api/v2/catalogs/digital-files` | Daftar seluruh file konten digital. |
| `GET` | `/api/v2/catalogs/export-marc` | Export metadata MARC. |
| `GET` | `/api/v2/catalogs/export-tags-excel` | Export tag katalog ke Excel. |
| `POST` | `/api/v2/catalogs/import-marc` | Import metadata MARC. |
| `GET` | `/api/v2/catalogs/external-search` | Pencarian katalog eksternal. |
| `POST` | `/api/v2/catalogs/external-copy` | Salin katalog dari sumber eksternal. |
| `GET` | `/api/v2/authority/suggest` | Auto-suggest tajuk pengarang, subjek, & DDC. |

### F. Layanan Pendukung, Laporan & Pengaturan
| Method | Endpoint | Middleware | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v2/read-on-location` | `auth:sanctum` | Daftar transaksi baca di tempat. |
| `POST` | `/api/v2/read-on-location/scan` | `auth:sanctum` | Scan koleksi baca di tempat. |
| `DELETE` | `/api/v2/read-on-location/{id}` | `auth:sanctum` | Hapus catatan baca di tempat. |
| `GET` / `POST` | `/api/v2/lockers` | `auth:sanctum` | Daftar & tambah loker. |
| `PATCH` | `/api/v2/lockers/{id}` | `auth:sanctum` | Ubah status loker. |
| `POST` | `/api/v2/lockers/transactions` | `auth:sanctum` | Transaksi pinjam/kembali kunci loker. |
| `GET` / `POST` | `/api/v2/deposits` | `auth:sanctum` | Daftar & tambah transaksi deposit. |
| `GET` | `/api/v2/surveys` | `auth:sanctum` | Daftar survei perpustakaan. |
| `GET` / `POST` | `/api/v2/surveys/{id}/questions` | `auth:sanctum` | Daftar & tambah pertanyaan survei. |
| `POST` | `/api/v2/surveys/{id}/responses` | `auth:sanctum` | Simpan jawaban survei. |
| `GET` | `/api/v2/reports` | `auth:sanctum` | Ringkasan laporan lintas modul. |
| `GET` | `/api/v2/reports/filter-options` | `auth:sanctum` | Opsi filter dinamis untuk laporan. |
| `GET` | `/api/v2/reports/run` | `auth:sanctum` | Eksekusi laporan berdasarkan parameter. |
| `GET` | `/api/v2/settings/legacy-db-status` | `auth:sanctum` | Status koneksi database legacy. |
| `GET` | `/api/v2/settings` | `auth:sanctum` | Baca seluruh konfigurasi sistem. |
| `PUT` | `/api/v2/settings/{group}` | `permission:settings.*` | Perbarui konfigurasi per grup. |

### G. Admin, Master Data, Transfer, Analytics & SMS
| Method | Endpoint | Middleware | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` / `POST` | `/api/v2/admin/users` | `permission:admin.*` | Daftar & buat akun petugas. |
| `PATCH` | `/api/v2/admin/users/{id}` | `permission:admin.*` | Update akun petugas. |
| `GET` / `POST` | `/api/v2/admin/roles` | `permission:admin.*` | Daftar & buat peran RBAC. |
| `PUT` | `/api/v2/admin/roles/{id}` | `permission:admin.*` | Update peran & izin RBAC. |
| `GET` | `/api/v2/admin/audit-logs` | `permission:admin.*` | Audit log aktivitas sistem. |
| `GET` | `/api/v2/admin/utilities/backups` | `permission:admin.*` | Daftar arsip backup. |
| `POST` | `/api/v2/admin/utilities/backup` | `permission:admin.*` | Jalankan backup database. |
| `POST` | `/api/v2/admin/utilities/reindex` | `permission:admin.*` | Trigger re-index pencarian. |
| `GET` | `/api/v2/masters/{category}` | `auth:sanctum` | Daftar data master per kategori. |
| `POST` / `PUT` / `DELETE` | `/api/v2/masters/{category}[/{id}]` | `permission:settings.*` | Tambah, ubah, dan hapus data master. |
| `GET` / `POST` | `/api/v2/transfers` | `auth:sanctum` | Daftar & buat transfer koleksi antar lokasi. |
| `POST` | `/api/v2/transfers/{id}/receive` | `auth:sanctum` | Terima transfer koleksi. |
| `GET` | `/api/v2/analytics/search-histories` | `auth:sanctum` | Riwayat pencarian OPAC / LKD / Artikel. |
| `GET` | `/api/v2/sms/logs` | `auth:sanctum` | Log pengiriman SMS/notifikasi. |
| `POST` | `/api/v2/sms/send` | `auth:sanctum` | Kirim SMS manual. |
| `POST` | `/api/v2/sms/queue-overdue` | `auth:sanctum` | Antrikan pengingat keterlambatan. |

### H. Upload Media (Supabase Storage) & Cetak
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `POST` | `/api/v2/members/{id}/photo` | Upload foto anggota (`photo`: jpg/jpeg/png/webp, maks. 2 MB). |
| `POST` | `/api/v2/catalogs/{id}/cover` | Upload cover katalog (`cover`: jpg/jpeg/png/webp, maks. 3 MB). |
| `POST` | `/api/v2/catalogs/{id}/upload-file` | Upload file konten digital (`file`: pdf/epub/mp3/mp4/txt, maks. 20 MB). |
| `GET` | `/api/v2/print/member-card/{id}` | Data cetak kartu anggota + QR payload. |
| `GET` | `/api/v2/print/catalog-card/{id}` | Data cetak kartu katalog. |
| `GET` | `/api/v2/print/collection-labels` | Data cetak label punggung/barcode koleksi. |
| `GET` | `/api/v2/print/loan-receipt/{loanId}` | Data cetak struk peminjaman. |
| `GET` | `/api/v2/print/deposit-letter/{id}` | Data cetak surat terima deposit. |
