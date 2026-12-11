# Peta Progres Modernisasi INLISLite New (Laravel 13 + Vue 3)

Dokumen ini mencatat status akhir **Back Office 100% (Task 1–3 selesai)** di [inislite-new](file:///Users/candrawibowo/Downloads/mysql/htdocs/inislite-new) sebelum tahap **Cek Bug Menyeluruh** dan pengembangan portal publik/kiosk.

---

## 1. Status Back Office: **100% Paritas Penuh & Teroptimasi (63/63 Operasional + 108/108 Master & Setting Terkonsolidasi)**

| Modul Back Office | Status | Optimasi Alur di `inislite-new` (Laravel 13 + Vue 3) |
| :--- | :---: | :--- |
| **Core, Auth, RBAC, Audit Log & Bahasa** | **100%** | Login Sanctum, Middleware `permission:*`, Manajemen Petugas & Role, Audit Log, Dark Mode, Switch Bahasa **ID/EN** tanpa reload. |
| **Dashboard Operasional** | **100%** | Metrik real-time (anggota, koleksi, pinjaman, keterlambatan, denda), quick actions, aktivitas terbaru. |
| **Sirkulasi** | **100%** | Cek eligibilitas, Peminjaman multi-item atomik (tanpa `$_SESSION`), Pengembalian + Pelanggaran/Denda atomik, Perpanjangan, Booking OPAC → Pinjam, Stock Opname, Cetak Kuitansi. |
| **Mutasi Kirim/Terima Koleksi** | **100%** | Menggabungkan `akuisisi/PengirimanKoleksi` + `sirkulasi/PenerimaanKoleksi` menjadi 1 workflow tracking (`IN_TRANSIT` → `RECEIVED`). |
| **Keanggotaan** | **100%** | Daftar anggota (filter/pagination), Registrasi, Perpanjangan, Cabut Suspend, Upload Foto fisik, Cetak Kartu Anggota, Buku Tamu/Pengunjung, Sumbangan, Import CSV massal. |
| **Akuisisi** | **100%** | Usulan koleksi (Approve/Reject/Acquire + auto-barcode), Inventaris eksemplar, Cetak Label Punggung & Barcode, Kardeks Terbitan Berkala & Proses Jilid, Import CSV koleksi. |
| **Pengkatalogan MARC** | **100%** | Pipeline status (`AKUISISI_DRAFT` → `SIAP_LAYAN` / `KARANTINA`), Editor 3-tab (*Form Terstruktur + Auto-Suggest DDC*, *Raw MARC Tags*, *Upload Cover & File Fisik PDF/EPUB*), Salin Katalog, Artikel Katalog, Cetak Kartu Katalog Standar, Batch Action, Export MARC JSON. |
| **Baca di Tempat, Loker & Deposit** | **100%** | Quick-scan Baca di Tempat, Visual Grid Loker (+ Master CRUD & Maintenance), Deposit UU 4/1990 (+ Cetak Surat Terima Kasih). |
| **History OPAC/LKD & SMS Gateway** | **100%** | Riwayat pencarian OPAC/LKD/Article (Simple/Advanced/Browse), SMS Gateway manual + antrean otomatis pengingat jatuh tempo. |
| **Laporan 12 Domain & Survei** | **100%** | Seluruh 11 domain laporan `inlislite3` + Pelanggaran (total 12 domain) + filter tanggal + Export CSV & Cetak, serta Survei Pemustaka + Builder Pertanyaan. |
| **Master Data Referensi, Pengaturan & Utilitas** | **100%** | Mengonsolidasikan 90+ controller master referensi lama ke 1 halaman **Master Data** (13 kategori), 10 grup Pengaturan, Backup Snapshot, Reindex OPAC, serta Adapter MySQL Legacy (`inlislite3`). |

---

## 2. Tahap Berikutnya
1. **1x Cek Bug Menyeluruh Back Office** (audit keamanan, edge-case API & UI, full test suite, build produksi).
2. **Fase Publik & Kiosk Mandiri** (opsional setelah Back Office final): Portal Publik terpadu (`opac`, `digitalcollection`, `article`, `keanggotaan`) dan Kiosk Mandiri (`guestbook`, `peminjamanmandiri`, `pengembalianmandiri`).
