# Spesifikasi & Blueprint REST API Backend (`/api/v2`)

Dokumen ini mendefinisikan standar kontrak **REST API v2** untuk memisahkan antarmuka Back Office dari logika backend INLISLite v3. API dirancang *stateless* (tanpa `$_SESSION`) untuk dikonsumsi oleh Frontend SPA (React + TypeScript) maupun integrasi masa depan (OPAC & Kiosk).

---

## 1. Standar Umum API

### A. Autentikasi & Otorisasi
- **Skema**: `Authorization: Bearer <jwt_access_token>` + *Refresh Token* (HTTP-only cookie atau endpoint refresh).
- **RBAC**: Menggunakan pemetaan peran & izin (menggantikan `mdmsoft/yii2-admin`), diverifikasi di middleware setiap endpoint.
- **Audit Log**: Setiap aksi mutasi (`POST`, `PUT`, `PATCH`, `DELETE`) mencatat `user_id`, `terminal_ip`, `timestamp`, dan ringkasan perubahan.

### B. Format Response Standar

**Sukses (Single / Action):**
```json
{
  "success": true,
  "message": "Transaksi peminjaman berhasil disimpan",
  "data": {
    "loan_id": "202612090001",
    "member_no": "202400123",
    "items_count": 2
  }
}
```

**Sukses (List dengan Server-Side Pagination):**
```json
{
  "success": true,
  "data": [ ... ],
  "meta": {
    "page": 1,
    "per_page": 25,
    "total": 1420,
    "total_pages": 57
  }
}
```

**Error Terstruktur (Menggantikan JS Alert / jQuery DOM Injection):**
```json
{
  "success": false,
  "error": {
    "code": "MEMBER_SUSPENDED",
    "message": "Anggota sedang dalam masa suspend hingga 2026-12-15.",
    "details": {
      "suspend_until": "2026-12-15",
      "reason": "Keterlambatan pengembalian"
    }
  }
}
```

---

## 2. Daftar Endpoint Utama per Modul

### A. Auth & User Context
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `POST` | `/api/v2/auth/login` | Login petugas & terbitkan access/refresh token. |
| `POST` | `/api/v2/auth/refresh` | Perbarui access token yang kedaluwarsa. |
| `POST` | `/api/v2/auth/logout` | Cabut refresh token aktif. |
| `GET` | `/api/v2/auth/me` | Profil petugas, lokasi cabang/layanan aktif, dan daftar permission RBAC. |

### B. Sirkulasi (`/api/v2/circulation`) — *Prioritas Fase 1*
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` | `/api/v2/circulation/members/{memberNo}/eligibility` | Cek validitas anggota (aktif, suspend, tunggakan, kuota pinjam tersisa). |
| `GET` | `/api/v2/circulation/collections/{barcode}/check` | Cek status kelayakan koleksi untuk dipinjam/dikembalikan. |
| `POST` | `/api/v2/circulation/loans` | Simpan transaksi peminjaman multi-item dalam **1 DB transaction**. |
| `POST` | `/api/v2/circulation/returns/preview` | Hitung estimasi keterlambatan & denda dari daftar barcode sebelum commit. |
| `POST` | `/api/v2/circulation/returns/commit` | Commit pengembalian + pencatatan pelanggaran/denda secara **atomik**. |
| `POST` | `/api/v2/circulation/renewals` | Perpanjangan masa pinjam koleksi. |
| `GET` | `/api/v2/circulation/bookings` | Daftar koleksi yang dipesan via OPAC. |
| `POST` | `/api/v2/circulation/bookings/{id}/fulfill` | Konversi booking menjadi transaksi peminjaman. |
| `POST` | `/api/v2/circulation/stock-opname/sessions` | Buat & kelola sesi stock opname. |
| `POST` | `/api/v2/circulation/stock-opname/sessions/{id}/scan` | Batch/real-time scan barcode untuk rekonsiliasi stock opname. |

### C. Keanggotaan (`/api/v2/members`) — *Prioritas Fase 1*
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` | `/api/v2/members` | Daftar anggota (filter status, jenis anggota, pencarian, pagination). |
| `POST` | `/api/v2/members` | Registrasi anggota baru + upload foto ter-crop. |
| `GET` | `/api/v2/members/{id}` | Detail profil anggota, riwayat pinjam, dan pelanggaran. |
| `PATCH` | `/api/v2/members/{id}` | Update data anggota atau perpanjangan masa berlaku. |
| `GET` | `/api/v2/members/nik/{nik}/lookup` | Cek/bind data kependudukan sebelum simpan. |
| `POST` | `/api/v2/members/import` | Import massal anggota (async job + progress endpoint). |
| `GET` | `/api/v2/members/{id}/card` | Generate data/PDF kartu anggota & QR code. |

### D. Akuisisi & Pengkatalogan (`/api/v2/acquisitions` & `/api/v2/catalogs`) — *Fase 2*
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` / `POST` | `/api/v2/acquisitions/proposals` | Kelola usulan koleksi (dari pemustaka atau staf). |
| `GET` / `POST` | `/api/v2/acquisitions/collections` | Input eksemplar koleksi, nomor induk, & generate barcode. |
| `POST` | `/api/v2/acquisitions/collections/import` | Import koleksi massal via Excel (async job). |
| `GET` / `POST` | `/api/v2/acquisitions/cardex` | Pencatatan kardeks terbitan berkala & koleksi jilid. |
| `GET` / `POST` | `/api/v2/catalogs` | Daftar & pembuatan katalog standar MARC. |
| `GET` / `PUT` | `/api/v2/catalogs/{id}` | Detail & update tag MARC katalog. |
| `POST` | `/api/v2/catalogs/{id}/publish` | Validasi & ubah status ke `SIAP_LAYAN` + trigger re-index Elasticsearch. |
| `POST` | `/api/v2/catalogs/{id}/digital-assets` | Upload cover & konten digital (PDF/audio/video). |
| `GET` | `/api/v2/authority/suggest` | Auto-suggest Tajuk Pengarang, Tajuk Subjek, & Call Number DDC. |
| `POST` | `/api/v2/catalogs/batch-action` | Aksi massal (karantina, restore, export tag MARC, cetak label/kartu). |

### E. Layanan Pendukung, Laporan & Pengaturan — *Fase 3*
| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `POST` | `/api/v2/read-on-location/scan` | Catat/kembalikan koleksi baca di tempat. |
| `GET` / `POST` | `/api/v2/lockers/transactions` | Status grid loker & transaksi pinjam/kembali kunci. |
| `GET` / `POST` | `/api/v2/deposits` | Pengelolaan serah simpan karya cetak/rekam (UU No. 4/1990). |
| `GET` / `POST` | `/api/v2/surveys` | Manajemen pertanyaan, pilihan, & hasil survei. |
| `GET` / `POST` | `/api/v2/reports/{domain}` | Generate laporan (sirkulasi, anggota, koleksi, buku tamu, dll.) & async export. |
| `GET` / `PUT` | `/api/v2/settings/{group}` | Baca & perbarui konfigurasi sistem (`umum`, `sirkulasi`, `katalog`, `opac`, dll.). |
