<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { AlertTriangle, BookCopy, Check, ChevronDown, Copy, Plus, Save, Search, Trash2, X } from 'lucide-vue-next'
import StatusBadge from '@/components/StatusBadge.vue'
import {
  DEFAULT_WORKSHEET_LABEL,
  WORKSHEET_OPTIONS,
  isSerialWorksheet,
  resolveWorksheetOption,
} from '@/constants/worksheets'
import { useToast } from '@/composables/useToast'
import { catalogService } from '@/services/catalogService'
import { ApiClientError } from '@/services/apiClient'
import type { MarcTag } from '@/types/api'

const props = defineProps<{
  isRda: boolean
}>()

const emit = defineEmits<{
  created: [message: string]
}>()

const router = useRouter()
const queryClient = useQueryClient()
const toast = useToast()

const feedback = ref<{ type: 'success' | 'error'; message: string } | null>(null)
const showPickTitleModal = ref(false)
const showCopyFromModal = ref(false)
const pickSearch = ref('')
const debouncedPickSearch = ref('')
const copyMode = ref<'internal' | 'marc'>('internal')
const copyMarcText = ref('')
const openBibliografis = ref(true)

const sectionOpen = reactive({
  judul: true,
  pengarang: true,
  penerbitan: true,
  deskripsiFisik: false,
  rda: true,
  catatan: false,
  atributMonograf: false,
  lokasiDaring: false,
})

let searchDebounceTimer: number | undefined
watch(pickSearch, (val) => {
  if (searchDebounceTimer) window.clearTimeout(searchDebounceTimer)
  searchDebounceTimer = window.setTimeout(() => {
    debouncedPickSearch.value = val.trim()
  }, 300)
})
onBeforeUnmount(() => {
  if (searchDebounceTimer) window.clearTimeout(searchDebounceTimer)
})

const kataSandangOptions = [
  { label: 'A', value: 'A ', chars: 2 },
  { label: 'Al-', value: 'Al-', chars: 3 },
  { label: 'An', value: 'An ', chars: 3 },
  { label: 'De', value: 'De ', chars: 3 },
  { label: 'Der', value: 'Der ', chars: 4 },
  { label: 'Die', value: 'Die ', chars: 4 },
  { label: 'El', value: 'El ', chars: 3 },
  { label: 'La', value: 'La ', chars: 3 },
  { label: 'Le', value: 'Le ', chars: 3 },
  { label: 'Les', value: 'Les ', chars: 4 },
  { label: 'Sang', value: 'Sang ', chars: 5 },
  { label: 'Si', value: 'Si ', chars: 3 },
  { label: 'The', value: 'The ', chars: 4 },
]

const mainAuthorTagOptions = [
  { value: '100', label: 'Nama Orang' },
  { value: '110', label: 'Nama Badan' },
  { value: '111', label: 'Nama Pertemuan' },
] as const

const additionalAuthorTagOptions = [
  { value: '700', label: 'Nama Orang' },
  { value: '710', label: 'Badan Korporasi' },
  { value: '711', label: 'Pertemuan' },
] as const

const personNameTypes = ['Nama Depan', 'Nama Belakang', 'Nama Keluarga'] as const
const corporateNameTypes = ['Nama Dibalik', 'Nama Yuridiksi', 'Nama Ditulis Langsung'] as const
const subjectTypeOptions = ['Tdk Ada Info Tambahan', 'Nama Depan', 'Nama Belakang', 'Nama Keluarga'] as const

const relatorTerms = [
  'Pengarang',
  'Penyunting',
  'Penerjemah',
  'Ilustrator',
  'Komposer',
  'Badan Penanggungjawab',
]

const contentTypes = ['teks', 'gambar diam', 'citra bergerak', 'kata lisan', 'program komputer', 'data kartografis']
const mediaTypes = ['tanpa perantara', 'komputer', 'video', 'audio', 'mikroform', 'terproyeksi']
const carrierTypes = ['volume', 'sumber daring', 'lembar', 'keping cakram video', 'keping cakram audio']

const languageOptions = [
  'Indonesia',
  'Inggris',
  'Arab',
  'Belanda',
  'Jawa',
  'Sunda',
  'Jepang',
  'Mandarin / Cina',
  'Jerman',
  'Prancis',
  'Spanyol',
  'Rusia',
  'Korea',
  'Melayu',
  'Lainnya / Tidak Diketahui',
]

const literaryFormOptions = [
  'Bukan Fiksi (Nonfiksi)',
  'Fiksi',
  'Drama',
  'Esai',
  'Novel',
  'Humor, Satir, dll',
  'Surat-surat',
  'Cerita Pendek',
  'Pidato',
  'Puisi',
  'Kombinasi',
  'Tidak Diketahui',
]

const targetAudienceOptions = [
  'Tidak Diketahui / Tidak Ditentukan',
  'Prasekolah (0-5 tahun)',
  'Anak-anak (6-8 tahun)',
  'Pra-remaja (9-13 tahun)',
  'Remaja (14-17 tahun)',
  'Dewasa',
  'Khusus',
  'Umum',
]

const baseNoteTypes = [
  { tag: '520', label: 'Abstrak / Anotasi' },
  { tag: '502', label: 'Catatan Disertasi' },
  { tag: '504', label: 'Catatan Bibliografi' },
  { tag: '505', label: 'Rincian Isi' },
  { tag: '500', label: 'Catatan Umum' },
]

const noteTypeOptions = computed(() =>
  props.isRda ? [...baseNoteTypes, { tag: '542', label: 'Informasi Hak Cipta' }] : baseNoteTypes,
)

interface AdditionalAuthorRow {
  tag: '700' | '710' | '711'
  name: string
  author_type: string
  relator_term: string
}

interface NoteRow {
  tag: string
  text: string
}

const form = reactive({
  worksheet_name: DEFAULT_WORKSHEET_LABEL,
  // Judul
  title: '',
  title_prefix: '',
  sub_title: '',
  responsibility_statement: '',
  // Tajuk Pengarang Utama / Kreator Utama
  author_tag: '100' as '100' | '110' | '111',
  author: '',
  author_type: 'Nama Depan',
  relator_term: 'Pengarang',
  // Penerbitan / Publikasi
  publish_location: 'Jakarta',
  publisher: '',
  publish_year: String(new Date().getFullYear()),
  current_frequency: '',
  edition: '',
  subject: '',
  subject_type: 'Tdk Ada Info Tambahan',
  dewey_no: '',
  call_number: '',
  isbn: '',
  // Deskripsi Fisik
  physical_pages: '',
  illustration_info: '',
  dimensions: '',
  accompanying_material: '',
  // Khusus RDA (336 / 337 / 338)
  content_type: 'teks',
  media_type: 'tanpa perantara',
  carrier_type: 'volume',
  // Atribut Monograf (008)
  language: 'Indonesia',
  literary_form: 'Bukan Fiksi (Nonfiksi)',
  target_audience: 'Tidak Diketahui / Tidak Ditentukan',
  is_opac: true,
})

const isSerial = computed(() => isSerialWorksheet(form.worksheet_name))

const formerTitles = ref<string[]>([''])
const formerFrequencies = ref<string[]>([''])
const onlineLocations = ref<string[]>([''])
const additionalAuthors = ref<AdditionalAuthorRow[]>([
  { tag: '700', name: '', author_type: 'Nama Depan', relator_term: 'Penyunting' },
])
const notesList = ref<NoteRow[]>([{ tag: '520', text: '' }])

function getNameTypesForTag(tag: string): readonly string[] {
  return tag === '100' || tag === '700' ? personNameTypes : corporateNameTypes
}

function handleMainAuthorTagChange(): void {
  const allowed = getNameTypesForTag(form.author_tag)
  if (!allowed.includes(form.author_type)) {
    form.author_type = allowed[0]
  }
}

function handleAdditionalAuthorTagChange(row: AdditionalAuthorRow): void {
  const allowed = getNameTypesForTag(row.tag)
  if (!allowed.includes(row.author_type)) {
    row.author_type = allowed[0]
  }
}

function addListRow(target: { value: string[] }): void {
  target.value.push('')
}

function removeListRow(target: { value: string[] }, index: number): void {
  if (target.value.length > 1) {
    target.value.splice(index, 1)
  }
}

function addAdditionalAuthor(): void {
  additionalAuthors.value.push({ tag: '700', name: '', author_type: 'Nama Depan', relator_term: 'Penyunting' })
}

