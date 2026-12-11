# Alur Proses Bisnis Backend: Existing (*As-Is*) vs Optimasi (*To-Be*)

Dokumen ini memetakan alur proses bisnis aktual pada `backend/modules/` INLISLite v3 dan rancangan optimasinya untuk arsitektur terpisah (Frontend SPA + REST API).

---

## 1. Akuisisi & Pengkatalogan (`akuisisi` & `pengkatalogan`)

### Masalah pada Alur Existing (*As-Is*)
- **Duplikasi titik masuk bibliografis**: Input bibliografis dapat dilakukan di `akuisisi` (`KoleksiController::actionBibliografisInput`) maupun di `pengkatalogan` (`KatalogController`), menyebabkan batas tanggung jawab antar-unit kurang tegas.
- **Proses massal berbasis reload**: Aksi checkbox (`CheckboxProcess` ke keranjang/karantina/cetak label) masih bergantung pada postback/reload halaman.

### Optimasi (*To-Be*)
- Menetapkan **Pipeline Status Koleksi** yang jelas: `USULAN` → `AKUISISI_DRAFT` → `KATALOGISASI` → `QC_SIAP_LAYAN` (atau `KARANTINA` / `ARSIP`).
- Pemisahan tugas: **Akuisisi** fokus pada pengadaan, penerimaan, nomor induk/barcode, dan kardeks; **Pengkatalogan** fokus pada metadata MARC, tajuk kendali (*authority control*), konten digital, serta publikasi ke indeks pencarian (Elasticsearch).

```mermaid
flowchart TD
    subgraph Existing ["As-Is (Existing)"]
        E1["Usulan / Import / Input Manual<br/>(akuisisi)"] --> E2["Input Bibliografis di Akuisisi<br/>ATAU di Pengkatalogan"]
        E2 --> E3["Edit MARC & Konten Digital<br/>(KatalogController)"]
        E3 --> E4["CheckboxProcess (Postback)<br/>Keranjang / Karantina / Label"]
    end

    subgraph Optimized ["To-Be (Optimized API-First)"]
        O1["Pengadaan / Usulan / Import Excel<br/>(Status: AKUISISI_DRAFT)"] --> O2["Generate Nomor Induk & Barcode<br/>(Kardeks / Jilid jika berkala)"]
        O2 --> O3["Antrean Pengkatalogan<br/>(Status: KATALOGISASI)"]
        O3 --> O4["Editor MARC Terpadu + Auto-Suggest<br/>Tajuk & Upload Konten Digital"]
        O4 --> O5["Validasi & Publish Otomatis<br/>(Status: SIAP_LAYAN + Sync Elasticsearch)"]
        O5 --> O6["Batch Print Label & Kartu<br/>(Tanpa Reload)"]
    end
```

---

## 2. Keanggotaan (`member`)

### Masalah pada Alur Existing (*As-Is*)
- Proses pendaftaran, binding data kependudukan (`BindPenduduk`), upload & crop foto (`UploadFotoAnggota` / `CropProfileImage`), hingga cetak kartu (`KartuAnggota`) terpecah dalam banyak aksi terpisah.

### Optimasi (*To-Be*)
- **Single-Screen / Stepper Registration**: Validasi NIK/kependudukan dilakukan secara *real-time* via API, crop foto dilakukan langsung di sisi client (Frontend) sebelum upload, dan kartu anggota (PDF/Digital QR) langsung tersedia begitu aktivasi selesai.
- **Otomatisasi Status**: Penjadwalan/pengecekan status `EXPIRED` dan `SUSPEND` berjalan otomatis di layer backend sehingga petugas tidak perlu memeriksa manual melalui menu terpisah.

```mermaid
flowchart TD
    M1["Input / Import Data Anggota<br/>(atau Review Pendaftaran Online)"] --> M2["Validasi NIK / Kependudukan via API"]
    M2 --> M3["Crop Foto di Frontend & Upload"]
    M3 --> M4{"Verifikasi & Aktivasi?"}
    M4 -->|Ya| M5["Status: AKTIF<br/>Generate Nomor & Kartu Anggota (PDF/QR)"]
    M4 -->|Belum Lengkap| M6["Status: PENDING"]
    M5 --> M7{"Monitoring Masa Berlaku & Pelanggaran"}
    M7 -->|Jatuh Tempo| M8["Notifikasi & Perpanjangan 1-Klik"]
    M7 -->|Ada Pelanggaran Aktif| M9["Auto-Suspend hingga Denda/Masa Selesai"]
```

---

## 3. Sirkulasi (`sirkulasi`)

Ini adalah modul paling kritis dan paling banyak mengalami perbaikan arsitektur.

