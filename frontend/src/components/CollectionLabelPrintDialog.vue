<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import {
  AlignCenter,
  AlignLeft,
  AlignRight,
  Bold,
  Italic,
  Printer,
  RotateCcw,
  Underline,
  X,
} from 'lucide-vue-next'
import type { CollectionLabelPrintItem } from '@/services/adminMediaService'
import { encodeCode128B } from '@/utils/code128'

type CallNumberSource = 'catalog' | 'collection'
type PaperPresetKey = 'tj103' | 'tj107' | 'tj121' | 'a4' | 'roll50x30'
type LabelModel = 'barcode_title' | 'barcode_only' | 'call_number_only'
type LayoutDirection = 'vertical' | 'horizontal'
type TextAlign = 'left' | 'center' | 'right'
type FontFamilyKey = 'sans' | 'serif' | 'mono'

interface PaperPreset {
  key: PaperPresetKey
  label: string
  widthMm: number
  heightMm: number
  sheetWidthMm: number
  sheetHeightMm: number
  defaultColumns: number
  rowsPerSheet: number
  pageCssSize: string
  marginMm: number
}

const PAPER_PRESETS: Record<PaperPresetKey, PaperPreset> = {
  tj103: {
    key: 'tj103',
    label: 'Tom & Jerry No. 103 (32 × 64 mm)',
    widthMm: 64,
    heightMm: 32,
    sheetWidthMm: 204,
    sheetHeightMm: 142,
    defaultColumns: 3,
    rowsPerSheet: 4,
    pageCssSize: '210mm 148mm',
    marginMm: 3,
  },
  tj107: {
    key: 'tj107',
    label: 'Tom & Jerry No. 107 (18 × 50 mm)',
    widthMm: 50,
    heightMm: 18,
    sheetWidthMm: 162,
    sheetHeightMm: 210,
    defaultColumns: 3,
    rowsPerSheet: 10,
    pageCssSize: '165mm 215mm',
    marginMm: 2,
  },
  tj121: {
    key: 'tj121',
    label: 'Tom & Jerry No. 121 (38 × 75 mm)',
    widthMm: 75,
    heightMm: 38,
    sheetWidthMm: 160,
    sheetHeightMm: 205,
    defaultColumns: 2,
    rowsPerSheet: 5,
    pageCssSize: '165mm 210mm',
    marginMm: 3,
  },
  a4: {
    key: 'a4',
    label: 'Kertas A4 (Grid 3 × 8 Label)',
    widthMm: 64,
    heightMm: 34,
    sheetWidthMm: 210,
    sheetHeightMm: 297,
    defaultColumns: 3,
    rowsPerSheet: 8,
    pageCssSize: 'A4 portrait',
    marginMm: 6,
  },
  roll50x30: {
    key: 'roll50x30',
    label: 'Kertas Label Roll (50 × 30 mm)',
    widthMm: 50,
    heightMm: 30,
    sheetWidthMm: 50,
    sheetHeightMm: 30,
    defaultColumns: 1,
    rowsPerSheet: 1,
    pageCssSize: '50mm 30mm',
    marginMm: 1.5,
  },
}

const FONT_FAMILY_CSS: Record<FontFamilyKey, string> = {
  sans: 'ui-sans-serif, system-ui, -apple-system, sans-serif',
  serif: 'Georgia, Cambria, "Times New Roman", serif',
  mono: 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
}

const dialogRef = ref<HTMLDialogElement | null>(null)
const isOpen = ref(false)
const labels = ref<CollectionLabelPrintItem[]>([])
const isPrinting = ref(false)

const settings = reactive({
  callNumberSource: 'catalog' as CallNumberSource,
  paperPreset: 'tj103' as PaperPresetKey,
  model: 'barcode_title' as LabelModel,
  documentFormat: 'pdf',
  layoutDirection: 'vertical' as LayoutDirection,
  textAlign: 'center' as TextAlign,
  columns: 3,
  gapMm: 2,
  fontFamily: 'sans' as FontFamilyKey,
  fontBold: false,
  fontItalic: false,
  fontUnderline: false,
  titleFontSizePt: 7,
  callNumberFontSizePt: 7,
  barcodeFontSizePt: 7.5,
  barcodeHeightMm: 10,
  showCallNumber: true,
  showLibraryName: false,
  showBorder: true,
  previewZoom: 100,
})

