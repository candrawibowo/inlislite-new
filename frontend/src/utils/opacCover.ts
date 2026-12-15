import bookCoverThumb1 from '@/assets/book-cover-thumb.webp'
import bookCoverThumb2 from '@/assets/book-cover-thumb-2.webp'

const DEFAULT_COVERS = [bookCoverThumb1, bookCoverThumb2] as const

export function getOpacBookCover(id: number, coverUrl?: string | null): string {
  const trimmed = coverUrl?.trim()
  if (trimmed) {
    return trimmed
  }
  return DEFAULT_COVERS[Math.abs(id) % DEFAULT_COVERS.length]
}
