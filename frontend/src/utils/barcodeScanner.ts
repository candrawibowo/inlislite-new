export interface ScanDebouncer {
  /**
   * Returns true if the scanned code is non-empty and was not already
   * accepted within the configured debounce window; records it when accepted.
   */
  shouldAccept: (rawCode: string, now?: number) => boolean
  /**
   * Clears the previously recorded scan state.
   */
  reset: () => void
  /**
   * Returns the most recently accepted normalized scan and timestamp, if any.
   */
  getLastAccepted: () => { code: string; timestamp: number } | null
}

const CONTROL_CHARS_RE = /[\u0000-\u001F\u007F]/g
const MEMBER_PREFIX_RE = /^IOPRI-MEMBER:\s*/i
const EDGE_TRIM_RE = /^[* \t\r\n]+|[* \t\r\n]+$/g

/**
 * Normalizes raw input from handheld barcode or QR scanners by removing
 * stray control characters, stripping the `IOPRI-MEMBER:` prefix, and
 * trimming surrounding asterisks and whitespace.
 */
export function normalizeScannedCode(raw: string): string {
  if (!raw) {
    return ''
  }

  const cleaned = raw.replace(CONTROL_CHARS_RE, '').replace(EDGE_TRIM_RE, '')
  const withoutPrefix = cleaned.replace(MEMBER_PREFIX_RE, '')
  return withoutPrefix.replace(EDGE_TRIM_RE, '')
}

/**
 * Creates a debouncer that rejects duplicate scans of the same normalized
 * code occurring within `windowMs` milliseconds.
 */
export function createScanDebouncer(windowMs = 1200): ScanDebouncer {
  const safeWindowMs = Math.max(0, windowMs)
  let lastScan: { code: string; timestamp: number } | null = null

  function shouldAccept(rawCode: string, now = Date.now()): boolean {
    const normalized = normalizeScannedCode(rawCode)
    if (!normalized) {
      return false
    }

    if (
      lastScan &&
      lastScan.code === normalized &&
      now - lastScan.timestamp < safeWindowMs
    ) {
      return false
    }

    lastScan = { code: normalized, timestamp: now }
    return true
  }

  function reset(): void {
    lastScan = null
  }

  function getLastAccepted(): { code: string; timestamp: number } | null {
    return lastScan ? { ...lastScan } : null
  }

  return {
    shouldAccept,
    reset,
    getLastAccepted,
  }
}