### Masalah pada Alur Existing (*As-Is*)
1. **Ketergantungan `$_SESSION` (`Yii::$app->sirkulasi`)**: Daftar item scan disimpan di session server; rawan hilang saat timeout dan tidak kompatibel dengan REST API *stateless*.
2. **Logic bercampur jQuery DOM**: Controller menyisipkan JS (`$("#parent-warning-barcode").show()`) untuk menampilkan error validasi anggota/koleksi.
3. **Pengembalian & Pelanggaran Tidak Atomik**: Pada `PengembalianController::actionSimpan`, status koleksi diubah menjadi `Return` / `Tersedia` **sebelum** form pelanggaran diselesaikan (`actionSimpanPelanggaran`), dan loop penyimpanan tidak dibungkus transaksi DB yang konsisten.

### Optimasi (*To-Be*)
1. **Stateless Cart di Frontend + Atomic Checkout API**: Daftar barcode yang di-scan dikelola di state Frontend (TanStack Query/local state), lalu dikirim sekaligus (atau divalidasi per-scan via endpoint ringan) dan disimpan dalam **1 Database Transaction (`BEGIN ... COMMIT`)**.
2. **Unified Return + Violation Flow**: Saat scan pengembalian, API langsung mengembalikan kalkulasi keterlambatan/denda. Petugas menyelesaikan pengembalian dan pembayaran/catatan pelanggaran dalam **1 modal/panel yang sama** sebelum transaksi di-commit.

```mermaid
flowchart TD
    Start(["Mulai Sirkulasi (Scan-First UI)"]) --> Mode{"Pilih Transaksi"}

    %% PEMINJAMAN OPTIMIZED
    Mode -->|Peminjaman| P1["Scan Kartu Anggota / QR"]
    P1 --> P2["GET /circulation/members/{no}/eligibility<br/>(Cek Aktif, Kuota, Suspend, Denda)"]
    P2 -->|Tidak Memenuhi Syarat| P_Err["Tampilkan Alasan Spesifik<br/>(JSON Error terstruktur)"]
    P2 -->|Memenuhi Syarat| P3["Scan Barcode Koleksi (Multi-item di State Frontend)<br/>Validasi Ketersediaan Real-Time"]
    P3 --> P4["POST /circulation/loans<br/>(1 DB Transaction Atomik)"]
    P4 --> P5["Update Status Koleksi = DIPINJAM<br/>+ Cetak / Kirim Struk Digital"]

    %% PENGEMBALIAN OPTIMIZED
    Mode -->|Pengembalian| R1["Scan Barcode Koleksi"]
    R1 --> R2["POST /circulation/returns/preview<br/>(Hitung Keterlambatan & Estimasi Denda)"]
    R2 --> R3{"Ada Pelanggaran / Terlambat?"}
    R3 -->|Tidak| R4["POST /circulation/returns/commit<br/>(1 DB Transaction: Return + Tersedia)"]
    R3 -->|Ya| R5["Panel Konfirmasi Denda / Suspend<br/>(Bayar Denda / Catat Pelanggaran)"]
    R5 --> R6["POST /circulation/returns/commit<br/>(Atomik: Return + Pelanggaran + Tersedia)"]
    R4 & R6 --> R7["Cetak Bukti Pengembalian"]

    %% PERPANJANGAN & BOOKING
    Mode -->|Perpanjangan| E1["Scan Anggota/Koleksi -> Cek Aturan -> Commit Perpanjangan"]
    Mode -->|Booking OPAC| B1["Daftar Booking -> Verifikasi Fisik -> Konversi ke Peminjaman"]
```

---

## 4. Modul Pendukung Back Office

| Modul | Alur Existing | Optimasi yang Diterapkan |
| :--- | :--- | :--- |
| **`bacaditempat`** | Pencatatan terpisah (`KoleksiDibaca` & `PengembalianKoleksiBacaDitempat`) dengan postback form. | Antarmuka *quick-scan* 1 halaman (Mode Masuk / Mode Kembali) via API ringan tanpa reload. |
| **`loker`** | Master loker & transaksi pinjam/kembali kunci secara manual. | Tampilan *visual grid* status loker (Tersedia / Terisi / Rusak) dengan transaksi 1-klik saat scan kartu anggota. |
| **`deposit`** | Pencatatan transaksi serah simpan, surat, dan tanda terima kasih terpisah. | Alur terpadu: Penerimaan Deposit → Generate Nomor & Surat Terima Kasih otomatis dalam 1 workflow. |
| **`stockopname`** | Buat sesi → scan detail (`Stockopnamedetail`) → cek manual. | Dukungan scan berkecepatan tinggi (*batch sync*), indikator progres *real-time* (ditemukan vs belum ditemukan), dan laporan selisih otomatis. |
| **`laporan` & `survey`** | Generate laporan sinkron per halaman (berpotensi berat untuk data besar). | Filter terstandar + pagination server-side + ekspor asinkron (background job) untuk dataset besar (Excel/PDF). |
| **`setting`** | 15 sub-modul setting terpisah. | Konsolidasi menjadi halaman Pengaturan terstruktur dengan kategori tab & pencarian konfigurasi. |
