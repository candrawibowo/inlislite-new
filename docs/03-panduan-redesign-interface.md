# Panduan Redesign Interface Back Office (React + Tailwind + shadcn/ui)

Dokumen ini menjadi standar desain antarmuka (UI/UX) untuk menggantikan tema AdminLTE lama pada **Back Office INLISLite v3**, dengan fokus pada kecepatan kerja pustakawan, kejelasan alur, dan arsitektur komponen modern.

---

## 1. Prinsip Desain & Struktur Layout

1. **Modern SaaS Layout**:
   - **Sidebar Navigasi Terkelompok** berdasarkan alur kerja pustakawan (bukan sekadar daftar controller):
     - _Operasional Harian_: Dashboard, Sirkulasi (Pinjam/Kembali/Perpanjangan/Booking), Baca di Tempat, Loker.
     - _Keanggotaan_: Daftar Anggota, Registrasi & Verifikasi, Daftar Pengunjung.
     - _Pengolahan Koleksi_: Akuisisi & Usulan, Pengkatalogan (MARC), Konten Digital, Karantina, Cetak Label/Kartu.
     - _Layanan Khusus & Kontrol_: Deposit, Stock Opname, Survei, Laporan Terpusat.
     - _Administrasi_: Pengaturan Sistem (terkonsolidasi), Manajemen Peran (RBAC), Audit Log.
   - **Global Command Palette (`Cmd/Ctrl + K`)**: Untuk melompat cepat ke menu, mencari nomor anggota, atau memindai barcode koleksi dari mana saja.
   - **Design Tokens & Dark Mode**: Menggunakan token warna semantik (`Primary`, `Secondary`, `Success`, `Warning`, `Danger`, `Neutral`), sistem spasi 8px, dan dukungan mode terang/gelap.

2. **Standar State & Aksesibilitas**:
   - Setiap halaman wajib menangani **Loading State** (skeleton), **Empty State** (pesan jelas + CTA), dan **Error State** (pesan ramah + tombol retry).
   - Mendukung navigasi keyboard penuh (termasuk _Enter-to-submit_ pada barcode scanner) dan atribut ARIA.

---

## 2. Pola Halaman Utama (Page Patterns)

### A. Dashboard Back Office

- **Summary Cards**: Total sirkulasi hari ini, anggota aktif baru, koleksi siap layan, dan jumlah keterlambatan/booking pending.
- **Quick Actions**: Tombol cepat ke _Peminjaman_, _Pengembalian_, _Registrasi Anggota_, dan _Input Koleksi_.
- **Charts & Recent Activity**: Grafik tren sirkulasi & kunjungan harian, serta daftar transaksi terbaru.

### B. Halaman Sirkulasi (_Scan-First Split-Pane UI_)

Menggantikan form bertahap yang memicu reload halaman:

- **Panel Kiri (Input & Profil Anggota)**:
  - Input auto-focus untuk scan kartu anggota (atau cari nama/nomor).
  - Langsung menampilkan status kelayakan (Aktif / Suspend / Tunggakan), kuota pinjam tersisa, dan daftar pinjaman aktif.
- **Panel Kanan (Keranjang Scan & Checkout)**:
  - Input auto-focus barcode koleksi. Setiap scan langsung divalidasi via API dan masuk ke tabel keranjang lokal (tanpa `$_SESSION`).
  - Pada mode **Pengembalian**, item yang terlambat/bermasalah langsung ditandai badge `Danger` dengan kalkulasi denda otomatis di panel yang sama.
  - Tombol **Simpan & Cetak Struk** menjalankan 1 transaksi atomik.

### C. Halaman Pengkatalogan (MARC Editor Terstruktur)

- **Split View / Tabs**:
  - Tab **Form Terstruktur** (Judul, Pengarang, Penerbit, Subjek, DDC dengan auto-suggest tajuk kendali) untuk input cepat.
  - Tab **Raw MARC Tag Editor** untuk pustakawan ahli yang perlu mengedit tag/subruas spesifik.
  - Tab **Eksemplar & Konten Digital** untuk melihat daftar barcode terkait, upload cover, dan file digital dalam satu tempat.
- **Status Badge & Publish Bar**: Indikator status jelas (`AKUISISI_DRAFT` → `KATALOGISASI` → `SIAP_LAYAN`) beserta tombol _Publish & Sync OPAC_.

### D. Halaman Tabel Data (Koleksi, Anggota, Laporan)

- Menggunakan **TanStack Table** dengan _server-side pagination_, _sorting_, dan _multi-filter_ yang tersinkronisasi ke URL query params.
- **Batch Action Toolbar**: Saat beberapa baris dicentang, muncul floating action bar (Cetak Label, Pindah ke Karantina, Export MARC/Excel) tanpa perlu reload halaman.