function removeAdditionalAuthor(index: number): void {
  if (additionalAuthors.value.length > 1) {
    additionalAuthors.value.splice(index, 1)
  }
}

function removeNoteRow(index: number): void {
  if (notesList.value.length > 1) {
    notesList.value.splice(index, 1)
  }
}

type ValidatableField =
  | 'title'
  | 'sub_title'
  | 'responsibility_statement'
  | 'author'
  | 'publish_location'
  | 'publisher'
  | 'publish_year'
  | 'current_frequency'
  | 'edition'
  | 'subject'
  | 'dewey_no'
  | 'call_number'
  | 'isbn'
  | 'physical_pages'
  | 'illustration_info'
  | 'dimensions'
  | 'accompanying_material'

const fieldErrors = reactive<Partial<Record<ValidatableField, string>>>({})
const onlineLocationErrors = reactive<Record<number, string>>({})
const touchedFields = reactive<Partial<Record<ValidatableField, boolean>>>({})

const fieldSectionMap: Record<ValidatableField, keyof typeof sectionOpen> = {
  title: 'judul',
  sub_title: 'judul',
  responsibility_statement: 'judul',
  author: 'pengarang',
  publish_location: 'penerbitan',
  publisher: 'penerbitan',
  publish_year: 'penerbitan',
  current_frequency: 'penerbitan',
  edition: 'penerbitan',
  subject: 'penerbitan',
  dewey_no: 'penerbitan',
  call_number: 'penerbitan',
  isbn: 'penerbitan',
  physical_pages: 'deskripsiFisik',
  illustration_info: 'deskripsiFisik',
  dimensions: 'deskripsiFisik',
  accompanying_material: 'deskripsiFisik',
}

const maxLengths: Record<ValidatableField, { max: number; label: string; required?: boolean }> = {
  title: { max: 255, label: 'Judul Utama', required: true },
  sub_title: { max: 255, label: 'Anak Judul' },
  responsibility_statement: { max: 255, label: 'Penanggung Jawab' },
  author: { max: 255, label: 'Tajuk Pengarang Utama' },
  publish_location: { max: 150, label: 'Tempat Terbit', required: true },
  publisher: { max: 255, label: 'Penerbit', required: true },
  publish_year: { max: 20, label: 'Tahun Terbit', required: true },
  current_frequency: { max: 100, label: 'Frekuensi Saat Ini' },
  edition: { max: 100, label: 'Edisi' },
  subject: { max: 255, label: 'Subjek' },
  dewey_no: { max: 64, label: 'No. Klas UDC' },
  call_number: { max: 100, label: 'No. Panggil' },
  isbn: { max: 40, label: 'ISBN' },
  physical_pages: { max: 100, label: 'Jumlah Halaman' },
  illustration_info: { max: 100, label: 'Ket. Ilustrasi' },
  dimensions: { max: 100, label: 'Dimensi' },
  accompanying_material: { max: 100, label: 'Bahan Sertaan' },
}

function getFieldValidationMessage(field: ValidatableField): string | undefined {
  const raw = String(form[field] ?? '').trim()
  const rule = maxLengths[field]

  if (rule.required && !raw) {
    return `${rule.label} wajib diisi.`
  }

  if (raw.length > rule.max) {
    return `${rule.label} maksimal ${rule.max} karakter (saat ini ${raw.length}).`
  }

  if (!raw) return undefined

  if (field === 'publish_year') {
    if (!/^\d{4}$/.test(raw)) {
      return 'Tahun Terbit harus berupa 4 digit angka (contoh: 2025).'
    }
    const year = Number(raw)
    if (year < 1000 || year > 2100) {
      return 'Tahun Terbit harus berada di antara 1000 hingga 2100.'
    }
  }

  if (field === 'dewey_no' && !/^[0-9A-Za-z.\s/-]+$/.test(raw)) {
    return 'No. Klas UDC hanya boleh berisi angka, huruf, titik, garis miring, atau tanda hubung.'
  }

  if (field === 'isbn') {
    const normalized = raw.replace(/[-\s]/g, '')
    const isIsbn10 = /^\d{9}[\dXx]$/.test(normalized)
    const isIsbn13 = /^(978|979)\d{10}$/.test(normalized)
    if (!isIsbn10 && !isIsbn13) {
      return 'Format ISBN tidak valid. Gunakan 10 digit atau 13 digit (contoh: 978-602-1234-56-7).'
    }
  }

  return undefined
}

function validateField(field: ValidatableField, markTouched = true): boolean {
  if (markTouched) touchedFields[field] = true
  const msg = getFieldValidationMessage(field)
  if (msg) {
    fieldErrors[field] = msg
    return false
  }
  delete fieldErrors[field]
  return true
}

function handleFieldInput(field: ValidatableField): void {
  if (touchedFields[field] || fieldErrors[field]) {
    validateField(field, false)
  }
}

function validateOnlineLocation(index: number): boolean {
  const raw = String(onlineLocations.value[index] ?? '').trim()
  if (!raw) {
    delete onlineLocationErrors[index]
    return true
  }
  if (raw.length > 255) {
    onlineLocationErrors[index] = 'Lokasi Koleksi Daring maksimal 255 karakter.'
    return false
  }
  if (!/^https?:\/\/\S+$/i.test(raw)) {
    onlineLocationErrors[index] = 'Lokasi Koleksi Daring harus berupa URL valid yang diawali http:// atau https://.'
    return false
  }
  delete onlineLocationErrors[index]
  return true
}

function validateAll(): boolean {
  const fields = Object.keys(maxLengths) as ValidatableField[]
  let firstInvalid: ValidatableField | null = null

  for (const field of fields) {
    if (isSerial.value && ['edition', 'subject', 'dewey_no', 'call_number', 'isbn'].includes(field)) {
      delete fieldErrors[field]
      continue
    }
    if (!isSerial.value && field === 'current_frequency') {
      delete fieldErrors[field]
      continue
    }
    const ok = validateField(field, true)
    if (!ok) {
      sectionOpen[fieldSectionMap[field]] = true
      if (!firstInvalid) firstInvalid = field
    }
  }

  let onlineValid = true
  onlineLocations.value.forEach((_, idx) => {
    if (!validateOnlineLocation(idx)) {
      sectionOpen.lokasiDaring = true
      onlineValid = false
    }
  })

  if (firstInvalid) {
    openBibliografis.value = true
    nextTick(() => {
      const el = document.getElementById(`catalog-field-${firstInvalid}`)
      el?.focus()
      el?.scrollIntoView({ behavior: 'smooth', block: 'center' })
    })
    return false
  }

  return onlineValid
}

function inputClass(field: ValidatableField, extra = ''): string {
  const base = 'w-full rounded-lg border px-3 py-2 text-xs outline-none transition'
  const state = fieldErrors[field]
    ? 'border-amber-500 bg-amber-50/40 text-slate-900 focus:border-amber-600 focus:ring-1 focus:ring-amber-500/40 dark:border-amber-500/80 dark:bg-amber-950/20 dark:text-slate-100'
    : 'border-slate-300 bg-white focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950'
  return [base, state, extra].filter(Boolean).join(' ')
}

const errorCount = computed(() => Object.keys(fieldErrors).length + Object.keys(onlineLocationErrors).length)

const pickerQuery = useQuery({
  queryKey: computed(() => ['catalog-entry-picker', debouncedPickSearch.value]),
  queryFn: () =>
    catalogService.list({
      search: debouncedPickSearch.value || undefined,
      page: 1,
      compact: true,
    }),
  enabled: computed(() => showPickTitleModal.value || (showCopyFromModal.value && copyMode.value === 'internal')),
  staleTime: 30_000,
})

async function applyCatalogToForm(catalogId: number) {
  try {
    const res = await catalogService.get(catalogId)
    const c = res.data
    form.worksheet_name = resolveWorksheetOption(c.worksheet_name ?? c.worksheet_id).label
    form.title = c.title ?? ''
    form.author = c.author ?? ''
    form.publisher = c.publisher ?? ''
    form.publish_location = c.publish_location ?? ''
    form.publish_year = c.publish_year ?? ''
    form.isbn = c.isbn ?? ''
    form.subject = c.subject ?? ''
    form.dewey_no = c.dewey_no ?? ''
    form.call_number = c.call_number ?? ''
    showPickTitleModal.value = false
    showCopyFromModal.value = false
    validateField('title', false)
    validateField('publish_location', false)
    validateField('publisher', false)
    validateField('publish_year', false)
    feedback.value = { type: 'success', message: `Judul & metadata dari "${c.title}" berhasil disalin ke form.` }
    toast.info('Metadata disalin', `Data dari "${c.title}" diterapkan ke form.`)
  } catch (err) {
    const msg = err instanceof ApiClientError ? err.message : 'Gagal memuat metadata katalog.'
    feedback.value = { type: 'error', message: msg }
    toast.error('Gagal menyalin katalog', msg)
  }
}

