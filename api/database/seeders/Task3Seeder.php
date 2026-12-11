<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class Task3Seeder extends Seeder
{
    public function run(): void
    {
        $extraSettings = [
            ['Group' => 'member', 'Key' => 'member_default_validity_months', 'Value' => '12', 'Label' => 'Masa Berlaku Keanggotaan Default (Bulan)'],
            ['Group' => 'member', 'Key' => 'member_default_quota', 'Value' => '3', 'Label' => 'Kuota Pinjam Default per Anggota'],
            ['Group' => 'deposit', 'Key' => 'deposit_letter_prefix', 'Value' => 'DEP', 'Label' => 'Prefix Nomor Surat Deposit'],
            ['Group' => 'deposit', 'Key' => 'deposit_thankyou_prefix', 'Value' => 'STK', 'Label' => 'Prefix Surat Tanda Terima Kasih'],
            ['Group' => 'loker', 'Key' => 'locker_max_hours', 'Value' => '8', 'Label' => 'Batas Maksimal Penitipan Loker (Jam)'],
            ['Group' => 'bacaditempat', 'Key' => 'read_default_location', 'Value' => 'Ruang Baca Umum', 'Label' => 'Lokasi Ruang Baca Default'],
            ['Group' => 'sms', 'Key' => 'sms_gateway_enabled', 'Value' => 'false', 'Label' => 'Aktifkan Notifikasi SMS/WhatsApp Jatuh Tempo'],
            ['Group' => 'sms', 'Key' => 'sms_reminder_days_before', 'Value' => '2', 'Label' => 'Kirim Pengingat H-N Sebelum Jatuh Tempo'],
            ['Group' => 'audio', 'Key' => 'audio_scan_beep', 'Value' => 'true', 'Label' => 'Aktifkan Suara Beep Saat Scan Barcode'],
            ['Group' => 'checkpoint', 'Key' => 'checkpoint_require_guestbook', 'Value' => 'true', 'Label' => 'Wajib Catat Buku Tamu di Pintu Masuk'],
        ];

        foreach ($extraSettings as $s) {
            AppSetting::updateOrCreate(
                ['Key' => $s['Key']],
                array_merge($s, ['UpdateDate' => now()])
            );
        }
    }
}
