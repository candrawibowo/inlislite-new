export interface CompressionResult {
  file: File
  originalSize: number
  finalSize: number
  compressed: boolean
  savedPercent: number
  reason?: 'already-optimal' | 'unsupported' | 'encrypted-or-error'
}

export type UploadPurpose = 'digital' | 'cover' | 'photo'

const IMAGE_PRESETS: Record<'cover' | 'photo', { maxDimension: number; quality: number }> = {
  cover: { maxDimension: 1400, quality: 0.84 },
  photo: { maxDimension: 800, quality: 0.84 },
}

function unchangedResult(
  file: File,
  reason: CompressionResult['reason'] = 'already-optimal',
): CompressionResult {
  return {
    file,
    originalSize: file.size,
    finalSize: file.size,
    compressed: false,
    savedPercent: 0,
    reason,
  }
}

function computeSavedPercent(originalSize: number, finalSize: number): number {
  if (originalSize <= 0 || finalSize >= originalSize) return 0
  return Math.round(((originalSize - finalSize) / originalSize) * 100)
}

function replaceExtension(filename: string, newExt: string): string {
  const dotIdx = filename.lastIndexOf('.')
  const base = dotIdx > 0 ? filename.slice(0, dotIdx) : filename
  return `${base}.${newExt}`
}

function canvasToBlob(canvas: HTMLCanvasElement, mime: string, quality: number): Promise<Blob | null> {
  return new Promise((resolve) => {
    canvas.toBlob((blob) => resolve(blob), mime, quality)
  })
}

async function compressImageFile(file: File, preset: { maxDimension: number; quality: number }): Promise<CompressionResult> {
  if (typeof window === 'undefined' || !file.type.startsWith('image/')) {
    return unchangedResult(file, 'unsupported')
  }

  let bitmap: ImageBitmap | null = null
  try {
    bitmap = await createImageBitmap(file)
    const maxSide = Math.max(bitmap.width, bitmap.height)
    const scale = maxSide > preset.maxDimension ? preset.maxDimension / maxSide : 1
    const targetW = Math.max(1, Math.round(bitmap.width * scale))
    const targetH = Math.max(1, Math.round(bitmap.height * scale))

    const canvas = document.createElement('canvas')
    canvas.width = targetW
    canvas.height = targetH
    const ctx = canvas.getContext('2d')
    if (!ctx) return unchangedResult(file, 'encrypted-or-error')

    ctx.drawImage(bitmap, 0, 0, targetW, targetH)
    const blob = await canvasToBlob(canvas, 'image/webp', preset.quality)
    if (!blob || blob.size === 0 || blob.size >= file.size) {
      return unchangedResult(file, 'already-optimal')
    }

    const compressedFile = new File([blob], replaceExtension(file.name, 'webp'), {
      type: 'image/webp',
      lastModified: file.lastModified,
    })

    return {
      file: compressedFile,
      originalSize: file.size,
      finalSize: compressedFile.size,
      compressed: true,
      savedPercent: computeSavedPercent(file.size, compressedFile.size),
    }
  } catch {
    return unchangedResult(file, 'encrypted-or-error')
  } finally {
    bitmap?.close()
  }
}

/**
 * Lossless structural PDF compression using pdf-lib object streams.
 * Preserves selectable text, vectors, links, and full image visibility/resolution.
 */
async function compressPdfFile(file: File): Promise<CompressionResult> {
  try {
    const buffer = await file.arrayBuffer()
    const { PDFDocument } = await import('pdf-lib')
    const pdfDoc = await PDFDocument.load(buffer, {
      ignoreEncryption: false,
      updateMetadata: false,
    })

    const compressedBytes = await pdfDoc.save({
      useObjectStreams: true,
      addDefaultPage: false,
    })

    if (!compressedBytes || compressedBytes.byteLength === 0 || compressedBytes.byteLength >= file.size) {
      return unchangedResult(file, 'already-optimal')
    }

    const normalizedBytes = new Uint8Array(compressedBytes.byteLength)
    normalizedBytes.set(compressedBytes)

    const compressedFile = new File([normalizedBytes.buffer], file.name, {
      type: 'application/pdf',
      lastModified: file.lastModified,
    })

    return {
      file: compressedFile,
      originalSize: file.size,
      finalSize: compressedFile.size,
      compressed: true,
      savedPercent: computeSavedPercent(file.size, compressedFile.size),
    }
  } catch {
    // Keep original file untouched if encrypted, signed, or unsupported PDF structure
    return unchangedResult(file, 'encrypted-or-error')
  }
}

export async function autoCompressUpload(file: File, purpose: UploadPurpose): Promise<CompressionResult> {
  if (purpose === 'cover' || purpose === 'photo') {
    return compressImageFile(file, IMAGE_PRESETS[purpose])
  }

  const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')
  if (isPdf) {
    return compressPdfFile(file)
  }

  return unchangedResult(file, 'unsupported')
}

export function formatFileSize(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`
}

export function formatCompressionSummary(result: CompressionResult): string {
  if (result.compressed) {
    return `Terkompresi aman: ${formatFileSize(result.originalSize)} → ${formatFileSize(result.finalSize)} (hemat ${result.savedPercent}%).`
  }
  if (result.reason === 'already-optimal') {
    return `File sudah optimal (${formatFileSize(result.originalSize)}), diunggah tanpa perubahan.`
  }
  return `Ukuran file: ${formatFileSize(result.originalSize)}.`
}
