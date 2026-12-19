/**
 * Return true when a digital file URL points to a real external/object-storage URL
 * (e.g. Supabase Storage) rather than an unmigrated relative `/storage/...` path.
 */
export function isAccessibleFileUrl(url: string | null | undefined): boolean {
  if (!url) return false
  const trimmed = url.trim()
  return trimmed.startsWith('https://') || trimmed.startsWith('http://')
}
