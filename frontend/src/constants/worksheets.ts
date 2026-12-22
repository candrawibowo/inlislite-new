export interface WorksheetOption {
  readonly id: number
  readonly label: string
  readonly shortLabel: string
  readonly isSerial: boolean
}

export const WORKSHEET_OPTIONS = [
  { id: 1, label: 'Monograf (Buku, dll)', shortLabel: 'Monograf', isSerial: false },
  { id: 2, label: 'Terbitan Berkala (Surat kabar, Majalah, dll)', shortLabel: 'Terbitan Berkala', isSerial: true },
  { id: 3, label: 'Laporan Magang (Karya Akademik)', shortLabel: 'Laporan Magang', isSerial: false },
  { id: 4, label: 'Skripsi (Karya Akademik S1)', shortLabel: 'Skripsi', isSerial: false },
  { id: 5, label: 'Tesis (Karya Akademik S2)', shortLabel: 'Tesis', isSerial: false },
  { id: 6, label: 'Disertasi (Karya Akademik S3)', shortLabel: 'Disertasi', isSerial: false },
] as const satisfies readonly WorksheetOption[]

export const DEFAULT_WORKSHEET_LABEL: string = WORKSHEET_OPTIONS[0].label

export function resolveWorksheetOption(value: string | number | null | undefined): WorksheetOption {
  if (typeof value === 'number') {
    const byId = WORKSHEET_OPTIONS.find((item) => item.id === value)
    return byId ?? WORKSHEET_OPTIONS[0]
  }

  const normalized = String(value ?? '').trim().toLowerCase()
  if (!normalized) {
    return WORKSHEET_OPTIONS[0]
  }

  const numericId = Number(normalized)
  if (Number.isInteger(numericId) && numericId > 0) {
    const byId = WORKSHEET_OPTIONS.find((item) => item.id === numericId)
    if (byId) return byId
  }

  const exact = WORKSHEET_OPTIONS.find(
    (item) => item.label.toLowerCase() === normalized || item.shortLabel.toLowerCase() === normalized,
  )
  if (exact) return exact

  if (normalized.includes('terbitan berkala') || normalized.includes('terbitan berseri') || normalized.includes('serial')) {
    return WORKSHEET_OPTIONS[1]
  }
  if (normalized.includes('laporan magang')) {
    return WORKSHEET_OPTIONS[2]
  }
  if (normalized.includes('skripsi')) {
    return WORKSHEET_OPTIONS[3]
  }
  if (normalized.includes('tesis')) {
    return WORKSHEET_OPTIONS[4]
  }
  if (normalized.includes('disertasi')) {
    return WORKSHEET_OPTIONS[5]
  }

  return WORKSHEET_OPTIONS[0]
}

export function isSerialWorksheet(value: string | number | null | undefined): boolean {
  return resolveWorksheetOption(value).isSerial
}
