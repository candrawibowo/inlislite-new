export interface CriteriaFieldDef {
  key: string
  label: string
  optionSource?: string
  type?: 'select' | 'text' | 'range_number' | 'call_number'
}

export interface ReportFlagDef {
  key: string
  label: string
}

export interface DirectFieldDef {
  key: string
  label: string
  optionSource?: string
  placeholder?: string
  type: 'select' | 'text'
}

export interface SubReportDef {
  key: string
  label: string
  modes: Array<'frequency' | 'detail'>
  periodMode?: 'all' | 'harian_only' | 'single_date' | 'single_year' | 'none'
  hasRank?: boolean
  singleCriteria?: boolean
  hideDetailForCriteria?: string[]
  hasDirectKatalogerFilter?: boolean
  hasUserActionFilter?: boolean
  userActionLabels?: { create: string; update: string; delete: string }
  directFields?: DirectFieldDef[]
  criteria: CriteriaFieldDef[]
  flags?: ReportFlagDef[]
}

export interface ReportGroupDef {
  key: string
  label: string
  reports: SubReportDef[]
}

const COLLECTION_CRITERIA: CriteriaFieldDef[] = [
  { key: 'PublishLocation', label: 'Kota Terbit', optionSource: 'publish_locations', type: 'select' },
  { key: 'Publisher', label: 'Nama Penerbit', optionSource: 'publishers', type: 'select' },
  { key: 'PublishYear', label: 'Tahun Terbit', optionSource: 'publish_years', type: 'select' },
  { key: 'location_library', label: 'Lokasi Perpustakaan', optionSource: 'location_libraries', type: 'select' },
  { key: 'locations', label: 'Ruang Perpustakaan', optionSource: 'locations', type: 'select' },
  { key: 'collectionsources', label: 'Jenis Sumber Perolehan', optionSource: 'collectionsources', type: 'select' },
  { key: 'partners', label: 'Nama Sumber / Rekanan', optionSource: 'partners', type: 'select' },
  { key: 'currency', label: 'Mata Uang', optionSource: 'currency', type: 'select' },
  { key: 'harga', label: 'Harga (Rentang)', type: 'range_number' },
  { key: 'collectioncategorys', label: 'Kategori', optionSource: 'collectioncategorys', type: 'select' },
  { key: 'collectionrules', label: 'Jenis Akses', optionSource: 'collectionrules', type: 'select' },
  { key: 'worksheets', label: 'Jenis Bahan', optionSource: 'worksheets', type: 'select' },
  { key: 'collectionmedias', label: 'Bentuk Fisik / Media', optionSource: 'collectionmedias', type: 'select' },
  { key: 'Subject', label: 'Subjek', optionSource: 'subjects', type: 'select' },
  { key: 'no_klas', label: 'Nomor Klas DDC', type: 'range_number' },
  { key: 'no_panggil', label: 'Nomor Panggil', type: 'call_number' },
]

