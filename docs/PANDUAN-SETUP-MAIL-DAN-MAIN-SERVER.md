# Panduan Setup Mail Server / SMTP & Main Server Kantor — Iopri Library (PPKS)

Dokumen ini disiapkan agar tim IT kantor dapat mengaktifkan pengiriman email (**Reset Password Back Office** & **Pengingat Pengembalian Buku**) serta menjalankan migrasi database pada **main server** secara cepat tanpa mengubah kode aplikasi.

---

## 1. Konfigurasi Email / SMTP (`api/.env`)

Secara default di lokal, `MAIL_MAILER=log` sehingga email hanya dicatat ke `api/storage/logs/laravel.log` dan tidak gagal/error.  
Saat sudah terhubung ke mail server kantor, ubah bagian berikut di `api/.env`:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=mail.domain-kantor.go.id
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=perpustakaan@domain-kantor.go.id
MAIL_PASSWORD=ISI_PASSWORD_APP_ATAU_SMTP
MAIL_FROM_ADDRESS="perpustakaan@domain-kantor.go.id"
MAIL_FROM_NAME="Iopri Library - PPKS"

# Pengingat otomatis H-2 sebelum jatuh tempo
LOAN_REMINDER_DAYS=2
```

### Pilihan Port Umum
- **TLS / STARTTLS**: `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls` (paling umum)
- **SSL / SMTPS**: `MAIL_PORT=465`, `MAIL_ENCRYPTION=ssl`
- **Mail Server Internal tanpa Auth**: kosongkan `MAIL_USERNAME` dan `MAIL_PASSWORD`

Setelah mengubah `.env`, bersihkan cache konfigurasi:
```bash
php artisan config:clear
php artisan config:cache
```

---

## 2. Uji Pengiriman Email

### A. Simulasi Pengingat Pengembalian (tanpa mengirim email)
```bash
php artisan loans:send-reminders --days=2 --dry-run
```

### B. Kirim Pengingat Pengembalian Aktif
```bash
php artisan loans:send-reminders --days=2
```

### C. Uji Kirim 1 Email Percobaan
```bash
php artisan tinker --execute="Illuminate\Support\Facades\Mail::raw('Tes SMTP Iopri Library PPKS berhasil.', fn(\$m) => \$m->to('email-anda@domain.com')->subject('Tes SMTP Iopri Library'));"
```

---

## 3. Penjadwalan Otomatis (Cron Job Server Linux)

Jadwal pengingat harian sudah terdaftar di `api/routes/console.php` setiap hari pukul **08:00 WIB**.  
Tambahkan **1 baris cron** berikut di main server (`crontab -e`):

```cron
* * * * * cd /path/to/inislite-new/api && php artisan schedule:run >> /dev/null 2>&1
```

---

## 4. Checklist Migrasi Database & Data Awal di Main Server

Jalankan secara berurutan saat deployment ke main server:
```bash
php artisan migrate --force
```

Pastikan migrasi berikut sudah berstatus `Ran`:
1. `2026_12_22_000001_add_binding_columns_to_collections_table` (kolom jilid koleksi)
2. `2026_12_22_000002_add_acquisition_catalog_perf_indexes` (indeks kinerja Akuisisi & Katalog)
3. `2026_12_23_000001_add_branch_code_for_medan_marihat` (pemisahan cabang `medan` / `marihat`)

Pastikan data master **3 Jenis Anggota** ikut tersinkron:
1. **Umum** (`MBR-UMUM`) — batas pinjam **3 hari**
2. **Mahasiswa/Pelajar** (`MBR-MHS`) — batas pinjam **3 hari**
3. **Staff/Karyawan Kantor PPKS** (`MBR-PPKS`) — batas pinjam **14 hari (2 minggu)**