function applyMarcTextToForm() {
  const lines = copyMarcText.value.split(/\r?\n/)
  for (const line of lines) {
    const clean = line.replace(/^=/, '').trim()
    const match = clean.match(/^(\d{3})\s+(.{0,2})\s*(.*)$/)
    if (!match) continue
    const tag = match[1]
    const plain = match[3].replace(/\$[a-z0-9]\s*/gi, ' ').replace(/\s+/g, ' ').trim()
    if (tag === '245' && plain) form.title = plain
    if (tag === '100' && plain) form.author = plain
    if (tag === '020' && plain) form.isbn = plain
    if (tag === '082' && plain) form.dewey_no = plain
    if (tag === '250' && plain) form.edition = plain
    if (tag === '650' && plain) form.subject = plain
    if ((tag === '260' || tag === '264') && plain) form.publisher = plain
    if (tag === '336' && plain) form.content_type = plain
    if (tag === '337' && plain) form.media_type = plain
    if (tag === '338' && plain) form.carrier_type = plain
  }
  showCopyFromModal.value = false
  validateField('title', false)
  feedback.value = { type: 'success', message: 'Tag MARC21 berhasil diterapkan ke form Entri Katalog.' }
  toast.info('Tag MARC21 diterapkan', 'Silakan periksa kembali isian sebelum menyimpan.')
}

function buildMarcTags(): MarcTag[] {
  const tags: MarcTag[] = []
  if (!isSerial.value && form.isbn.trim()) {
    tags.push({ tag: '020', ind1: ' ', ind2: ' ', value: `$a ${form.isbn.trim()}` })
  }
  if (!isSerial.value && form.dewey_no.trim()) {
    tags.push({ tag: '082', ind1: '0', ind2: '4', value: `$a ${form.dewey_no.trim()}` })
  }
  if (form.author.trim()) {
    const rel = props.isRda ? ` $e ${form.relator_term}` : ''
    tags.push({ tag: form.author_tag, ind1: '1', ind2: ' ', value: `$a ${form.author.trim()}${rel}` })
  }

  const selectedSandang = kataSandangOptions.find((item) => item.value === form.title_prefix)
  const ind2 = selectedSandang ? String(selectedSandang.chars) : '0'
  const sub = form.sub_title.trim() ? ` $b ${form.sub_title.trim()}` : ''
  const resp = form.responsibility_statement.trim() ? ` $c ${form.responsibility_statement.trim()}` : ''
  tags.push({ tag: '245', ind1: '1', ind2, value: `$a ${form.title.trim()}${sub}${resp}` })

  if (isSerial.value) {
    for (const prevTitle of formerTitles.value) {
      if (prevTitle.trim()) {
        tags.push({ tag: '247', ind1: '1', ind2: '0', value: `$a ${prevTitle.trim()}` })
      }
    }
  }

  if (!isSerial.value && form.edition.trim()) {
    tags.push({ tag: '250', ind1: ' ', ind2: ' ', value: `$a ${form.edition.trim()}` })
  }

  const pubTag = props.isRda ? '264' : '260'
  tags.push({
    tag: pubTag,
    ind1: ' ',
    ind2: props.isRda ? '1' : ' ',
    value: `$a ${form.publish_location.trim()} : $b ${form.publisher.trim()}, $c ${form.publish_year.trim()}.`,
  })

  if (isSerial.value) {
    if (form.current_frequency.trim()) {
      tags.push({ tag: '310', ind1: ' ', ind2: ' ', value: `$a ${form.current_frequency.trim()}` })
    }
    for (const prevFreq of formerFrequencies.value) {
      if (prevFreq.trim()) {
        tags.push({ tag: '321', ind1: ' ', ind2: ' ', value: `$a ${prevFreq.trim()}` })
      }
    }
  }

  if (form.physical_pages.trim() || form.illustration_info.trim() || form.dimensions.trim() || form.accompanying_material.trim()) {
    const parts = [
      form.physical_pages.trim() ? `$a ${form.physical_pages.trim()}` : '',
      form.illustration_info.trim() ? `$b ${form.illustration_info.trim()}` : '',
      form.dimensions.trim() ? `$c ${form.dimensions.trim()}` : '',
      form.accompanying_material.trim() ? `$e ${form.accompanying_material.trim()}` : '',
    ].filter(Boolean)
    tags.push({ tag: '300', ind1: ' ', ind2: ' ', value: parts.join(' ') })
  }

  if (props.isRda) {
    tags.push({ tag: '336', ind1: ' ', ind2: ' ', value: `$a ${form.content_type} $2 rdacontent` })
    tags.push({ tag: '337', ind1: ' ', ind2: ' ', value: `$a ${form.media_type} $2 rdamedia` })
    tags.push({ tag: '338', ind1: ' ', ind2: ' ', value: `$a ${form.carrier_type} $2 rdacarrier` })
  }

  for (const row of notesList.value) {
    if (row.text.trim()) {
      tags.push({ tag: row.tag, ind1: ' ', ind2: ' ', value: `$a ${row.text.trim()}` })
    }
  }

  if (!isSerial.value && form.subject.trim()) {
    tags.push({ tag: '650', ind1: ' ', ind2: '4', value: `$a ${form.subject.trim()}` })
  }

  for (const row of additionalAuthors.value) {
    if (row.name.trim()) {
      const relAdd = props.isRda ? ` $e ${row.relator_term}` : ''
      tags.push({ tag: row.tag, ind1: '1', ind2: ' ', value: `$a ${row.name.trim()}${relAdd}` })
    }
  }

  if (!isSerial.value) {
    tags.push({ tag: '041', ind1: ' ', ind2: ' ', value: `$a ${form.language}` })
    tags.push({
      tag: '008',
      ind1: ' ',
      ind2: ' ',
      value: `Bahasa: ${form.language} | Bentuk Karya Tulis: ${form.literary_form} | Kelompok Sasaran: ${form.target_audience}`,
    })
  }

  for (const url of onlineLocations.value) {
    if (url.trim()) {
      tags.push({ tag: '856', ind1: '4', ind2: '0', value: `$u ${url.trim()}` })
    }
  }

  return tags
}

function applyServerErrors(details?: Record<string, unknown>): void {
  if (!details) return
  for (const [key, val] of Object.entries(details)) {
    const message = Array.isArray(val) ? String(val[0] ?? '') : String(val ?? '')
    if (message && key in maxLengths) {
      fieldErrors[key as ValidatableField] = message
    }
  }
}