const MEMBER_CRITERIA: CriteriaFieldDef[] = [
  { key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' },
  { key: 'Status_Anggota', label: 'Status Anggota', optionSource: 'member_statuses', type: 'select' },
  { key: 'jenis_kelamin', label: 'Jenis Kelamin', optionSource: 'genders', type: 'select' },
  { key: 'Jenis_Anggota', label: 'Jenis Anggota', optionSource: 'member_types', type: 'select' },
  { key: 'Pekerjaan', label: 'Pekerjaan', optionSource: 'job_names', type: 'select' },
  { key: 'Pendidikan', label: 'Pendidikan', optionSource: 'education_levels', type: 'select' },
  { key: 'unit_kerja', label: 'Unit Kerja', optionSource: 'unit_kerja', type: 'select' },
  { key: 'jenis_identitas', label: 'Jenis Identitas', optionSource: 'identity_types', type: 'select' },
  { key: 'propinsi', label: 'Provinsi Sesuai Identitas', optionSource: 'provinces', type: 'select' },
  { key: 'kabupaten', label: 'Kabupaten/Kota Sesuai Identitas', optionSource: 'cities', type: 'select' },
  { key: 'propinsi2', label: 'Provinsi Tempat Tinggal', optionSource: 'provinces', type: 'select' },
  { key: 'kabupaten2', label: 'Kabupaten/Kota Tempat Tinggal', optionSource: 'cities', type: 'select' },
  { key: 'nama_institusi', label: 'Nama Institusi', optionSource: 'institutions', type: 'select' },
]

export const REPORT_GROUPS: ReportGroupDef[] = [
  {
    key: 'katalog',
    label: 'Katalog',
    reports: [
      {
        key: 'katalog_perkriteria',
        label: 'Laporan Katalog Per Kriteria',
        modes: ['frequency', 'detail'],
        singleCriteria: true,
        hideDetailForCriteria: ['bahan_pustaka', 'location'],
        criteria: [
          { key: 'bahan_pustaka', label: 'Bahan Pustaka', optionSource: 'worksheets', type: 'select' },
          { key: 'kataloger', label: 'Kataloger', optionSource: 'users', type: 'select' },
          { key: 'subjek', label: 'Subjek', optionSource: 'subjects', type: 'select' },
          { key: 'judul', label: 'Judul', type: 'text' },
          { key: 'location', label: 'Lokasi', optionSource: 'locations', type: 'select' },
          { key: 'no_klas', label: 'Klass DDC', optionSource: 'ddc_classes', type: 'select' },
        ],
      },
      {
        key: 'kinerja_user',
        label: 'Laporan Kinerja User',
        modes: ['frequency', 'detail'],
        hasDirectKatalogerFilter: true,
        hasUserActionFilter: true,
        userActionLabels: {
          create: 'Cantuman (katalog) Dibuat',
          update: 'Cantuman (katalog) Dimutakhirkan',
          delete: 'Cantuman (katalog) Dihapus',
        },
        criteria: [],
      },
    ],
  },
  {
    key: 'koleksi',
    label: 'Koleksi',
    reports: [
      { key: 'periodik', label: 'Koleksi Periodik', modes: ['frequency', 'detail'], criteria: COLLECTION_CRITERIA },
      { key: 'buku_induk', label: 'Koleksi Buku Induk', modes: ['detail'], criteria: COLLECTION_CRITERIA },
      { key: 'accession_list', label: 'Koleksi Accession List', modes: ['detail'], criteria: COLLECTION_CRITERIA },
      {
        key: 'ucapan_terimakasih',
        label: 'Ucapan Terima Kasih',
        modes: ['detail'],
        periodMode: 'single_date',
        directFields: [
          { key: 'partners', label: 'Nama Sumber Perolehan', optionSource: 'partners', type: 'select' },
          { key: 'collectionsources', label: 'Jenis Perolehan', optionSource: 'collectionsources', type: 'select' },
        ],
        criteria: [],
      },
      {
        key: 'usulan_koleksi',
        label: 'Usulan Koleksi',
        modes: ['frequency', 'detail'],
        criteria: [
          { key: 'AnggotaPengusul', label: 'Anggota Pengusul', type: 'text' },
          { key: 'Publisher', label: 'Nama Penerbit', optionSource: 'publishers', type: 'select' },
          { key: 'PublishYear', label: 'Tahun Terbit', optionSource: 'publish_years', type: 'select' },
        ],
      },
      {
        key: 'kinerja_user',
        label: 'Kinerja User (Koleksi)',
        modes: ['frequency', 'detail'],
        hasDirectKatalogerFilter: true,
        hasUserActionFilter: true,
        userActionLabels: {
          create: 'Cantuman Item Koleksi dibuat',
          update: 'Cantuman Item Koleksi dimutakhirkan',
          delete: 'Cantuman Item Koleksi dihapus',
        },
        criteria: [],
      },
    ],
  },
  {
    key: 'anggota',
    label: 'Anggota',
    reports: [
      { key: 'perpendaftaran', label: 'Anggota Per Pendaftaran', modes: ['frequency', 'detail'], criteria: MEMBER_CRITERIA },
      {
        key: 'perpanjangan',
        label: 'Anggota Per Perpanjangan',
        modes: ['frequency', 'detail'],
        criteria: [{ key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' }],
      },
      {
        key: 'raport_siswa',
        label: 'Raport Siswa',
        modes: ['frequency', 'detail'],
        criteria: [{ key: 'no_anggota', label: 'Nama / Nomor Siswa', optionSource: 'members', type: 'select' }],
      },
      {
        key: 'sumbangan',
        label: 'Sumbangan Anggota',
        modes: ['frequency', 'detail'],
        criteria: [
          { key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' },
          { key: 'Pendidikan', label: 'Pendidikan', optionSource: 'education_levels', type: 'select' },
          { key: 'unit_kerja', label: 'Unit Kerja', optionSource: 'unit_kerja', type: 'select' },
        ],
      },
      {
        key: 'bebas_pustaka',
        label: 'Anggota Bebas Pustaka',
        modes: ['frequency', 'detail'],
        criteria: [
          { key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' },
          { key: 'Pendidikan', label: 'Pendidikan', optionSource: 'education_levels', type: 'select' },
          { key: 'unit_kerja', label: 'Unit Kerja', optionSource: 'unit_kerja', type: 'select' },
        ],
      },
      {
        key: 'kinerja_user',
        label: 'Kinerja User (Anggota)',
        modes: ['frequency', 'detail'],
        hasDirectKatalogerFilter: true,
        hasUserActionFilter: true,
        userActionLabels: {
          create: 'Kriteria dibuat',
          update: 'Kriteria dimutakhirkan',
          delete: 'Kriteria dihapus',
        },
        criteria: [],
      },
    ],
  },
  {
    key: 'sirkulasi',
    label: 'Sirkulasi',
    reports: [
      {
        key: 'laporan_peminjaman',
        label: 'Laporan Peminjaman',
        modes: ['frequency', 'detail'],
        directFields: [{ key: 'petugas', label: 'Petugas Transaksi', optionSource: 'users', type: 'select' }],
        criteria: [...MEMBER_CRITERIA, ...COLLECTION_CRITERIA],
        flags: [
          { key: 'belum_kembali', label: 'Belum dikembalikan' },
          { key: 'sudah_kembali', label: 'Sudah dikembalikan' },
          { key: 'belum_tgl_jatuh', label: 'Belum melewati jatuh tempo' },
          { key: 'sudah_tgl_jatuh', label: 'Sudah melewati jatuh tempo' },
        ],
      },
      {
        key: 'perpanjangan_peminjaman',
        label: 'Perpanjangan Peminjaman',
        modes: ['frequency', 'detail'],
        criteria: [{ key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' }],
      },
      {
        key: 'sangsi_pelanggaran',
        label: 'Sanksi Pelanggaran Peminjaman',
        modes: ['frequency', 'detail'],
        criteria: [
          { key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' },
          { key: 'jenis_anggota', label: 'Jenis Anggota', optionSource: 'member_types', type: 'select' },
        ],
      },
      { key: 'koleksi_sering_dipinjam', label: 'Koleksi Sering Dipinjam', modes: ['frequency', 'detail'], hasRank: true, criteria: [] },
      { key: 'anggota_sering_meminjam', label: 'Anggota Sering Meminjam', modes: ['frequency', 'detail'], hasRank: true, criteria: [] },
      {
        key: 'kinerja_user_peminjaman',
        label: 'Kinerja User Peminjaman',
        modes: ['frequency', 'detail'],
        hasDirectKatalogerFilter: true,
        hasUserActionFilter: true,
        userActionLabels: {
          create: 'Cantuman Kriteria Dibuat',
          update: 'Cantuman Kriteria Koreksi',
          delete: 'Cantuman Kriteria Dihapus',
        },
        criteria: [],
      },
      {
        key: 'kinerja_user_pengembalian',
        label: 'Kinerja User Pengembalian',
        modes: ['frequency', 'detail'],
        hasDirectKatalogerFilter: true,
        hasUserActionFilter: true,
        userActionLabels: {
          create: 'Cantuman Kriteria Dibuat',
          update: 'Cantuman Kriteria Koreksi',
          delete: 'Cantuman Kriteria Dihapus',
        },
        criteria: [],
      },
      {
        key: 'pengembalian_terlambat',
        label: 'Pengembalian Terlambat',
        modes: ['frequency', 'detail'],
        directFields: [{ key: 'no_anggota', label: 'Anggota', optionSource: 'members', type: 'select' }],
        criteria: [],
      },
    ],
  },
  {
    key: 'buku_tamu',
    label: 'Buku Tamu',
    reports: [
      {
        key: 'kunjungan_periodik',
        label: 'Kunjungan Periodik',
        modes: ['frequency', 'detail'],
        criteria: [{ key: 'ruang_perpus', label: 'Ruang Perpustakaan', optionSource: 'locations', type: 'select' }],
        flags: [
          { key: 'anggota', label: 'Anggota' },
          { key: 'non_anggota', label: 'Non Anggota' },
        ],
      },
      {
        key: 'kunjungan_khusus_anggota',
        label: 'Kunjungan Khusus Anggota',
        modes: ['frequency', 'detail'],
        criteria: [
          { key: 'nomer_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' },
          { key: 'ruang_perpus', label: 'Ruang Perpustakaan', optionSource: 'locations', type: 'select' },
        ],
      },
      { key: 'anggota_sering_berkunjung', label: 'Anggota Sering Berkunjung', modes: ['frequency', 'detail'], hasRank: true, criteria: [] },
    ],
  },
  {
    key: 'loker',
    label: 'Loker',
    reports: [
      {
        key: 'laporan_periodik',
        label: 'Peminjaman Loker Periodik',
        modes: ['frequency', 'detail'],
        directFields: [{ key: 'petugas', label: 'Petugas Transaksi', optionSource: 'users', type: 'select' }],
        criteria: [{ key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' }],
        flags: [
          { key: 'belum_dikembalikan', label: 'Belum dikembalikan' },
          { key: 'sudah_dikembalikan', label: 'Sudah dikembalikan' },
        ],
      },
      {
        key: 'sangsi_pelanggaran_loker',
        label: 'Sanksi Pelanggaran Loker',
        modes: ['frequency', 'detail'],
        criteria: [{ key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' }],
      },
    ],
  },
  {
    key: 'baca_ditempat',
    label: 'Baca Ditempat',
    reports: [
      {
        key: 'berdasarkan_koleksi',
        label: 'Berdasarkan Koleksi',
        modes: ['frequency', 'detail'],
        criteria: COLLECTION_CRITERIA,
        flags: [
          { key: 'anggota', label: 'Anggota' },
          { key: 'non_anggota', label: 'Non Anggota' },
        ],
      },
      { key: 'koleksi_sering', label: 'Koleksi Sering Dibaca di Tempat', modes: ['frequency', 'detail'], hasRank: true, criteria: [] },
      { key: 'anggota_sering', label: 'Anggota Sering Baca Ditempat', modes: ['frequency', 'detail'], hasRank: true, criteria: [] },
      { key: 'non_anggota_sering', label: 'Non Anggota Sering Baca Ditempat', modes: ['frequency', 'detail'], hasRank: true, criteria: [] },
    ],
  },
  {
    key: 'opac',
    label: 'OPAC',
    reports: [
      {
        key: 'laporan_periodik',
        label: 'Pemanfaatan OPAC Periodik',
        modes: ['frequency', 'detail'],
        criteria: [
          { key: 'ip', label: 'IP Address', type: 'text' },
          { key: 'jenis_pencarian', label: 'Jenis Pencarian', optionSource: 'search_modes', type: 'select' },
          { key: 'keyword', label: 'Kata Kunci', type: 'text' },
        ],
      },
      { key: 'log_download', label: 'Log Download OPAC', modes: ['frequency', 'detail'], hasRank: true, criteria: [] },
    ],
  },
  {
    key: 'artikel',
    label: 'Artikel',
    reports: [
      { key: 'log_download', label: 'Log Download Artikel', modes: ['frequency', 'detail'], hasRank: true, criteria: [] },
    ],
  },
  {
    key: 'sms',
    label: 'SMS Gateway',
    reports: [
      {
        key: 'laporan_periodik',
        label: 'Pengiriman SMS Periodik',
        modes: ['frequency', 'detail'],
        criteria: [{ key: 'no_anggota', label: 'Nomor Anggota', optionSource: 'members', type: 'select' }],
      },
      {
        key: 'sms_terkirim',
        label: 'SMS Terkirim',
        modes: ['frequency', 'detail'],
        directFields: [{ key: 'no_anggota', label: 'Nama Anggota', optionSource: 'members', type: 'select' }],
        criteria: [],
      },
    ],
  },
  {
    key: 'deposit',
    label: 'Deposit',
    reports: [
      {
        key: 'per_group',
        label: 'Per Group',
        modes: ['frequency'],
        periodMode: 'none',
        directFields: [{ key: 'publisher', label: 'Nama Group / Penerbit', type: 'text', placeholder: 'Cari nama penerbit...' }],
        criteria: [],
      },
      {
        key: 'jenis_koleksi',
        label: 'Jenis Koleksi',
        modes: ['frequency'],
        periodMode: 'harian_only',
        directFields: [{ key: 'users', label: 'User', optionSource: 'users', type: 'select' }],
        criteria: [],
      },
      { key: 'wajib_serah', label: 'Wajib Serah', modes: ['frequency'], periodMode: 'harian_only', criteria: [] },
      {
        key: 'wajib_serah_detail',
        label: 'Wajib Serah Detail',
        modes: ['detail'],
        periodMode: 'harian_only',
        directFields: [{ key: 'users', label: 'User', optionSource: 'users', type: 'select' }],
        criteria: [],
      },
      { key: 'penerbit', label: 'Penerbit', modes: ['frequency'], periodMode: 'none', criteria: [] },
      {
        key: 'penerbit_wilayah',
        label: 'Penerbit Wilayah',
        modes: ['frequency'],
        periodMode: 'none',
        directFields: [{ key: 'publisher', label: 'Wilayah / Penerbit', type: 'text', placeholder: 'Cari wilayah atau penerbit...' }],
        criteria: [],
      },
      { key: 'terima_kasih', label: 'Ucapan Terima Kasih', modes: ['detail'], periodMode: 'harian_only', criteria: [] },
      {
        key: 'cardex',
        label: 'Cardex',
        modes: ['detail'],
        periodMode: 'harian_only',
        directFields: [{ key: 'catalogs', label: 'Judul Katalog', optionSource: 'catalogs', type: 'select' }],
        criteria: [],
      },
      { key: 'serial', label: 'Serial', modes: ['detail'], periodMode: 'single_year', criteria: [] },
      {
        key: 'aset',
        label: 'Aset',
        modes: ['detail'],
        periodMode: 'harian_only',
        directFields: [{ key: 'users', label: 'User', optionSource: 'users', type: 'select' }],
        criteria: [],
      },
    ],
  },
]
