<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengingat Pengembalian Koleksi — Perpustakaan PPKS</title>
    <style>
        @media only screen and (max-width: 600px) {
            .email-container {
                width: 100% !important;
                border-radius: 0 !important;
            }
            .email-padding {
                padding: 20px 16px !important;
            }
            .books-table th,
            .books-table td {
                padding: 8px 6px !important;
                font-size: 12px !important;
            }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f6f4; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1f2937; -webkit-font-smoothing: antialiased;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f3f6f4; padding: 24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" class="email-container" width="640" cellspacing="0" cellpadding="0" border="0" style="max-width: 640px; width: 100%; background-color: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #dce6df; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);">
                    <!-- Header -->
                    <tr>
                        <td style="background-color: #008037; padding: 24px 28px; color: #ffffff;">
                            <p style="margin: 0; font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #bbf7d0;">
                                Pengingat Sirkulasi Perpustakaan
                            </p>
                            <h1 style="margin: 6px 0 2px 0; font-size: 20px; line-height: 1.3; font-weight: 700; color: #ffffff;">
                                Perpustakaan Pusat Penelitian Kelapa Sawit
                            </h1>
                            <p style="margin: 0; font-size: 13px; color: #dcfce7;">
                                IOPRI Library
                            </p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td class="email-padding" style="padding: 28px;">
                            <!-- Status Alert Banner -->
                            @if ($reminderType === 'overdue')
                                <div style="margin-bottom: 20px; padding: 12px 16px; border-radius: 8px; background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 13px; line-height: 1.5;">
                                    <strong>Pemberitahuan Keterlambatan:</strong> Terdapat koleksi pinjaman yang telah melewati tanggal jatuh tempo pengembalian.
                                </div>
                            @else
                                <div style="margin-bottom: 20px; padding: 12px 16px; border-radius: 8px; background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 13px; line-height: 1.5;">
                                    <strong>Pengingat Jatuh Tempo:</strong> Masa peminjaman koleksi Anda akan segera berakhir. Mohon perhatikan jadwal pengembalian di bawah ini.
                                </div>
                            @endif

                            <p style="margin: 0 0 8px 0; font-size: 15px; font-weight: 600; color: #111827;">
                                Yth. {{ $memberName }},
                            </p>
                            <p style="margin: 0 0 16px 0; font-size: 13px; color: #4b5563;">
                                Nomor Anggota: <strong style="color: #111827;">{{ $memberNo }}</strong>
                            </p>

                            @if ($reminderType === 'overdue')
                                <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
                                    Dengan hormat, kami informasikan bahwa koleksi perpustakaan berikut ini telah melewati batas waktu pengembalian. Kami mohon kesediaan Anda untuk segera mengembalikan koleksi tersebut ke Perpustakaan PPKS agar dapat dimanfaatkan kembali oleh pemustaka lainnya.
                                </p>
                            @else
                                <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #374151;">
                                    Dengan hormat, kami mengingatkan bahwa koleksi perpustakaan yang Anda pinjam di bawah ini akan segera mencapai tanggal jatuh tempo pengembalian. Mohon untuk mengembalikan atau melakukan perpanjangan tepat waktu.
                                </p>
                            @endif

                            <!-- Table of Borrowed Books -->
                            <table role="presentation" class="books-table" width="100%" cellspacing="0" cellpadding="0" border="0" style="width: 100%; border-collapse: collapse; margin-bottom: 22px; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;">
                                <thead>
                                    <tr style="background-color: #f0fdf4; border-bottom: 2px solid #008037;">
                                        <th align="left" style="padding: 10px 10px; font-size: 12px; font-weight: 700; color: #065f46; border-bottom: 1px solid #d1fae5;">No</th>
                                        <th align="left" style="padding: 10px 10px; font-size: 12px; font-weight: 700; color: #065f46; border-bottom: 1px solid #d1fae5;">Judul Koleksi</th>
                                        <th align="left" style="padding: 10px 10px; font-size: 12px; font-weight: 700; color: #065f46; border-bottom: 1px solid #d1fae5;">Barcode</th>
                                        <th align="left" style="padding: 10px 10px; font-size: 12px; font-weight: 700; color: #065f46; border-bottom: 1px solid #d1fae5;">Tgl Pinjam</th>
                                        <th align="left" style="padding: 10px 10px; font-size: 12px; font-weight: 700; color: #065f46; border-bottom: 1px solid #d1fae5;">Jatuh Tempo</th>
                                        <th align="left" style="padding: 10px 10px; font-size: 12px; font-weight: 700; color: #065f46; border-bottom: 1px solid #d1fae5;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $index => $item)
                                        <tr style="background-color: {{ $index % 2 === 1 ? '#f9fafb' : '#ffffff' }};">
                                            <td style="padding: 10px 10px; font-size: 13px; color: #4b5563; border-bottom: 1px solid #e5e7eb; vertical-align: top;">
                                                {{ $index + 1 }}
                                            </td>
                                            <td style="padding: 10px 10px; font-size: 13px; font-weight: 600; color: #111827; border-bottom: 1px solid #e5e7eb; vertical-align: top;">
                                                {{ $item['title'] }}
                                            </td>
                                            <td style="padding: 10px 10px; font-size: 12px; font-family: monospace; color: #374151; border-bottom: 1px solid #e5e7eb; vertical-align: top; white-space: nowrap;">
                                                {{ $item['barcode'] }}
                                            </td>
                                            <td style="padding: 10px 10px; font-size: 12px; color: #4b5563; border-bottom: 1px solid #e5e7eb; vertical-align: top; white-space: nowrap;">
                                                {{ $item['loan_date'] ?? '-' }}
                                            </td>
                                            <td style="padding: 10px 10px; font-size: 12px; font-weight: 600; color: #111827; border-bottom: 1px solid #e5e7eb; vertical-align: top; white-space: nowrap;">
                                                {{ $item['due_date'] ?? '-' }}
                                            </td>
                                            <td style="padding: 10px 10px; font-size: 12px; border-bottom: 1px solid #e5e7eb; vertical-align: top; white-space: nowrap;">
                                                @if (!empty($item['is_overdue']))
                                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; background-color: #fee2e2; color: #b91c1c; font-weight: 700;">
                                                        Terlambat {{ $item['days_remaining_or_late'] }} hari
                                                    </span>
                                                @elseif (($item['days_remaining_or_late'] ?? 0) === 0)
                                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; background-color: #fef3c7; color: #92400e; font-weight: 700;">
                                                        Jatuh tempo hari ini
                                                    </span>
                                                @else
                                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; background-color: #dcfce7; color: #166534; font-weight: 700;">
                                                        Sisa {{ $item['days_remaining_or_late'] }} hari
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <!-- Instruction & Fine Reminder -->
                            <div style="padding: 14px 16px; border-radius: 8px; background-color: #fffbeb; border: 1px solid #fde68a; margin-bottom: 20px;">
                                <p style="margin: 0 0 6px 0; font-size: 13px; font-weight: 700; color: #92400e;">
                                    Informasi Pengembalian &amp; Ketentuan Denda
                                </p>
                                <p style="margin: 0; font-size: 13px; line-height: 1.55; color: #78350f;">
                                    Keterlambatan pengembalian dikenakan denda sebesar <strong>Rp 1.000/hari keterlambatan</strong> untuk setiap koleksi. Silakan kunjungi meja sirkulasi Perpustakaan PPKS pada jam layanan atau hubungi petugas apabila Anda memerlukan perpanjangan masa pinjam.
                                </p>
                            </div>

                            <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #4b5563;">
                                Terima kasih atas perhatian dan kerja sama Anda.<br>
                                Salam hangat,<br>
                                <strong style="color: #008037;">Tim Layanan Sirkulasi — Perpustakaan PPKS (IOPRI Library)</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f9fafb; padding: 16px 28px; border-top: 1px solid #e5e7eb; text-align: center;">
                            <p style="margin: 0; font-size: 11px; line-height: 1.5; color: #6b7280;">
                                Email ini dikirim secara otomatis oleh Sistem Informasi Perpustakaan.<br>
                                Perpustakaan Pusat Penelitian Kelapa Sawit — IOPRI Library
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