function resetSettings() {
  settings.callNumberSource = 'catalog'
  settings.paperPreset = 'tj103'
  settings.model = 'barcode_title'
  settings.documentFormat = 'pdf'
  settings.layoutDirection = 'vertical'
  settings.textAlign = 'center'
  settings.columns = 3
  settings.gapMm = 2
  settings.fontFamily = 'sans'
  settings.fontBold = false
  settings.fontItalic = false
  settings.fontUnderline = false
  settings.titleFontSizePt = 7
  settings.callNumberFontSizePt = 7
  settings.barcodeFontSizePt = 7.5
  settings.barcodeHeightMm = 10
  settings.showCallNumber = true
  settings.showLibraryName = false
  settings.showBorder = true
  settings.previewZoom = 100
}

function handlePaperChange() {
  const preset = PAPER_PRESETS[settings.paperPreset]
  settings.columns = preset.defaultColumns
  if (settings.paperPreset === 'roll50x30') {
    settings.barcodeHeightMm = 9
    settings.gapMm = 0
  } else if (settings.paperPreset === 'tj107') {
    settings.barcodeHeightMm = 7
    settings.gapMm = 2
  } else if (settings.paperPreset === 'tj121') {
    settings.barcodeHeightMm = 12
    settings.gapMm = 2
  } else {
    settings.barcodeHeightMm = 10
    settings.gapMm = 2
  }
}

const currentPaper = computed(() => PAPER_PRESETS[settings.paperPreset])

const labelsPerSheet = computed(() => Math.max(1, settings.columns * currentPaper.value.rowsPerSheet))

const estimatedSheets = computed(() => Math.max(1, Math.ceil(labels.value.length / labelsPerSheet.value)))

const labelSheets = computed(() => {
  const size = labelsPerSheet.value
  const sheets: Array<typeof renderedLabels.value> = []
  for (let i = 0; i < renderedLabels.value.length; i += size) {
    sheets.push(renderedLabels.value.slice(i, i + size))
  }
  return sheets
})

const renderedLabels = computed(() =>
  labels.value.map((item) => {
    const callNumber =
      settings.callNumberSource === 'collection'
        ? item.collection_call_number || item.call_number || '-'
        : item.catalog_call_number || item.call_number || '-'
    const barcodeValue = item.barcode || item.no_induk || String(item.id)
    return {
      ...item,
      effectiveCallNumber: callNumber,
      barcodeValue,
      encoded: encodeCode128B(barcodeValue),
    }
  }),
)

const textStyle = computed(() => ({
  fontFamily: FONT_FAMILY_CSS[settings.fontFamily],
  fontWeight: settings.fontBold ? '700' : '400',
  fontStyle: settings.fontItalic ? 'italic' : 'normal',
  textDecoration: settings.fontUnderline ? 'underline' : 'none',
  textAlign: settings.textAlign,
}))

const labelBoxStyle = computed(() => ({
  width: `${currentPaper.value.widthMm}mm`,
  height: `${currentPaper.value.heightMm}mm`,
  border: settings.showBorder ? '0.3mm dashed #64748b' : '0.3mm solid transparent',
  boxSizing: 'border-box' as const,
}))

const gridStyle = computed(() => ({
  display: 'grid',
  gridTemplateColumns: `repeat(${settings.columns}, ${currentPaper.value.widthMm}mm)`,
  gap: `${settings.gapMm}mm`,
  justifyContent: settings.paperPreset === 'roll50x30' ? 'center' : 'start',
}))

function open(items: CollectionLabelPrintItem[]) {
  labels.value = items
  isOpen.value = true
  dialogRef.value?.showModal()
}

function close() {
  dialogRef.value?.close()
  isOpen.value = false
}

function injectPageStyle(cssSize: string, marginMm: number) {
  const styleId = 'iopri-label-page-style'
  let el = document.getElementById(styleId) as HTMLStyleElement | null
  if (!el) {
    el = document.createElement('style')
    el.id = styleId
    document.head.appendChild(el)
  }
  el.textContent = `@media print { @page { size: ${cssSize}; margin: ${marginMm}mm; } body > *:not(#iopri-label-print-root) { display: none !important; } #iopri-label-print-root { display: block !important; position: static !important; } }`
}