const createMutation = useMutation({
  mutationFn: () => {
    const filledAdditional = additionalAuthors.value.filter((row) => row.name.trim())
    const filledNotes = notesList.value.filter((row) => row.text.trim())
    const firstNoteTag = filledNotes[0]?.tag ?? notesList.value[0]?.tag ?? '520'
    const firstNoteLabel = noteTypeOptions.value.find((opt) => opt.tag === firstNoteTag)?.label ?? 'Catatan Umum'

    const worksheet = resolveWorksheetOption(form.worksheet_name)

    return catalogService.create({
      worksheet_id: worksheet.id,
      worksheet_name: worksheet.label,
      title: form.title.trim(),
      title_prefix: form.title_prefix || null,
      sub_title: form.sub_title.trim() || null,
      responsibility_statement: form.responsibility_statement.trim() || null,
      former_title: isSerial.value ? formerTitles.value.map((t) => t.trim()).filter(Boolean).join('; ') || null : null,
      author: form.author.trim() || null,
      author_type: form.author_type || null,
      additional_author: filledAdditional.map((row) => row.name.trim()).join('; ') || null,
      additional_author_type: filledAdditional[0]?.author_type ?? null,
      publisher: form.publisher.trim(),
      publish_location: form.publish_location.trim(),
      publish_year: form.publish_year.trim(),
      current_frequency: isSerial.value ? form.current_frequency.trim() || null : null,
      former_frequency: isSerial.value ? formerFrequencies.value.map((f) => f.trim()).filter(Boolean).join('; ') || null : null,
      physical_pages: form.physical_pages.trim() || null,
      illustration_info: form.illustration_info.trim() || null,
      dimensions: form.dimensions.trim() || null,
      accompanying_material: form.accompanying_material.trim() || null,
      isbn: !isSerial.value ? form.isbn.trim() || null : null,
      subject: !isSerial.value ? form.subject.trim() || null : null,
      subject_type: !isSerial.value ? form.subject_type : null,
      dewey_no: !isSerial.value ? form.dewey_no.trim() || null : null,
      call_number: !isSerial.value ? form.call_number.trim() || null : null,
      note_type: firstNoteLabel,
      notes: filledNotes.map((row) => row.text.trim()).join('\n') || null,
      online_location: onlineLocations.value.map((u) => u.trim()).filter(Boolean)[0] ?? null,
      is_opac: Boolean(form.is_opac),
      marc_tags: buildMarcTags(),
      copies_count: 0,
    })
  },
  onSuccess: (res) => {
    const msg = `Katalog ${props.isRda ? 'RDA' : 'AACR2'} (${res.data.bibid}) telah disimpan.`
    queryClient.invalidateQueries({ queryKey: ['catalogs'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
    toast.success('Data telah disimpan', msg)
    emit('created', msg)
    router.push({ name: 'catalogs', query: { tab: 'catalogs' } })
  },
  onError: (err) => {
    if (err instanceof ApiClientError) {
      applyServerErrors(err.details)
      feedback.value = { type: 'error', message: err.message }
      toast.error('Gagal menyimpan katalog', err.message)
      return
    }
    feedback.value = { type: 'error', message: 'Gagal menyimpan katalog.' }
    toast.error('Gagal menyimpan katalog', 'Terjadi kesalahan saat menghubungi server.')
  },
})

function submitForm(): void {
  feedback.value = null
  if (!validateAll()) {
    toast.warning('Periksa kembali input Anda', `Terdapat ${errorCount.value} isian yang perlu diperbaiki.`)
    return
  }
  createMutation.mutate()
}

function goFinish() {
  router.push({ name: 'catalogs', query: { tab: 'catalogs' } })
}
</script>

<template>
  <div class="space-y-4">
    <!-- Baris Tombol Aksi (Simpan, Salin Judul, Salin Katalog dari, Selesai) -->
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          :disabled="createMutation.isPending.value"
          class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
          @click="submitForm"
        >
          <Save class="h-3.5 w-3.5" />
          {{ createMutation.isPending.value ? 'Menyimpan...' : 'Simpan' }}
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="showPickTitleModal = true"
        >
          <BookCopy class="h-3.5 w-3.5 text-[#008037]" />
          Salin Judul
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          @click="showCopyFromModal = true"
        >
          <Copy class="h-3.5 w-3.5 text-[#008037]" />
          Salin Katalog dari
        </button>
        <button
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300"
          @click="goFinish"
        >
          Selesai
        </button>
      </div>

      <div class="flex items-center gap-3">
        <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
          <input v-model="form.is_opac" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#008037]" />
          Tampil di OPAC
        </label>
        <StatusBadge :variant="isRda ? 'primary' : 'neutral'" :label="isRda ? 'Mode RDA' : 'Mode AACR2'" />
      </div>
    </div>

    <div
      v-if="errorCount > 0"
      role="alert"
      class="flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-medium text-amber-900 dark:border-amber-800/70 dark:bg-amber-950/40 dark:text-amber-200"
    >
      <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
      <span>Terdapat {{ errorCount }} kesalahan input. Periksa kolom yang ditandai peringatan di bawah ini.</span>
    </div>

    <div
      v-if="feedback"
      role="status"
      class="rounded-xl border px-4 py-2.5 text-xs font-medium"
      :class="
        feedback.type === 'success'
          ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200'
          : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-200'
      "
    >
      {{ feedback.message }}
    </div>

    <!-- Jenis Bahan -->
    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-12">
        <label class="text-xs font-bold text-slate-700 dark:text-slate-200 sm:col-span-2">Jenis Bahan</label>
        <select
          v-model="form.worksheet_name"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800 sm:col-span-5"
        >
          <option v-for="ws in WORKSHEET_OPTIONS" :key="ws.id" :value="ws.label">{{ ws.label }}</option>
        </select>
      </div>
    </section>

    <!-- ACCORDION: DATA BIBLIOGRAFIS -->
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
      <button
        type="button"
        class="flex w-full items-center justify-between bg-slate-50 px-5 py-3.5 text-left dark:bg-slate-800/60"
        @click="openBibliografis = !openBibliografis"
      >
        <span class="text-sm font-bold text-[#008037] dark:text-emerald-400">Data Bibliografis</span>
        <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="openBibliografis ? 'rotate-180' : ''" />
      </button>

      <div v-if="openBibliografis" class="space-y-3 p-5">
        <!-- COLLAPSIBLE 1: JUDUL -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <button
            type="button"
            class="flex w-full items-center justify-between border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-left transition-colors hover:bg-[#E6F4EC] dark:border-slate-700/80 dark:bg-blue-950/40 dark:hover:bg-blue-950/60"
            @click="sectionOpen.judul = !sectionOpen.judul"
          >
            <span class="text-xs font-bold uppercase tracking-wider text-[#005223] dark:text-emerald-300">Judul</span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="sectionOpen.judul ? 'rotate-180' : ''" />
          </button>

          <div v-if="sectionOpen.judul" class="space-y-3 p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
              <div class="sm:col-span-8">
                <label for="catalog-field-title" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                  <span>Judul Utama <span class="text-rose-600">*</span></span>
                  <AlertTriangle v-if="fieldErrors.title" class="h-3.5 w-3.5 text-amber-600" />
                </label>
                <input
                  id="catalog-field-title"
                  v-model="form.title"
                  required
                  placeholder="Masukkan Judul Utama..."
                  :aria-invalid="Boolean(fieldErrors.title)"
                  :class="inputClass('title')"
                  @input="handleFieldInput('title')"
                  @blur="validateField('title')"
                />
                <p v-if="fieldErrors.title" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                  <AlertTriangle class="h-3 w-3 shrink-0" />
                  <span>{{ fieldErrors.title }}</span>
                </p>
              </div>
              <div class="sm:col-span-4">
                <label for="catalog-field-title-prefix" class="mb-1 block text-xs font-semibold">Diawali kata sandang</label>
                <select
                  id="catalog-field-title-prefix"
                  v-model="form.title_prefix"
                  class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                >
                  <option value="">--Tidak diawali--</option>
                  <option v-for="item in kataSandangOptions" :key="item.value" :value="item.value">
                    {{ item.label }}
                  </option>
                </select>
              </div>
              <div class="sm:col-span-6">
                <label for="catalog-field-sub_title" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                  <span>Anak Judul</span>
                  <AlertTriangle v-if="fieldErrors.sub_title" class="h-3.5 w-3.5 text-amber-600" />
                </label>
                <input
                  id="catalog-field-sub_title"
                  v-model="form.sub_title"
                  placeholder="Masukkan Anak Judul..."
                  :aria-invalid="Boolean(fieldErrors.sub_title)"
                  :class="inputClass('sub_title')"
                  @input="handleFieldInput('sub_title')"
                  @blur="validateField('sub_title')"
                />
                <p v-if="fieldErrors.sub_title" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                  <AlertTriangle class="h-3 w-3 shrink-0" />
                  <span>{{ fieldErrors.sub_title }}</span>
                </p>
              </div>
              <div class="sm:col-span-6">
                <label for="catalog-field-responsibility_statement" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                  <span>Penanggung Jawab</span>
                  <AlertTriangle v-if="fieldErrors.responsibility_statement" class="h-3.5 w-3.5 text-amber-600" />
                </label>
                <input
                  id="catalog-field-responsibility_statement"
                  v-model="form.responsibility_statement"
                  placeholder="Masukkan Penanggung Jawab..."
                  :aria-invalid="Boolean(fieldErrors.responsibility_statement)"
                  :class="inputClass('responsibility_statement')"
                  @input="handleFieldInput('responsibility_statement')"
                  @blur="validateField('responsibility_statement')"
                />
                <p v-if="fieldErrors.responsibility_statement" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                  <AlertTriangle class="h-3 w-3 shrink-0" />
                  <span>{{ fieldErrors.responsibility_statement }}</span>
                </p>
              </div>
            </div>

            <!-- Judul Sebelumnya: hanya untuk Terbitan Berkala, repeatable -->
            <div v-if="isSerial" class="space-y-2 border-t border-slate-100 pt-3 dark:border-slate-800">
              <div class="flex items-center justify-between">
                <label class="text-xs font-semibold">Judul Sebelumnya</label>
                <button
                  type="button"
                  class="inline-flex items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                  @click="addListRow({ value: formerTitles })"
                >
                  <Plus class="h-3.5 w-3.5" />
                  Tambah
                </button>
              </div>
              <div v-for="(_, fIdx) in formerTitles" :key="`former-title-${fIdx}`" class="flex items-center gap-2">
                <input
                  v-model="formerTitles[fIdx]"
                  placeholder="Masukkan Judul Sebelumnya..."
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                />
                <button
                  v-if="formerTitles.length > 1"
                  type="button"
                  title="Hapus judul sebelumnya"
                  class="rounded-lg border border-rose-200 bg-rose-50 p-2 text-rose-600 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-400"
                  @click="removeListRow({ value: formerTitles }, fIdx)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- COLLAPSIBLE 2: TAJUK PENGARANG (AACR2) / KREATOR (RDA) -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <button
            type="button"
            class="flex w-full items-center justify-between border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-left transition-colors hover:bg-[#E6F4EC] dark:border-slate-700/80 dark:bg-blue-950/40 dark:hover:bg-blue-950/60"
            @click="sectionOpen.pengarang = !sectionOpen.pengarang"
          >
            <span class="text-xs font-bold uppercase tracking-wider text-[#005223] dark:text-emerald-300">
              {{ isRda ? 'Kreator' : 'Tajuk Pengarang' }}
            </span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="sectionOpen.pengarang ? 'rotate-180' : ''" />
          </button>

          <div v-if="sectionOpen.pengarang" class="space-y-4 p-4">
            <!-- Tajuk Pengarang Utama -->
            <div class="space-y-2 rounded-lg border border-slate-200/80 bg-slate-50/40 p-3.5 dark:border-slate-800 dark:bg-slate-900/40">
              <label for="catalog-field-author" class="flex items-center gap-1.5 text-xs font-semibold">
                <span>{{ isRda ? 'Kreator Utama' : 'Tajuk Pengarang Utama' }}</span>
                <AlertTriangle v-if="fieldErrors.author" class="h-3.5 w-3.5 text-amber-600" />
              </label>
              <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                <div class="sm:col-span-3">
                  <select
                    v-model="form.author_tag"
                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                    @change="handleMainAuthorTagChange"
                  >
                    <option v-for="opt in mainAuthorTagOptions" :key="opt.value" :value="opt.value">
                      {{ opt.label }}
                    </option>
                  </select>
                </div>
                <div :class="isRda ? 'sm:col-span-6' : 'sm:col-span-9'">
                  <input
                    id="catalog-field-author"
                    v-model="form.author"
                    :placeholder="isRda ? 'Masukkan Kreator Utama...' : 'Masukkan Tajuk Pengarang Utama...'"
                    :aria-invalid="Boolean(fieldErrors.author)"
                    :class="inputClass('author')"
                    @input="handleFieldInput('author')"
                    @blur="validateField('author')"
                  />
                </div>
                <div v-if="isRda" class="sm:col-span-3">
                  <select
                    v-model="form.relator_term"
                    class="w-full rounded-lg border border-blue-300 bg-[#E6F4EC]/40 px-2.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-blue-800 dark:bg-slate-950"
                  >
                    <option v-for="rt in relatorTerms" :key="rt" :value="rt">{{ rt }}</option>
                  </select>
                </div>
              </div>
              <p v-if="fieldErrors.author" role="alert" class="flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                <AlertTriangle class="h-3 w-3 shrink-0" />
                <span>{{ fieldErrors.author }}</span>
              </p>
              <div class="flex flex-wrap items-center gap-4 pt-1 text-xs text-slate-700 dark:text-slate-300">
                <label
                  v-for="opt in getNameTypesForTag(form.author_tag)"
                  :key="opt"
                  class="inline-flex cursor-pointer items-center gap-1.5"
                >
                  <input
                    v-model="form.author_type"
                    type="radio"
                    name="main-author-type"
                    :value="opt"
                    class="h-3.5 w-3.5 text-[#008037]"
                  />
                  <span>{{ opt }}</span>
                </label>
              </div>
            </div>

            <!-- Tajuk Pengarang Tambahan (Repeatable) -->
            <div class="space-y-2.5 rounded-lg border border-slate-200/80 bg-slate-50/40 p-3.5 dark:border-slate-800 dark:bg-slate-900/40">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold">
                  {{ isRda ? 'Kreator Tambahan' : 'Tajuk Pengarang Tambahan' }}
                </span>
                <button
                  type="button"
                  class="inline-flex items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                  @click="addAdditionalAuthor"
                >
                  <Plus class="h-3.5 w-3.5" />
                  Tambah
                </button>
              </div>

              <div
                v-for="(row, idx) in additionalAuthors"
                :key="`add-author-${idx}`"
                class="space-y-2 rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-950"
              >
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                  <div class="sm:col-span-3">
                    <select
                      v-model="row.tag"
                      class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
                      @change="handleAdditionalAuthorTagChange(row)"
                    >
                      <option v-for="opt in additionalAuthorTagOptions" :key="opt.value" :value="opt.value">
                        {{ opt.label }}
                      </option>
                    </select>
                  </div>
                  <div :class="isRda ? 'sm:col-span-5' : 'sm:col-span-8'">
                    <input
                      v-model="row.name"
                      :placeholder="isRda ? 'Masukkan Kreator Tambahan...' : 'Masukkan Tajuk Pengarang Tambahan...'"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-900"
                    />
                  </div>
                  <div v-if="isRda" class="sm:col-span-3">
                    <select
                      v-model="row.relator_term"
                      class="w-full rounded-lg border border-blue-300 bg-[#E6F4EC]/40 px-2.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-blue-800 dark:bg-slate-900"
                    >
                      <option v-for="rt in relatorTerms" :key="rt" :value="rt">{{ rt }}</option>
                    </select>
                  </div>
                  <div class="flex items-center justify-end sm:col-span-1">
                    <button
                      v-if="additionalAuthors.length > 1"
                      type="button"
                      title="Hapus baris"
                      class="rounded-lg border border-rose-200 bg-rose-50 p-2 text-rose-600 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-400"
                      @click="removeAdditionalAuthor(idx)"
                    >
                      <Trash2 class="h-3.5 w-3.5" />
                    </button>
                  </div>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700 dark:text-slate-300">
                  <label
                    v-for="opt in getNameTypesForTag(row.tag)"
                    :key="opt"
                    class="inline-flex cursor-pointer items-center gap-1.5"
                  >
                    <input
                      v-model="row.author_type"
                      type="radio"
                      :name="`add-author-type-${idx}`"
                      :value="opt"
                      class="h-3.5 w-3.5 text-[#008037]"
                    />
                    <span>{{ opt }}</span>
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- COLLAPSIBLE 3: PENERBITAN / PUBLIKASI -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <button
            type="button"
            class="flex w-full items-center justify-between border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-left transition-colors hover:bg-[#E6F4EC] dark:border-slate-700/80 dark:bg-blue-950/40 dark:hover:bg-blue-950/60"
            @click="sectionOpen.penerbitan = !sectionOpen.penerbitan"
          >
            <span class="text-xs font-bold uppercase tracking-wider text-[#005223] dark:text-emerald-300">
              {{ isRda ? 'Penerbitan / Publikasi' : 'Penerbitan' }}
            </span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="sectionOpen.penerbitan ? 'rotate-180' : ''" />
          </button>

          <div v-if="sectionOpen.penerbitan" class="space-y-4 p-4">
            <!-- Tempat Terbit, Penerbit, Tahun Terbit (Required untuk semua jenis bahan) -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
              <div>
                <label for="catalog-field-publish_location" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                  <span>Tempat Terbit <span class="text-rose-600">*</span></span>
                  <AlertTriangle v-if="fieldErrors.publish_location" class="h-3.5 w-3.5 text-amber-600" />
                </label>
                <input
                  id="catalog-field-publish_location"
                  v-model="form.publish_location"
                  required
                  placeholder="Masukkan Tempat Terbit..."
                  :aria-invalid="Boolean(fieldErrors.publish_location)"
                  :class="inputClass('publish_location')"
                  @input="handleFieldInput('publish_location')"
                  @blur="validateField('publish_location')"
                />
                <p v-if="fieldErrors.publish_location" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                  <AlertTriangle class="h-3 w-3 shrink-0" />
                  <span>{{ fieldErrors.publish_location }}</span>
                </p>
              </div>
              <div>
                <label for="catalog-field-publisher" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                  <span>Penerbit <span class="text-rose-600">*</span></span>
                  <AlertTriangle v-if="fieldErrors.publisher" class="h-3.5 w-3.5 text-amber-600" />
                </label>
                <input
                  id="catalog-field-publisher"
                  v-model="form.publisher"
                  required
                  placeholder="Masukkan Penerbit..."
                  :aria-invalid="Boolean(fieldErrors.publisher)"
                  :class="inputClass('publisher')"
                  @input="handleFieldInput('publisher')"
                  @blur="validateField('publisher')"
                />
                <p v-if="fieldErrors.publisher" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                  <AlertTriangle class="h-3 w-3 shrink-0" />
                  <span>{{ fieldErrors.publisher }}</span>
                </p>
              </div>
              <div>
                <label for="catalog-field-publish_year" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                  <span>Tahun Terbit <span class="text-rose-600">*</span></span>
                  <AlertTriangle v-if="fieldErrors.publish_year" class="h-3.5 w-3.5 text-amber-600" />
                </label>
                <input
                  id="catalog-field-publish_year"
                  v-model="form.publish_year"
                  required
                  inputmode="numeric"
                  placeholder="Masukkan Tahun Terbit (cth: 2025)..."
                  :aria-invalid="Boolean(fieldErrors.publish_year)"
                  :class="inputClass('publish_year')"
                  @input="handleFieldInput('publish_year')"
                  @blur="validateField('publish_year')"
                />
                <p v-if="fieldErrors.publish_year" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                  <AlertTriangle class="h-3 w-3 shrink-0" />
                  <span>{{ fieldErrors.publish_year }}</span>
                </p>
              </div>
            </div>

            <!-- Khusus Terbitan Berkala: Frekuensi Saat Ini & Frekuensi Publikasi Sebelumnya -->
            <div v-if="isSerial" class="space-y-3 border-t border-slate-100 pt-3 dark:border-slate-800">
              <div>
                <label for="catalog-field-current_frequency" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                  <span>Frekuensi Saat Ini</span>
                  <AlertTriangle v-if="fieldErrors.current_frequency" class="h-3.5 w-3.5 text-amber-600" />
                </label>
                <input
                  id="catalog-field-current_frequency"
                  v-model="form.current_frequency"
                  placeholder="Masukkan Frekuensi Saat Ini (cth: Bulanan)..."
                  :aria-invalid="Boolean(fieldErrors.current_frequency)"
                  :class="inputClass('current_frequency')"
                  @input="handleFieldInput('current_frequency')"
                  @blur="validateField('current_frequency')"
                />
                <p v-if="fieldErrors.current_frequency" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                  <AlertTriangle class="h-3 w-3 shrink-0" />
                  <span>{{ fieldErrors.current_frequency }}</span>
                </p>
              </div>

              <div class="space-y-2">
                <div class="flex items-center justify-between">
                  <label class="text-xs font-semibold">Frekuensi Publikasi Sebelumnya</label>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700"
                    @click="addListRow({ value: formerFrequencies })"
                  >
                    <Plus class="h-3.5 w-3.5" />
                    Tambah
                  </button>
                </div>
                <div v-for="(_, ffIdx) in formerFrequencies" :key="`former-freq-${ffIdx}`" class="flex items-center gap-2">
                  <input
                    v-model="formerFrequencies[ffIdx]"
                    placeholder="Masukkan Frekuensi Publikasi Sebelumnya..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                  />
                  <button
                    v-if="formerFrequencies.length > 1"
                    type="button"
                    title="Hapus frekuensi sebelumnya"
                    class="rounded-lg border border-rose-200 bg-rose-50 p-2 text-rose-600 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-400"
                    @click="removeListRow({ value: formerFrequencies }, ffIdx)"
                  >
                    <Trash2 class="h-3.5 w-3.5" />
                  </button>
                </div>
              </div>
            </div>

            <!-- Khusus Non-Serial (Monograf / Karya Akademik): Edisi, Subjek (+ radio), No. Klas UDC, No. Panggil, ISBN -->
            <div v-if="!isSerial" class="space-y-3 border-t border-slate-100 pt-3 dark:border-slate-800">
              <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-4">
                  <label for="catalog-field-edition" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                    <span>Edisi</span>
                    <AlertTriangle v-if="fieldErrors.edition" class="h-3.5 w-3.5 text-amber-600" />
                  </label>
                  <input
                    id="catalog-field-edition"
                    v-model="form.edition"
                    placeholder="Masukkan Edisi (cth: Ed. 2, Cet. 1)..."
                    :aria-invalid="Boolean(fieldErrors.edition)"
                    :class="inputClass('edition')"
                    @input="handleFieldInput('edition')"
                    @blur="validateField('edition')"
                  />
                  <p v-if="fieldErrors.edition" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                    <AlertTriangle class="h-3 w-3 shrink-0" />
                    <span>{{ fieldErrors.edition }}</span>
                  </p>
                </div>

                <div class="sm:col-span-8">
                  <label for="catalog-field-subject" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                    <span>Subjek</span>
                    <AlertTriangle v-if="fieldErrors.subject" class="h-3.5 w-3.5 text-amber-600" />
                  </label>
                  <input
                    id="catalog-field-subject"
                    v-model="form.subject"
                    placeholder="Masukkan Subjek..."
                    :aria-invalid="Boolean(fieldErrors.subject)"
                    :class="inputClass('subject')"
                    @input="handleFieldInput('subject')"
                    @blur="validateField('subject')"
                  />
                  <p v-if="fieldErrors.subject" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                    <AlertTriangle class="h-3 w-3 shrink-0" />
                    <span>{{ fieldErrors.subject }}</span>
                  </p>
                  <div class="mt-1.5 flex flex-wrap items-center gap-4 text-xs text-slate-700 dark:text-slate-300">
                    <label
                      v-for="opt in subjectTypeOptions"
                      :key="opt"
                      class="inline-flex cursor-pointer items-center gap-1.5"
                    >
                      <input
                        v-model="form.subject_type"
                        type="radio"
                        name="subject-type"
                        :value="opt"
                        class="h-3.5 w-3.5 text-[#008037]"
                      />
                      <span>{{ opt }}</span>
                    </label>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                  <label for="catalog-field-dewey_no" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                    <span>No. Klas UDC</span>
                    <AlertTriangle v-if="fieldErrors.dewey_no" class="h-3.5 w-3.5 text-amber-600" />
                  </label>
                  <input
                    id="catalog-field-dewey_no"
                    v-model="form.dewey_no"
                    placeholder="Masukkan No. Klas UDC (cth: 633.851)..."
                    :aria-invalid="Boolean(fieldErrors.dewey_no)"
                    :class="inputClass('dewey_no', 'font-mono')"
                    @input="handleFieldInput('dewey_no')"
                    @blur="validateField('dewey_no')"
                  />
                  <p v-if="fieldErrors.dewey_no" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                    <AlertTriangle class="h-3 w-3 shrink-0" />
                    <span>{{ fieldErrors.dewey_no }}</span>
                  </p>
                </div>
                <div>
                  <label for="catalog-field-call_number" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                    <span>No. Panggil</span>
                    <AlertTriangle v-if="fieldErrors.call_number" class="h-3.5 w-3.5 text-amber-600" />
                  </label>
                  <input
                    id="catalog-field-call_number"
                    v-model="form.call_number"
                    placeholder="Masukkan No. Panggil..."
                    :aria-invalid="Boolean(fieldErrors.call_number)"
                    :class="inputClass('call_number', 'font-mono')"
                    @input="handleFieldInput('call_number')"
                    @blur="validateField('call_number')"
                  />
                  <p v-if="fieldErrors.call_number" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                    <AlertTriangle class="h-3 w-3 shrink-0" />
                    <span>{{ fieldErrors.call_number }}</span>
                  </p>
                </div>
                <div>
                  <label for="catalog-field-isbn" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                    <span>ISBN</span>
                    <AlertTriangle v-if="fieldErrors.isbn" class="h-3.5 w-3.5 text-amber-600" />
                  </label>
                  <input
                    id="catalog-field-isbn"
                    v-model="form.isbn"
                    placeholder="Masukkan ISBN (cth: 978-602-1234-56-7)..."
                    :aria-invalid="Boolean(fieldErrors.isbn)"
                    :class="inputClass('isbn', 'font-mono')"
                    @input="handleFieldInput('isbn')"
                    @blur="validateField('isbn')"
                  />
                  <p v-if="fieldErrors.isbn" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                    <AlertTriangle class="h-3 w-3 shrink-0" />
                    <span>{{ fieldErrors.isbn }}</span>
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- COLLAPSIBLE 4: DESKRIPSI FISIK -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <button
            type="button"
            class="flex w-full items-center justify-between border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-left transition-colors hover:bg-[#E6F4EC] dark:border-slate-700/80 dark:bg-blue-950/40 dark:hover:bg-blue-950/60"
            @click="sectionOpen.deskripsiFisik = !sectionOpen.deskripsiFisik"
          >
            <span class="text-xs font-bold uppercase tracking-wider text-[#005223] dark:text-emerald-300">
              Deskripsi Fisik
            </span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="sectionOpen.deskripsiFisik ? 'rotate-180' : ''" />
          </button>

          <div v-if="sectionOpen.deskripsiFisik" class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-12">
            <div class="sm:col-span-6">
              <label for="catalog-field-physical_pages" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                <span>Jumlah Halaman</span>
                <AlertTriangle v-if="fieldErrors.physical_pages" class="h-3.5 w-3.5 text-amber-600" />
              </label>
              <input
                id="catalog-field-physical_pages"
                v-model="form.physical_pages"
                placeholder="Masukkan Jumlah Halaman (cth: xii, 240 hlm.)..."
                :aria-invalid="Boolean(fieldErrors.physical_pages)"
                :class="inputClass('physical_pages')"
                @input="handleFieldInput('physical_pages')"
                @blur="validateField('physical_pages')"
              />
              <p v-if="fieldErrors.physical_pages" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                <AlertTriangle class="h-3 w-3 shrink-0" />
                <span>{{ fieldErrors.physical_pages }}</span>
              </p>
            </div>
            <div class="sm:col-span-6">
              <label for="catalog-field-illustration_info" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                <span>Ket. Ilustrasi</span>
                <AlertTriangle v-if="fieldErrors.illustration_info" class="h-3.5 w-3.5 text-amber-600" />
              </label>
              <input
                id="catalog-field-illustration_info"
                v-model="form.illustration_info"
                placeholder="Masukkan Ket. Ilustrasi (cth: ilus., berwarna)..."
                :aria-invalid="Boolean(fieldErrors.illustration_info)"
                :class="inputClass('illustration_info')"
                @input="handleFieldInput('illustration_info')"
                @blur="validateField('illustration_info')"
              />
              <p v-if="fieldErrors.illustration_info" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                <AlertTriangle class="h-3 w-3 shrink-0" />
                <span>{{ fieldErrors.illustration_info }}</span>
              </p>
            </div>
            <div class="sm:col-span-6">
              <label for="catalog-field-dimensions" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                <span>Dimensi</span>
                <AlertTriangle v-if="fieldErrors.dimensions" class="h-3.5 w-3.5 text-amber-600" />
              </label>
              <input
                id="catalog-field-dimensions"
                v-model="form.dimensions"
                placeholder="Masukkan Dimensi (cth: 21 cm)..."
                :aria-invalid="Boolean(fieldErrors.dimensions)"
                :class="inputClass('dimensions')"
                @input="handleFieldInput('dimensions')"
                @blur="validateField('dimensions')"
              />
              <p v-if="fieldErrors.dimensions" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                <AlertTriangle class="h-3 w-3 shrink-0" />
                <span>{{ fieldErrors.dimensions }}</span>
              </p>
            </div>
            <div class="sm:col-span-6">
              <label for="catalog-field-accompanying_material" class="mb-1 flex items-center gap-1.5 text-xs font-semibold">
                <span>Bahan Sertaan</span>
                <AlertTriangle v-if="fieldErrors.accompanying_material" class="h-3.5 w-3.5 text-amber-600" />
              </label>
              <input
                id="catalog-field-accompanying_material"
                v-model="form.accompanying_material"
                placeholder="Masukkan Bahan Sertaan (cth: 1 CD-ROM)..."
                :aria-invalid="Boolean(fieldErrors.accompanying_material)"
                :class="inputClass('accompanying_material')"
                @input="handleFieldInput('accompanying_material')"
                @blur="validateField('accompanying_material')"
              />
              <p v-if="fieldErrors.accompanying_material" role="alert" class="mt-1 flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                <AlertTriangle class="h-3 w-3 shrink-0" />
                <span>{{ fieldErrors.accompanying_material }}</span>
              </p>
            </div>
          </div>
        </div>

        <!-- COLLAPSIBLE KHUSUS RDA: JENIS ISI (336), JENIS MEDIA (337), JENIS WADAH (338) -->
        <div v-if="isRda" class="overflow-hidden rounded-lg border border-[#B3DFC5] dark:border-blue-900/50">
          <button
            type="button"
            class="flex w-full items-center justify-between bg-[#E6F4EC]/60 px-4 py-2.5 text-left dark:bg-blue-950/30"
            @click="sectionOpen.rda = !sectionOpen.rda"
          >
            <span class="text-xs font-bold uppercase tracking-wider text-[#008037] dark:text-emerald-400">
              Karakteristik Sumber Daya (RDA)
            </span>
            <ChevronDown class="h-4 w-4 text-[#008037] transition-transform" :class="sectionOpen.rda ? 'rotate-180' : ''" />
          </button>

          <div v-if="sectionOpen.rda" class="grid grid-cols-1 gap-3 bg-[#E6F4EC]/20 p-4 dark:bg-blue-950/10 sm:grid-cols-3">
            <div>
              <label class="mb-1 block text-xs font-semibold">Jenis Isi (Content Type)</label>
              <select v-model="form.content_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="ct in contentTypes" :key="ct" :value="ct">{{ ct }}</option>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold">Jenis Media (Media Type)</label>
              <select v-model="form.media_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="mt in mediaTypes" :key="mt" :value="mt">{{ mt }}</option>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold">Jenis Wadah (Carrier Type)</label>
              <select v-model="form.carrier_type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                <option v-for="ca in carrierTypes" :key="ca" :value="ca">{{ ca }}</option>
              </select>
            </div>
          </div>
        </div>

        <!-- COLLAPSIBLE 5: CATATAN (Repeatable + Radio button) -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <button
            type="button"
            class="flex w-full items-center justify-between border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-left transition-colors hover:bg-[#E6F4EC] dark:border-slate-700/80 dark:bg-blue-950/40 dark:hover:bg-blue-950/60"
            @click="sectionOpen.catatan = !sectionOpen.catatan"
          >
            <span class="text-xs font-bold uppercase tracking-wider text-[#005223] dark:text-emerald-300">
              Catatan
            </span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="sectionOpen.catatan ? 'rotate-180' : ''" />
          </button>

          <div v-if="sectionOpen.catatan" class="space-y-3 p-4">
            <div
              v-for="(noteRow, nIdx) in notesList"
              :key="`note-row-${nIdx}`"
              class="space-y-2 rounded-lg border border-slate-200 bg-slate-50/40 p-3 dark:border-slate-800 dark:bg-slate-900/40"
            >
              <div class="flex items-start gap-2">
                <textarea
                  v-model="noteRow.text"
                  rows="2"
                  placeholder="Masukkan Catatan..."
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                />
                <button
                  v-if="notesList.length > 1"
                  type="button"
                  title="Hapus catatan"
                  class="rounded-lg border border-rose-200 bg-rose-50 p-2 text-rose-600 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-400"
                  @click="removeNoteRow(nIdx)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </div>
              <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700 dark:text-slate-300">
                <label
                  v-for="opt in noteTypeOptions"
                  :key="opt.tag"
                  class="inline-flex cursor-pointer items-center gap-1.5"
                >
                  <input
                    v-model="noteRow.tag"
                    type="radio"
                    :name="`note-tag-${nIdx}`"
                    :value="opt.tag"
                    class="h-3.5 w-3.5 text-[#008037]"
                  />
                  <span>{{ opt.label }}</span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <!-- COLLAPSIBLE 6: BAHASA, BENTUK KARYA TULIS & KELOMPOK SASARAN (Khusus Non-Serial) -->
        <div v-if="!isSerial" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <button
            type="button"
            class="flex w-full items-center justify-between border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-left transition-colors hover:bg-[#E6F4EC] dark:border-slate-700/80 dark:bg-blue-950/40 dark:hover:bg-blue-950/60"
            @click="sectionOpen.atributMonograf = !sectionOpen.atributMonograf"
          >
            <span class="text-xs font-bold uppercase tracking-wider text-[#005223] dark:text-emerald-300">
              Bahasa, Bentuk Karya Tulis &amp; Kelompok Sasaran
            </span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="sectionOpen.atributMonograf ? 'rotate-180' : ''" />
          </button>

          <div v-if="sectionOpen.atributMonograf" class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-3">
            <div>
              <label for="catalog-field-language" class="mb-1 block text-xs font-semibold">Bahasa</label>
              <select
                id="catalog-field-language"
                v-model="form.language"
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              >
                <option v-for="lang in languageOptions" :key="lang" :value="lang">{{ lang }}</option>
              </select>
            </div>
            <div>
              <label for="catalog-field-literary-form" class="mb-1 block text-xs font-semibold">Bentuk Karya Tulis</label>
              <select
                id="catalog-field-literary-form"
                v-model="form.literary_form"
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              >
                <option v-for="lf in literaryFormOptions" :key="lf" :value="lf">{{ lf }}</option>
              </select>
            </div>
            <div>
              <label for="catalog-field-target-audience" class="mb-1 block text-xs font-semibold">Kelompok Sasaran</label>
              <select
                id="catalog-field-target-audience"
                v-model="form.target_audience"
                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              >
                <option v-for="ta in targetAudienceOptions" :key="ta" :value="ta">{{ ta }}</option>
              </select>
            </div>
          </div>
        </div>

        <!-- COLLAPSIBLE 7: LOKASI KOLEKSI DARING (Repeatable) -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/90 dark:border-slate-700/80 dark:bg-slate-800/40">
          <button
            type="button"
            class="flex w-full items-center justify-between border-b border-[#B3DFC5] bg-[#E6F4EC]/80 px-4 py-2.5 text-left transition-colors hover:bg-[#E6F4EC] dark:border-slate-700/80 dark:bg-blue-950/40 dark:hover:bg-blue-950/60"
            @click="sectionOpen.lokasiDaring = !sectionOpen.lokasiDaring"
          >
            <span class="text-xs font-bold uppercase tracking-wider text-[#005223] dark:text-emerald-300">
              Lokasi Koleksi Daring
            </span>
            <ChevronDown class="h-4 w-4 text-slate-500 transition-transform" :class="sectionOpen.lokasiDaring ? 'rotate-180' : ''" />
          </button>

          <div v-if="sectionOpen.lokasiDaring" class="space-y-3 p-4">
            <div
              v-for="(_, uIdx) in onlineLocations"
              :key="`online-loc-${uIdx}`"
              class="space-y-1"
            >
              <div class="flex items-center gap-2">
                <input
                  v-model="onlineLocations[uIdx]"
                  placeholder="Masukkan Lokasi Koleksi Daring (https://...)..."
                  :aria-invalid="Boolean(onlineLocationErrors[uIdx])"
                  class="w-full rounded-lg border px-3 py-2 text-xs outline-none transition"
                  :class="
                    onlineLocationErrors[uIdx]
                      ? 'border-amber-500 bg-amber-50/40 text-slate-900 focus:border-amber-600 focus:ring-1 focus:ring-amber-500/40 dark:border-amber-500/80 dark:bg-amber-950/20 dark:text-slate-100'
                      : 'border-slate-300 bg-white focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950'
                  "
                  @input="onlineLocationErrors[uIdx] && validateOnlineLocation(uIdx)"
                  @blur="validateOnlineLocation(uIdx)"
                />
                <button
                  v-if="onlineLocations.length > 1"
                  type="button"
                  title="Hapus lokasi daring"
                  class="rounded-lg border border-rose-200 bg-rose-50 p-2 text-rose-600 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-400"
                  @click="removeListRow({ value: onlineLocations }, uIdx); delete onlineLocationErrors[uIdx]"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </div>
              <p v-if="onlineLocationErrors[uIdx]" role="alert" class="flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                <AlertTriangle class="h-3 w-3 shrink-0" />
                <span>{{ onlineLocationErrors[uIdx] }}</span>
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- MODAL SALIN JUDUL -->
    <div v-if="showPickTitleModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-xl space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between">
          <h3 class="text-sm font-bold">Salin Judul Katalog</h3>
          <button type="button" class="rounded p-1 text-slate-500 hover:bg-slate-100" @click="showPickTitleModal = false">
            <X class="h-4 w-4" />
          </button>
        </div>
        <div class="relative">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
          <input v-model="pickSearch" type="search" placeholder="Cari judul, pengarang, BIBID..." class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-8 pr-3 text-xs dark:border-slate-700 dark:bg-slate-950" />
        </div>
        <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
          <button
            v-for="cat in pickerQuery.data.value?.data ?? []"
            :key="cat.id"
            type="button"
            class="flex w-full items-center justify-between px-3 py-2.5 text-left hover:bg-slate-50 dark:hover:bg-slate-800"
            @click="applyCatalogToForm(cat.id)"
          >
            <div>
              <p class="text-xs font-semibold">{{ cat.title }}</p>
              <p class="text-[11px] text-slate-500">{{ cat.author ?? '-' }} • {{ cat.bibid }}</p>
            </div>
            <span class="rounded bg-[#E6F4EC] px-2 py-0.5 text-[11px] font-semibold text-[#008037]">Pilih</span>
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL SALIN KATALOG DARI -->
    <div v-if="showCopyFromModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="w-full max-w-xl space-y-3 rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between">
          <h3 class="text-sm font-bold">Salin Katalog dari</h3>
          <button type="button" class="rounded p-1 text-slate-500 hover:bg-slate-100" @click="showCopyFromModal = false">
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="flex gap-2">
          <button
            type="button"
            class="rounded-lg px-3 py-1.5 text-xs font-semibold"
            :class="copyMode === 'internal' ? 'bg-[#008037] text-white' : 'border border-slate-300 text-slate-600'"
            @click="copyMode = 'internal'"
          >
            Dari Katalog Terdaftar
          </button>
          <button
            type="button"
            class="rounded-lg px-3 py-1.5 text-xs font-semibold"
            :class="copyMode === 'marc' ? 'bg-[#008037] text-white' : 'border border-slate-300 text-slate-600'"
            @click="copyMode = 'marc'"
          >
            Dari Rekod MARC21
          </button>
        </div>

        <template v-if="copyMode === 'internal'">
          <input v-model="pickSearch" type="search" placeholder="Cari judul sumber..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950" />
          <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
            <button
              v-for="cat in pickerQuery.data.value?.data ?? []"
              :key="cat.id"
              type="button"
              class="flex w-full items-center justify-between px-3 py-2.5 text-left hover:bg-slate-50 dark:hover:bg-slate-800"
              @click="applyCatalogToForm(cat.id)"
            >
              <div>
                <p class="text-xs font-semibold">{{ cat.title }}</p>
                <p class="text-[11px] text-slate-500">{{ cat.author ?? '-' }} • {{ cat.bibid }}</p>
              </div>
              <span class="rounded bg-[#E6F4EC] px-2 py-0.5 text-[11px] font-semibold text-[#008037]">Salin</span>
            </button>
          </div>
        </template>

        <template v-else>
          <textarea
            v-model="copyMarcText"
            rows="6"
            placeholder="Tempel tag MARC21 (cth: 245 10 $a Judul Buku)..."
            class="w-full rounded-lg border border-slate-300 bg-white p-3 font-mono text-xs dark:border-slate-700 dark:bg-slate-950"
          />
          <div class="flex justify-end">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#006B2E]"
              @click="applyMarcTextToForm"
            >
              <Check class="h-3.5 w-3.5" />
              Terapkan ke Form
            </button>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>