function removePageStyle() {
  document.getElementById('iopri-label-page-style')?.remove()
}

let activeAfterPrintHandler: (() => void) | null = null

function cleanupPrintArtifacts() {
  isPrinting.value = false
  removePageStyle()
  if (activeAfterPrintHandler) {
    window.removeEventListener('afterprint', activeAfterPrintHandler)
    activeAfterPrintHandler = null
  }
}

function triggerPrint() {
  cleanupPrintArtifacts()
  isPrinting.value = true
  injectPageStyle(currentPaper.value.pageCssSize, currentPaper.value.marginMm)

  activeAfterPrintHandler = () => {
    cleanupPrintArtifacts()
  }

  window.addEventListener('afterprint', activeAfterPrintHandler)
  requestAnimationFrame(() => {
    window.print()
  })
}

onBeforeUnmount(() => {
  cleanupPrintArtifacts()
})

defineExpose({ open, close })
</script>

<template>
  <dialog
    ref="dialogRef"
    aria-labelledby="label-print-dialog-title"
    class="m-auto h-[92vh] w-[96vw] max-w-6xl overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/60 print:hidden dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
    @close="isOpen = false"
  >
    <div class="flex h-full flex-col">
      <!-- Top Header -->
      <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-3.5 dark:border-slate-800 dark:bg-slate-900">
        <div>
          <h2 id="label-print-dialog-title" class="text-base font-bold text-slate-900 dark:text-white">
            Cetak Label Koleksi
          </h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">
            Atur ukuran kertas, model label, tipografi, dan layout sebelum menyimpan sebagai PDF.
          </p>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            @click="resetSettings"
          >
            <RotateCcw class="h-3.5 w-3.5" />
            Reset
          </button>
          <button
            type="button"
            :disabled="labels.length === 0"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#008037] px-4 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
            @click="triggerPrint"
          >
            <Printer class="h-3.5 w-3.5" />
            Generate / Cetak PDF
          </button>
          <button
            type="button"
            aria-label="Tutup dialog cetak label"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-400 dark:hover:bg-slate-800"
            @click="close"
          >
            <X class="h-4 w-4" />
          </button>
        </div>
      </div>

      <!-- Body: Controls + Live Preview -->
      <div class="flex min-h-0 flex-1 flex-col lg:flex-row">
        <!-- Left Controls Panel -->
        <aside class="w-full shrink-0 space-y-5 overflow-y-auto border-b border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60 lg:w-[340px] lg:border-b-0 lg:border-r">
          <!-- Section 1: Pengaturan Utama (INLISLite 3) -->
          <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-700/80 dark:bg-slate-800/50">
            <h3 class="border-b border-slate-100 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700 dark:text-emerald-300">
              Pengaturan Cetak
            </h3>

            <div>
              <span class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                Pilih sumber No. Panggil
              </span>
              <div class="flex items-center gap-4">
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-700 dark:text-slate-200">
                  <input
                    v-model="settings.callNumberSource"
                    type="radio"
                    value="catalog"
                    class="h-3.5 w-3.5 text-[#008037] focus:ring-[#008037]"
                  />
                  Katalog
                </label>
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-700 dark:text-slate-200">
                  <input
                    v-model="settings.callNumberSource"
                    type="radio"
                    value="collection"
                    class="h-3.5 w-3.5 text-[#008037] focus:ring-[#008037]"
                  />
                  Koleksi
                </label>
              </div>
            </div>

            <div>
              <label for="lbl_paper_size" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                Pilih ukuran kertas
              </label>
              <select
                id="lbl_paper_size"
                v-model="settings.paperPreset"
                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs outline-none focus:border-[#008037] dark:border-slate-600 dark:bg-slate-800"
                @change="handlePaperChange"
              >
                <option value="tj103">Tom &amp; Jerry No. 103 (32 × 64 mm)</option>
                <option value="tj107">Tom &amp; Jerry No. 107 (18 × 50 mm)</option>
                <option value="tj121">Tom &amp; Jerry No. 121 (38 × 75 mm)</option>
                <option value="a4">Kertas A4 (Grid 3 × 8 Label)</option>
                <option value="roll50x30">Kertas Label Roll (50 × 30 mm)</option>
              </select>
            </div>

            <div>
              <label for="lbl_model" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                Pilih model
              </label>
              <select
                id="lbl_model"
                v-model="settings.model"
                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs outline-none focus:border-[#008037] dark:border-slate-600 dark:bg-slate-800"
              >
                <option value="barcode_title">Barcode + Judul</option>
                <option value="barcode_only">Barcode Saja</option>
                <option value="call_number_only">Nomor Panggil Saja</option>
              </select>
            </div>

            <div>
              <label for="lbl_format" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                Pilih format dokumen
              </label>
              <select
                id="lbl_format"
                v-model="settings.documentFormat"
                class="h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs outline-none focus:border-[#008037] dark:border-slate-600 dark:bg-slate-800"
              >
                <option value="pdf">Portable Document Format (PDF)</option>
              </select>
            </div>
          </div>

          <!-- Section 2: Layout & Susunan -->
          <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-700/80 dark:bg-slate-800/50">
            <h3 class="border-b border-slate-100 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700 dark:text-emerald-300">
              Layout Preview
            </h3>

            <div>
              <span class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Susunan Isi</span>
              <div class="grid grid-cols-2 gap-1.5">
                <button
                  type="button"
                  class="rounded-lg border px-2 py-1.5 text-xs font-semibold transition-colors"
                  :class="settings.layoutDirection === 'vertical'
                    ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                  @click="settings.layoutDirection = 'vertical'"
                >
                  Vertikal
                </button>
                <button
                  type="button"
                  class="rounded-lg border px-2 py-1.5 text-xs font-semibold transition-colors"
                  :class="settings.layoutDirection === 'horizontal'
                    ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                  @click="settings.layoutDirection = 'horizontal'"
                >
                  Horizontal
                </button>
              </div>
            </div>

            <div>
              <span class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Perataan Teks</span>
              <div class="grid grid-cols-3 gap-1.5">
                <button
                  type="button"
                  aria-label="Rata kiri"
                  class="inline-flex items-center justify-center gap-1 rounded-lg border py-1.5 text-xs font-medium"
                  :class="settings.textAlign === 'left'
                    ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                  @click="settings.textAlign = 'left'"
                >
                  <AlignLeft class="h-3.5 w-3.5" /> Kiri
                </button>
                <button
                  type="button"
                  aria-label="Rata tengah"
                  class="inline-flex items-center justify-center gap-1 rounded-lg border py-1.5 text-xs font-medium"
                  :class="settings.textAlign === 'center'
                    ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                  @click="settings.textAlign = 'center'"
                >
                  <AlignCenter class="h-3.5 w-3.5" /> Tengah
                </button>
                <button
                  type="button"
                  aria-label="Rata kanan"
                  class="inline-flex items-center justify-center gap-1 rounded-lg border py-1.5 text-xs font-medium"
                  :class="settings.textAlign === 'right'
                    ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                  @click="settings.textAlign = 'right'"
                >
                  <AlignRight class="h-3.5 w-3.5" /> Kanan
                </button>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label for="lbl_cols" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                  Kolom / Baris
                </label>
                <select
                  id="lbl_cols"
                  v-model.number="settings.columns"
                  class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-slate-600 dark:bg-slate-800"
                >
                  <option :value="1">1 Kolom</option>
                  <option :value="2">2 Kolom</option>
                  <option :value="3">3 Kolom</option>
                  <option :value="4">4 Kolom</option>
                </select>
              </div>
              <div>
                <label for="lbl_gap" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                  Jarak ({{ settings.gapMm }} mm)
                </label>
                <input
                  id="lbl_gap"
                  v-model.number="settings.gapMm"
                  type="range"
                  min="0"
                  max="8"
                  step="0.5"
                  class="mt-1.5 w-full accent-[#008037]"
                />
              </div>
            </div>
          </div>

          <!-- Section 3: Jenis & Ukuran Huruf -->
          <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-700/80 dark:bg-slate-800/50">
            <h3 class="border-b border-slate-100 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700 dark:text-emerald-300">
              Huruf &amp; Ukuran
            </h3>

            <div>
              <label for="lbl_font_family" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">
                Jenis Huruf
              </label>
              <select
                id="lbl_font_family"
                v-model="settings.fontFamily"
                class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2 text-xs dark:border-slate-600 dark:bg-slate-800"
              >
                <option value="sans">Sans-serif (Modern)</option>
                <option value="serif">Serif (Klasik)</option>
                <option value="mono">Monospace (Teknis)</option>
              </select>
            </div>

            <div>
              <span class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-200">Gaya Huruf</span>
              <div class="grid grid-cols-3 gap-1.5">
                <button
                  type="button"
                  aria-label="Tebal (Bold)"
                  class="inline-flex items-center justify-center gap-1 rounded-lg border py-1.5 text-xs font-bold"
                  :class="settings.fontBold
                    ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                  @click="settings.fontBold = !settings.fontBold"
                >
                  <Bold class="h-3.5 w-3.5" /> Tebal
                </button>
                <button
                  type="button"
                  aria-label="Miring (Italic)"
                  class="inline-flex items-center justify-center gap-1 rounded-lg border py-1.5 text-xs italic"
                  :class="settings.fontItalic
                    ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                  @click="settings.fontItalic = !settings.fontItalic"
                >
                  <Italic class="h-3.5 w-3.5" /> Miring
                </button>
                <button
                  type="button"
                  aria-label="Garis Bawah (Underline)"
                  class="inline-flex items-center justify-center gap-1 rounded-lg border py-1.5 text-xs underline"
                  :class="settings.fontUnderline
                    ? 'border-[#008037] bg-[#E6F4EC] text-[#008037] dark:bg-blue-950/40 dark:text-emerald-300'
                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                  @click="settings.fontUnderline = !settings.fontUnderline"
                >
                  <Underline class="h-3.5 w-3.5" /> Bawah
                </button>
              </div>
            </div>

            <div class="space-y-2.5">
              <div v-if="settings.model === 'barcode_title'">
                <div class="flex justify-between text-[11px] font-medium text-slate-600 dark:text-slate-300">
                  <label for="lbl_title_size">Ukuran Font Judul</label>
                  <span class="font-mono font-semibold">{{ settings.titleFontSizePt }} pt</span>
                </div>
                <input id="lbl_title_size" v-model.number="settings.titleFontSizePt" type="range" min="5" max="13" step="0.5" class="w-full accent-[#008037]" />
              </div>

              <div v-if="settings.showCallNumber">
                <div class="flex justify-between text-[11px] font-medium text-slate-600 dark:text-slate-300">
                  <label for="lbl_call_size">Ukuran No. Panggil</label>
                  <span class="font-mono font-semibold">{{ settings.callNumberFontSizePt }} pt</span>
                </div>
                <input id="lbl_call_size" v-model.number="settings.callNumberFontSizePt" type="range" min="5" max="13" step="0.5" class="w-full accent-[#008037]" />
              </div>

              <div>
                <div class="flex justify-between text-[11px] font-medium text-slate-600 dark:text-slate-300">
                  <label for="lbl_bc_font">Ukuran Teks Barcode</label>
                  <span class="font-mono font-semibold">{{ settings.barcodeFontSizePt }} pt</span>
                </div>
                <input id="lbl_bc_font" v-model.number="settings.barcodeFontSizePt" type="range" min="5.5" max="13" step="0.5" class="w-full accent-[#008037]" />
              </div>

              <div>
                <div class="flex justify-between text-[11px] font-medium text-slate-600 dark:text-slate-300">
                  <label for="lbl_bc_height">Tinggi Barcode</label>
                  <span class="font-mono font-semibold">{{ settings.barcodeHeightMm }} mm</span>
                </div>
                <input id="lbl_bc_height" v-model.number="settings.barcodeHeightMm" type="range" min="6" max="18" step="0.5" class="w-full accent-[#008037]" />
              </div>
            </div>
          </div>

          <!-- Section 4: Elemen Tambahan -->
          <div class="space-y-2 rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-700/80 dark:bg-slate-800/50">
            <h3 class="border-b border-slate-100 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-[#005223] dark:border-slate-700 dark:text-emerald-300">
              Elemen Label
            </h3>
            <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-200">
              <input v-model="settings.showCallNumber" type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300 text-[#008037]" />
              Tampilkan No. Panggil
            </label>
            <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-200">
              <input v-model="settings.showLibraryName" type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300 text-[#008037]" />
              Tampilkan Nama Perpustakaan
            </label>
            <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-200">
              <input v-model="settings.showBorder" type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300 text-[#008037]" />
              Tampilkan Garis Bantu Potong
            </label>
          </div>
        </aside>

        <!-- Right Live Preview Area -->
        <section class="flex min-w-0 flex-1 flex-col overflow-hidden bg-slate-100 dark:bg-slate-950">
          <!-- Preview Toolbar -->
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-white/80 px-5 py-2.5 text-xs dark:border-slate-800 dark:bg-slate-900/70">
            <div class="flex flex-wrap items-center gap-2 text-slate-600 dark:text-slate-300">
              <span class="font-semibold text-slate-900 dark:text-white">{{ labels.length }} Label</span>
              <span>•</span>
              <span>{{ currentPaper.label }}</span>
              <span>•</span>
              <span>Estimasi {{ estimatedSheets }} lembar</span>
            </div>

            <div class="flex items-center gap-2">
              <label for="lbl_zoom" class="text-[11px] text-slate-500">Zoom Preview</label>
              <input id="lbl_zoom" v-model.number="settings.previewZoom" type="range" min="75" max="150" step="5" class="w-24 accent-[#008037]" />
              <span class="w-9 text-right font-mono text-[11px] font-semibold">{{ settings.previewZoom }}%</span>
            </div>
          </div>

          <!-- Printable Sheet Canvas -->
          <div class="flex-1 overflow-auto p-6">
            <div v-if="labels.length === 0" class="flex h-full items-center justify-center text-xs text-slate-500">
              Tidak ada koleksi terpilih untuk dicetak.
            </div>

            <div
              v-else
              class="mx-auto flex w-fit origin-top flex-col gap-6 transition-transform"
              :style="{ transform: `scale(${settings.previewZoom / 100})` }"
            >
              <div
                v-for="(sheet, sheetIdx) in labelSheets"
                :key="`prev-sheet-${sheetIdx}`"
                class="rounded-lg bg-white p-4 shadow-md"
              >
                <div class="mb-2 flex items-center justify-between border-b border-slate-100 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                  <span>Lembar {{ sheetIdx + 1 }} / {{ labelSheets.length }}</span>
                  <span>{{ sheet.length }} label</span>
                </div>
                <div :style="gridStyle">
                  <div
                    v-for="item in sheet"
                    :key="item.id"
                  class="flex overflow-hidden bg-white p-[1.8mm] text-black"
                  :class="settings.layoutDirection === 'horizontal' ? 'flex-row items-center gap-[1.5mm]' : 'flex-col justify-between'"
                  :style="[labelBoxStyle, textStyle]"
                >
                  <!-- Library Name (optional) -->
                  <p
                    v-if="settings.showLibraryName && settings.layoutDirection === 'vertical'"
                    class="truncate uppercase leading-none text-slate-700"
                    :style="{ fontSize: '5.5pt' }"
                  >
                    {{ item.library_name }}
                  </p>

                  <!-- Model: Barcode + Judul -->
                  <template v-if="settings.model === 'barcode_title'">
                    <div
                      class="min-w-0 leading-tight"
                      :class="settings.layoutDirection === 'horizontal' ? 'flex-1' : 'w-full'"
                    >
                      <p
                        v-if="settings.showLibraryName && settings.layoutDirection === 'horizontal'"
                        class="mb-[0.5mm] truncate uppercase leading-none text-slate-700"
                        :style="{ fontSize: '5pt' }"
                      >
                        {{ item.library_name }}
                      </p>
                      <p
                        class="line-clamp-2 break-words"
                        :style="{ fontSize: `${settings.titleFontSizePt}pt`, lineHeight: 1.18 }"
                      >
                        {{ item.title }}
                      </p>
                      <p
                        v-if="settings.showCallNumber"
                        class="mt-[0.6mm] truncate font-mono"
                        :style="{ fontSize: `${settings.callNumberFontSizePt}pt`, lineHeight: 1.1 }"
                      >
                        {{ item.effectiveCallNumber }}
                      </p>
                    </div>

                    <div
                      class="flex flex-col items-center justify-center"
                      :class="settings.layoutDirection === 'horizontal' ? 'w-[30mm] shrink-0' : 'w-full'"
                    >
                      <svg
                        :viewBox="`0 0 ${item.encoded.width} 40`"
                        preserveAspectRatio="none"
                        class="w-full"
                        :style="{ height: `${settings.barcodeHeightMm}mm`, maxWidth: '100%' }"
                        aria-hidden="true"
                      >
                        <rect
                          v-for="(bar, bIdx) in item.encoded.bars"
                          :key="bIdx"
                          :x="bar.x"
                          y="0"
                          :width="bar.w"
                          height="40"
                          fill="#000000"
                        />
                      </svg>
                      <p
                        class="mt-[0.5mm] w-full truncate font-mono leading-none tracking-wider"
                        :style="{ fontSize: `${settings.barcodeFontSizePt}pt` }"
                      >
                        {{ item.barcodeValue }}
                      </p>
                    </div>
                  </template>

                  <!-- Model: Nomor Panggil Saja -->
                  <template v-else-if="settings.model === 'call_number_only'">
                    <div class="flex min-w-0 flex-1 flex-col items-center justify-center leading-tight">
                      <template v-if="item.effectiveCallNumber && item.effectiveCallNumber !== '-'">
                        <p
                          v-for="(part, pIdx) in item.effectiveCallNumber.split(/\s+/).filter(Boolean)"
                          :key="`prev-cn-${pIdx}`"
                          class="w-full break-words font-mono"
                          :style="{
                            fontSize: `${Math.max(8, settings.callNumberFontSizePt + 2.5)}pt`,
                            lineHeight: 1.2,
                          }"
                        >
                          {{ part }}
                        </p>
                      </template>
                      <p
                        v-else
                        class="w-full font-mono text-slate-400"
                        :style="{ fontSize: `${Math.max(8, settings.callNumberFontSizePt + 1)}pt` }"
                      >
                        -
                      </p>
                    </div>
                  </template>

                  <!-- Model: Barcode Saja -->
                  <template v-else>
                    <div
                      v-if="settings.showCallNumber"
                      class="truncate font-mono leading-none"
                      :class="settings.layoutDirection === 'horizontal' ? 'w-[18mm] shrink-0' : 'w-full'"
                      :style="{ fontSize: `${settings.callNumberFontSizePt}pt` }"
                    >
                      {{ item.effectiveCallNumber }}
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col items-center justify-center">
                      <svg
                        :viewBox="`0 0 ${item.encoded.width} 40`"
                        preserveAspectRatio="none"
                        class="w-full"
                        :style="{ height: `${Math.min(18, settings.barcodeHeightMm + 3)}mm` }"
                        aria-hidden="true"
                      >
                        <rect
                          v-for="(bar, bIdx) in item.encoded.bars"
                          :key="bIdx"
                          :x="bar.x"
                          y="0"
                          :width="bar.w"
                          height="40"
                          fill="#000000"
                        />
                      </svg>
                      <p
                        class="mt-[0.8mm] w-full truncate font-mono leading-none tracking-widest"
                        :style="{ fontSize: `${settings.barcodeFontSizePt}pt` }"
                      >
                        {{ item.barcodeValue }}
                      </p>
                    </div>
                  </template>
                </div>
              </div>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  </dialog>

  <!-- Dedicated Print-Only Output (teleported to body for clean PDF pagination) -->
  <Teleport to="body">
    <div id="iopri-label-print-root" class="hidden bg-white text-black print:block">
      <div
        v-for="(sheet, sheetIdx) in labelSheets"
        :key="`print-sheet-${sheetIdx}`"
        :style="sheetIdx < labelSheets.length - 1 ? { pageBreakAfter: 'always', breakAfter: 'page' } : undefined"
      >
        <div :style="gridStyle">
          <div
            v-for="item in sheet"
            :key="`print-${item.id}`"
          class="flex break-inside-avoid overflow-hidden bg-white p-[1.8mm] text-black"
          :class="settings.layoutDirection === 'horizontal' ? 'flex-row items-center gap-[1.5mm]' : 'flex-col justify-between'"
          :style="[labelBoxStyle, textStyle]"
        >
          <p
            v-if="settings.showLibraryName && settings.layoutDirection === 'vertical'"
            class="truncate uppercase leading-none text-black"
            :style="{ fontSize: '5.5pt' }"
          >
            {{ item.library_name }}
          </p>

          <template v-if="settings.model === 'barcode_title'">
            <div
              class="min-w-0 leading-tight"
              :class="settings.layoutDirection === 'horizontal' ? 'flex-1' : 'w-full'"
            >
              <p
                v-if="settings.showLibraryName && settings.layoutDirection === 'horizontal'"
                class="mb-[0.5mm] truncate uppercase leading-none text-black"
                :style="{ fontSize: '5pt' }"
              >
                {{ item.library_name }}
              </p>
              <p
                class="line-clamp-2 break-words"
                :style="{ fontSize: `${settings.titleFontSizePt}pt`, lineHeight: 1.18 }"
              >
                {{ item.title }}
              </p>
              <p
                v-if="settings.showCallNumber"
                class="mt-[0.6mm] truncate font-mono"
                :style="{ fontSize: `${settings.callNumberFontSizePt}pt`, lineHeight: 1.1 }"
              >
                {{ item.effectiveCallNumber }}
              </p>
            </div>

            <div
              class="flex flex-col items-center justify-center"
              :class="settings.layoutDirection === 'horizontal' ? 'w-[30mm] shrink-0' : 'w-full'"
            >
              <svg
                :viewBox="`0 0 ${item.encoded.width} 40`"
                preserveAspectRatio="none"
                class="w-full"
                :style="{ height: `${settings.barcodeHeightMm}mm`, maxWidth: '100%' }"
                aria-hidden="true"
              >
                <rect
                  v-for="(bar, bIdx) in item.encoded.bars"
                  :key="bIdx"
                  :x="bar.x"
                  y="0"
                  :width="bar.w"
                  height="40"
                  fill="#000000"
                />
              </svg>
              <p
                class="mt-[0.5mm] w-full truncate font-mono leading-none tracking-wider"
                :style="{ fontSize: `${settings.barcodeFontSizePt}pt` }"
              >
                {{ item.barcodeValue }}
              </p>
            </div>
          </template>

          <!-- Model: Nomor Panggil Saja (Print Output) -->
          <template v-else-if="settings.model === 'call_number_only'">
            <div class="flex min-w-0 flex-1 flex-col items-center justify-center leading-tight">
              <template v-if="item.effectiveCallNumber && item.effectiveCallNumber !== '-'">
                <p
                  v-for="(part, pIdx) in item.effectiveCallNumber.split(/\s+/).filter(Boolean)"
                  :key="`print-cn-${pIdx}`"
                  class="w-full break-words font-mono"
                  :style="{
                    fontSize: `${Math.max(8, settings.callNumberFontSizePt + 2.5)}pt`,
                    lineHeight: 1.2,
                  }"
                >
                  {{ part }}
                </p>
              </template>
              <p
                v-else
                class="w-full font-mono text-slate-400"
                :style="{ fontSize: `${Math.max(8, settings.callNumberFontSizePt + 1)}pt` }"
              >
                -
              </p>
            </div>
          </template>

          <template v-else>
            <div
              v-if="settings.showCallNumber"
              class="truncate font-mono leading-none"
              :class="settings.layoutDirection === 'horizontal' ? 'w-[18mm] shrink-0' : 'w-full'"
              :style="{ fontSize: `${settings.callNumberFontSizePt}pt` }"
            >
              {{ item.effectiveCallNumber }}
            </div>
            <div class="flex min-w-0 flex-1 flex-col items-center justify-center">
              <svg
                :viewBox="`0 0 ${item.encoded.width} 40`"
                preserveAspectRatio="none"
                class="w-full"
                :style="{ height: `${Math.min(18, settings.barcodeHeightMm + 3)}mm` }"
                aria-hidden="true"
              >
                <rect
                  v-for="(bar, bIdx) in item.encoded.bars"
                  :key="bIdx"
                  :x="bar.x"
                  y="0"
                  :width="bar.w"
                  height="40"
                  fill="#000000"
                />
              </svg>
              <p
                class="mt-[0.8mm] w-full truncate font-mono leading-none tracking-widest"
                :style="{ fontSize: `${settings.barcodeFontSizePt}pt` }"
              >
                {{ item.barcodeValue }}
              </p>
            </div>
          </template>
        </div>
      </div>
      </div>
    </div>
  </Teleport>
</template>
