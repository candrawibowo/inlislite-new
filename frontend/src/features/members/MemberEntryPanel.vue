<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { Loader2, Printer, RotateCcw, UserPlus } from 'lucide-vue-next'
import { memberService } from '@/services/memberService'
import { adminMediaService } from '@/services/adminMediaService'
import { ApiClientError } from '@/services/apiClient'
import { useToast } from '@/composables/useToast'
import PrintPreviewDialog from '@/components/PrintPreviewDialog.vue'

const queryClient = useQueryClient()
const toast = useToast()
const printDialog = ref<InstanceType<typeof PrintPreviewDialog> | null>(null)

const activeCategoryTab = ref<'personal' | 'institution' | 'membership'>('personal')

const LOAN_LOCATION_OPTIONS = [
  'Perpustakaan Pusat Penelitian Kelapa Sawit',
  'Perpustakaan Keliling 01',
] as const

const LOAN_COLLECTION_OPTIONS = [
  '** Tidak Diketahui ***',
  'Koleksi Umum',
  'Koleksi Referensi',
] as const

function todayIso(): string {
  return new Date().toISOString().slice(0, 10)
}

function addYearsIso(isoDate: string, years = 1): string {
  const d = new Date(isoDate || todayIso())
  if (Number.isNaN(d.getTime())) return todayIso()
  d.setFullYear(d.getFullYear() + years)
  return d.toISOString().slice(0, 10)
}

function formatDmy(iso: string): string {
  if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '-'
  const [y, m, d] = iso.split('-')
  return `${d}-${m}-${y}`
}

function createInitialForm() {
  const reg = todayIso()
  return {
    identity_type: 'KTP',
    identity_no: '',
    fullname: '',
    place_of_birth: '',
    date_of_birth: '',
    address: '',
    province: '',
    city: '',
    same_address: false,
    address_now: '',
    province_now: '',
    city_now: '',
    phone: '',
    home_phone: '',
    gender: 'Laki-laki',
    education_level: '',
    job_name: '',
    email: '',
    mother_name: '',
    institution_name: '',
    institution_address: '',
    institution_phone: '',
    emergency_name: '',
    emergency_address: '',
    emergency_phone: '',
    emergency_relation: '',
    jenis_anggota_id: 1,
    marital_status: '',
    religion: '',
    unit_kerja: '',
    register_date: reg,
    end_date: addYearsIso(reg, 1),
    status_id: 3, // 3 = Aktif
    notes: '',
    registration_fee: 0,
    is_paid: false,
    loan_locations: [...LOAN_LOCATION_OPTIONS] as string[],
    loan_collection_types: [...LOAN_COLLECTION_OPTIONS] as string[],
  }
}

const form = ref(createInitialForm())
const createdMember = ref<{ id: number; memberNo: string } | null>(null)
const formError = ref('')

watch(
  () => [form.value.same_address, form.value.address, form.value.province, form.value.city] as const,
  ([same, addr, prov, city]) => {
    if (same) {
      form.value.address_now = addr
      form.value.province_now = prov
      form.value.city_now = city
    }
  }
)

const provincesQuery = useQuery({
  queryKey: ['regions', 'provinces'],
  queryFn: () => memberService.listProvinces(),
  staleTime: Infinity,
})

const provincesList = computed(() => provincesQuery.data.value?.data ?? [])

const selectedProvinceCode = computed(
  () => provincesList.value.find((p) => p.name === form.value.province)?.code ?? ''
)

const regenciesQuery = useQuery({
  queryKey: ['regions', 'regencies', selectedProvinceCode],
  queryFn: () => memberService.listRegencies(selectedProvinceCode.value),
  enabled: computed(() => selectedProvinceCode.value.length > 0),
  staleTime: Infinity,
})

const regenciesList = computed(() => regenciesQuery.data.value?.data ?? [])

const selectedProvinceNowCode = computed(
  () => provincesList.value.find((p) => p.name === form.value.province_now)?.code ?? ''
)

const regenciesNowQuery = useQuery({
  queryKey: ['regions', 'regencies', selectedProvinceNowCode],
  queryFn: () => memberService.listRegencies(selectedProvinceNowCode.value),
  enabled: computed(() => selectedProvinceNowCode.value.length > 0 && !form.value.same_address),
  staleTime: Infinity,
})

const regenciesNowList = computed(() =>
  form.value.same_address ? regenciesList.value : (regenciesNowQuery.data.value?.data ?? [])
)

function onProvinceChange() {
  form.value.city = ''
}

function onProvinceNowChange() {
  form.value.city_now = ''
}

const isNumericIdentityType = computed(() =>
  ['KTP', 'SIM', 'NIP', 'Kartu Pelajar / Mahasiswa'].includes(form.value.identity_type)
)

watch(
  () => form.value.identity_type,
  () => {
    if (isNumericIdentityType.value && form.value.identity_no) {
      form.value.identity_no = form.value.identity_no.replace(/\D/g, '')
    }
  }
)

const ALLOWED_NAV_KEYS = new Set([
  'Backspace',
  'Delete',
  'Tab',
  'Escape',
  'Enter',
  'ArrowLeft',
  'ArrowRight',
  'ArrowUp',
  'ArrowDown',
  'Home',
  'End',
])

function blockNonDigitKey(event: KeyboardEvent, active = true) {
  if (!active) return
  if (event.ctrlKey || event.metaKey || event.altKey || ALLOWED_NAV_KEYS.has(event.key)) {
    return
  }
  if (!/^\d$/.test(event.key)) {
    event.preventDefault()
  }
}

function sanitizeDigits(event: Event, assign: (digits: string) => void, active = true) {
  const input = event.target as HTMLInputElement
  if (!active) {
    assign(input.value)
    return
  }
  const digits = input.value.replace(/\D/g, '')
  if (input.value !== digits) {
    input.value = digits
  }
  assign(digits)
}

watch(
  () => form.value.register_date,
  (newReg) => {
    if (newReg) {
      form.value.end_date = addYearsIso(newReg, 1)
    }
  }
)

const allLocationsSelected = computed({
  get: () => LOAN_LOCATION_OPTIONS.every((loc) => form.value.loan_locations.includes(loc)),
  set: (val: boolean) => {
    form.value.loan_locations = val ? [...LOAN_LOCATION_OPTIONS] : []
  },
})

const allCollectionsSelected = computed({
  get: () => LOAN_COLLECTION_OPTIONS.every((col) => form.value.loan_collection_types.includes(col)),
  set: (val: boolean) => {
    form.value.loan_collection_types = val ? [...LOAN_COLLECTION_OPTIONS] : []
  },
})

function resetForm(): void {
  form.value = createInitialForm()
  formError.value = ''
  activeCategoryTab.value = 'personal'
}

const createMutation = useMutation({
  mutationFn: () =>
    memberService.create({
      identity_type: form.value.identity_type,
      identity_no: form.value.identity_no.trim(),
      fullname: form.value.fullname.trim(),
      place_of_birth: form.value.place_of_birth.trim() || undefined,
      date_of_birth: form.value.date_of_birth || undefined,
      address: form.value.address.trim() || undefined,
      province: form.value.province.trim() || undefined,
      city: form.value.city.trim() || undefined,
      address_now: form.value.address_now.trim() || undefined,
      province_now: form.value.province_now.trim() || undefined,
      city_now: form.value.city_now.trim() || undefined,
      phone: form.value.phone.trim() || undefined,
      home_phone: form.value.home_phone.trim() || undefined,
      gender: form.value.gender,
      education_level: form.value.education_level || undefined,
      job_name: form.value.job_name.trim() || undefined,
      email: form.value.email.trim() || undefined,
      mother_name: form.value.mother_name.trim() || undefined,
      institution_name: form.value.institution_name.trim() || undefined,
      institution_address: form.value.institution_address.trim() || undefined,
      institution_phone: form.value.institution_phone.trim() || undefined,
      emergency_name: form.value.emergency_name.trim() || undefined,
      emergency_address: form.value.emergency_address.trim() || undefined,
      emergency_phone: form.value.emergency_phone.trim() || undefined,
      emergency_relation: form.value.emergency_relation.trim() || undefined,
      jenis_anggota_id: form.value.jenis_anggota_id,
      marital_status: form.value.marital_status || undefined,
      religion: form.value.religion || undefined,
      unit_kerja: form.value.unit_kerja.trim() || undefined,
      register_date: form.value.register_date || undefined,
      end_date: form.value.end_date || undefined,
      status_id: form.value.status_id,
      notes: form.value.notes.trim() || undefined,
      registration_fee: Number(form.value.registration_fee) || 0,
      is_paid: form.value.is_paid,
      loan_locations: form.value.loan_locations,
      loan_collection_types: form.value.loan_collection_types,
    }),
  onSuccess: (res) => {
    createdMember.value = { id: res.data.id, memberNo: res.data.member_no }
    toast.success('Anggota tersimpan', `${res.data.fullname} (${res.data.member_no}) berhasil didaftarkan.`)
    resetForm()
    queryClient.invalidateQueries({ queryKey: ['members'] })
    queryClient.invalidateQueries({ queryKey: ['member-renewals'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard-summary'] })
  },
  onError: (err) => {
    formError.value = err instanceof ApiClientError ? err.message : 'Gagal mendaftarkan anggota.'
  },
})

async function printCreatedCard(): Promise<void> {
  if (!createdMember.value) return
  try {
    const res = await adminMediaService.getMemberCardPrint(createdMember.value.id)
    printDialog.value?.open('member-card', 'Cetak Kartu Anggota', res.data)
  } catch (err) {
    formError.value = err instanceof ApiClientError ? err.message : 'Gagal memuat kartu anggota.'
  }
}
</script>

<template>
  <div class="space-y-5">
    <div
      v-if="formError"
      role="alert"
      class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
    >
      {{ formError }}
    </div>

    <div
      v-if="createdMember"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200"
    >
      <span>
        Pendaftaran anggota berhasil disimpan (Member Number: <strong class="font-mono">{{ createdMember.memberNo }}</strong>).
      </span>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 font-semibold text-white hover:bg-emerald-700"
        @click="printCreatedCard"
      >
        <Printer class="h-3.5 w-3.5" aria-hidden="true" />
        <span>Cetak Kartu Anggota</span>
      </button>
    </div>

    <form
      class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
      @submit.prevent="createMutation.mutate()"
    >
      <!-- Navigasi 3 Tab Kategori Data -->
      <div class="flex flex-wrap border-b border-slate-200 bg-slate-50/70 px-4 pt-3 dark:border-slate-800 dark:bg-slate-800/40">
        <button
          type="button"
          class="border-b-2 px-4 py-2.5 text-xs font-semibold transition"
          :class="
            activeCategoryTab === 'personal'
              ? 'border-[#008037] text-[#008037]'
              : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-400'
          "
          @click="activeCategoryTab = 'personal'"
        >
          1. Data Pribadi Anggota
        </button>
        <button
          type="button"
          class="border-b-2 px-4 py-2.5 text-xs font-semibold transition"
          :class="
            activeCategoryTab === 'institution'
              ? 'border-[#008037] text-[#008037]'
              : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-400'
          "
          @click="activeCategoryTab = 'institution'"
        >
          2. Data Pekerjaan / Perguruan Tinggi / Sekolah
        </button>
        <button
          type="button"
          class="border-b-2 px-4 py-2.5 text-xs font-semibold transition"
          :class="
            activeCategoryTab === 'membership'
              ? 'border-[#008037] text-[#008037]'
              : 'border-transparent text-slate-600 hover:text-slate-900 dark:text-slate-400'
          "
          @click="activeCategoryTab = 'membership'"
        >
          3. Data Keanggotaan &amp; Hak Pinjam
        </button>
      </div>

      <!-- TAB 1: DATA PRIBADI ANGGOTA (2 KOLOM) -->
      <div v-show="activeCategoryTab === 'personal'" class="p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Member Number</label>
            <input
              type="text"
              disabled
              readonly
              value="Otomatis terisi oleh sistem"
              class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-mono text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Nama Lengkap <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="form.fullname"
              type="text"
              required
              placeholder="Masukkan nama lengkap..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Jenis Identitas <span class="text-rose-500">*</span>
            </label>
            <select
              v-model="form.identity_type"
              required
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="KTP">KTP / NIK</option>
              <option value="SIM">SIM</option>
              <option value="Passport">Passport</option>
              <option value="Kartu Pelajar / Mahasiswa">Kartu Pelajar / Mahasiswa</option>
              <option value="NIP">NIP / Kartu Pegawai</option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Nomor Identitas <span class="text-rose-500">*</span>
            </label>
            <input
              :value="form.identity_no"
              type="text"
              :inputmode="isNumericIdentityType ? 'numeric' : 'text'"
              :maxlength="form.identity_type === 'KTP' ? 16 : undefined"
              required
              :placeholder="form.identity_type === 'KTP' ? 'Masukkan 16 digit NIK (angka saja)...' : 'Masukkan nomor identitas...'"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-mono outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              @keydown="blockNonDigitKey($event, isNumericIdentityType)"
              @input="sanitizeDigits($event, (val) => { form.identity_no = val }, isNumericIdentityType)"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tempat Lahir</label>
            <input
              v-model="form.place_of_birth"
              type="text"
              placeholder="Kota / Kabupaten kelahiran..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Tanggal Lahir <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="form.date_of_birth"
              type="date"
              required
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat</label>
            <input
              v-model="form.address"
              type="text"
              placeholder="Alamat sesuai kartu identitas..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Provinsi</label>
            <select
              v-model="form.province"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              @change="onProvinceChange"
            >
              <option value="">{{ provincesQuery.isLoading.value ? 'Memuat provinsi...' : '-- Pilih Provinsi --' }}</option>
              <option v-for="prov in provincesList" :key="prov.code" :value="prov.name">
                {{ prov.name }}
              </option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kabupaten/Kota</label>
            <select
              v-model="form.city"
              :disabled="!selectedProvinceCode || regenciesQuery.isLoading.value"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-950 dark:disabled:bg-slate-800"
            >
              <option value="">
                {{ !selectedProvinceCode ? '-- Pilih Provinsi Dahulu --' : regenciesQuery.isLoading.value ? 'Memuat kabupaten/kota...' : '-- Pilih Kabupaten/Kota --' }}
              </option>
              <option v-for="reg in regenciesList" :key="reg.code" :value="reg.name">
                {{ reg.name }}
              </option>
            </select>
          </div>

          <div class="md:col-span-2">
            <label class="inline-flex cursor-pointer items-center gap-2 py-1 text-xs font-medium text-slate-700 dark:text-slate-300">
              <input v-model="form.same_address" type="checkbox" class="rounded border-slate-300 text-[#008037]" />
              <span>Alamat tinggal sama dengan alamat Identitas</span>
            </label>
          </div>

          <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Tempat Tinggal Saat Ini</label>
            <input
              v-model="form.address_now"
              type="text"
              :disabled="form.same_address"
              placeholder="Alamat domisili saat ini..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-950 dark:disabled:bg-slate-800"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Provinsi Tinggal Sekarang</label>
            <select
              v-model="form.province_now"
              :disabled="form.same_address"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-950 dark:disabled:bg-slate-800"
              @change="onProvinceNowChange"
            >
              <option value="">{{ provincesQuery.isLoading.value ? 'Memuat provinsi...' : '-- Pilih Provinsi --' }}</option>
              <option v-for="prov in provincesList" :key="prov.code" :value="prov.name">
                {{ prov.name }}
              </option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kabupaten/Kota</label>
            <select
              v-model="form.city_now"
              :disabled="form.same_address || !selectedProvinceNowCode || regenciesNowQuery.isLoading.value"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-950 dark:disabled:bg-slate-800"
            >
              <option value="">
                {{ !selectedProvinceNowCode ? '-- Pilih Provinsi Dahulu --' : regenciesNowQuery.isLoading.value ? 'Memuat kabupaten/kota...' : '-- Pilih Kabupaten/Kota --' }}
              </option>
              <option v-for="reg in regenciesNowList" :key="reg.code" :value="reg.name">
                {{ reg.name }}
              </option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nomor Handphone</label>
            <input
              :value="form.phone"
              type="text"
              inputmode="numeric"
              placeholder="08xxxxxxxxxx"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              @keydown="blockNonDigitKey($event)"
              @input="sanitizeDigits($event, (val) => { form.phone = val })"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">No. Telepon</label>
            <input
              :value="form.home_phone"
              type="text"
              inputmode="numeric"
              placeholder="061xxxxxx"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              @keydown="blockNonDigitKey($event)"
              @input="sanitizeDigits($event, (val) => { form.home_phone = val })"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Jenis Kelamin <span class="text-rose-500">*</span>
            </label>
            <select
              v-model="form.gender"
              required
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="Laki-laki">Laki-laki</option>
              <option value="Perempuan">Perempuan</option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pendidikan</label>
            <select
              v-model="form.education_level"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="">-- Pilih Pendidikan --</option>
              <option value="SD">SD</option>
              <option value="SMP">SMP</option>
              <option value="SMA / SMK">SMA / SMK</option>
              <option value="D3">Diploma (D1/D2/D3)</option>
              <option value="S1">Sarjana (S1)</option>
              <option value="S2">Magister (S2)</option>
              <option value="S3">Doktor (S3)</option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Pekerjaan</label>
            <input
              v-model="form.job_name"
              type="text"
              placeholder="Peneliti, Dosen, Mahasiswa, dll..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Email</label>
            <input
              v-model="form.email"
              type="email"
              placeholder="nama@domain.com"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Ibu Kandung</label>
            <input
              v-model="form.mother_name"
              type="text"
              placeholder="Nama ibu kandung..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
        </div>
      </div>

      <!-- TAB 2: DATA PEKERJAAN / PERGURUAN TINGGI / SEKOLAH & KONTAK DARURAT (2 KOLOM) -->
      <div v-show="activeCategoryTab === 'institution'" class="space-y-6 p-5 sm:p-6">
        <div>
          <h3 class="mb-3 border-b border-slate-200 pb-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800">
            Data Pekerjaan / Perguruan Tinggi / Sekolah
          </h3>
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Institusi</label>
              <input
                v-model="form.institution_name"
                type="text"
                placeholder="Nama kantor / universitas / sekolah..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Telepon Institusi</label>
              <input
                :value="form.institution_phone"
                type="text"
                inputmode="numeric"
                placeholder="Nomor telepon institusi (angka saja)..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                @keydown="blockNonDigitKey($event)"
                @input="sanitizeDigits($event, (val) => { form.institution_phone = val })"
              />
            </div>
            <div class="md:col-span-2">
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Institusi</label>
              <input
                v-model="form.institution_address"
                type="text"
                placeholder="Alamat institusi..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              />
            </div>
          </div>
        </div>

        <div>
          <h3 class="mb-3 border-b border-slate-200 pb-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-slate-800">
            Dalam Keadaan Darurat Pihak yang Dapat Dihubungi
          </h3>
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Darurat</label>
              <input
                v-model="form.emergency_name"
                type="text"
                placeholder="Nama kontak darurat..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Status Hubungan Darurat</label>
              <input
                v-model="form.emergency_relation"
                type="text"
                placeholder="Orang Tua / Suami / Istri / Rekan..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Telp Darurat</label>
              <input
                :value="form.emergency_phone"
                type="text"
                inputmode="numeric"
                placeholder="No. telepon darurat (angka saja)..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
                @keydown="blockNonDigitKey($event)"
                @input="sanitizeDigits($event, (val) => { form.emergency_phone = val })"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Alamat Darurat</label>
              <input
                v-model="form.emergency_address"
                type="text"
                placeholder="Alamat kontak darurat..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: DATA KEANGGOTAAN & HAK PINJAM (2 KOLOM) -->
      <div v-show="activeCategoryTab === 'membership'" class="space-y-5 p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Jenis Anggota <span class="text-rose-500">*</span>
            </label>
            <select
              v-model.number="form.jenis_anggota_id"
              required
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option :value="1">Umum</option>
              <option :value="2">Mahasiswa/Pelajar</option>
              <option :value="3">Staff/Karyawan Kantor PPKS</option>
            </select>
            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
              Batas masa pinjam:
              <strong class="font-semibold text-slate-700 dark:text-slate-200">
                {{ form.jenis_anggota_id === 3 ? '14 hari (2 minggu)' : '3 hari' }}
              </strong>
            </p>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Status Perkawinan</label>
            <select
              v-model="form.marital_status"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="">-- Pilih Status --</option>
              <option value="Belum Kawin">Belum Kawin</option>
              <option value="Kawin">Kawin</option>
              <option value="Cerai">Cerai</option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Agama</label>
            <select
              v-model="form.religion"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option value="">-- Pilih Agama --</option>
              <option value="Islam">Islam</option>
              <option value="Kristen">Kristen</option>
              <option value="Katolik">Katolik</option>
              <option value="Hindu">Hindu</option>
              <option value="Buddha">Buddha</option>
              <option value="Konghucu">Konghucu</option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Unit Kerja</label>
            <input
              v-model="form.unit_kerja"
              type="text"
              placeholder="Divisi / Bagian / Fakultas..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tgl. Pendaftaran</label>
            <input
              v-model="form.register_date"
              type="date"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Masa Berlaku ({{ formatDmy(form.register_date) }} s.d {{ formatDmy(form.end_date) }})
            </label>
            <input
              v-model="form.end_date"
              type="date"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
              Status Anggota <span class="text-rose-500">*</span>
            </label>
            <select
              v-model.number="form.status_id"
              required
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            >
              <option :value="3">Aktif</option>
              <option :value="1">Baru / Pending</option>
              <option :value="5">Suspend</option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Biaya Pendaftaran (Rp)</label>
            <input
              v-model.number="form.registration_fee"
              type="number"
              min="0"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>

          <div class="md:col-span-2">
            <label class="inline-flex cursor-pointer items-center gap-2 py-1 text-xs font-medium text-slate-700 dark:text-slate-300">
              <input v-model="form.is_paid" type="checkbox" class="rounded border-slate-300 text-[#008037]" />
              <span>Apakah sudah membayar biaya pendaftaran ?</span>
            </label>
          </div>

          <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan Lain</label>
            <textarea
              v-model="form.notes"
              rows="2"
              placeholder="Catatan tambahan..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-950"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 border-t border-slate-200 pt-4 md:grid-cols-2 dark:border-slate-800">
          <div class="rounded-lg border border-slate-200 p-3.5 dark:border-slate-800">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
              <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">Lokasi Pinjam</span>
              <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-[#008037]">
                <input v-model="allLocationsSelected" type="checkbox" class="rounded border-slate-300 text-[#008037]" />
                <span>Select All</span>
              </label>
            </div>
            <div class="mt-2.5 space-y-2">
              <label
                v-for="loc in LOAN_LOCATION_OPTIONS"
                :key="loc"
                class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300"
              >
                <input v-model="form.loan_locations" type="checkbox" :value="loc" class="rounded border-slate-300 text-[#008037]" />
                <span>{{ loc }}</span>
              </label>
            </div>
          </div>

          <div class="rounded-lg border border-slate-200 p-3.5 dark:border-slate-800">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
              <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">Koleksi yang dapat dipinjam</span>
              <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-[#008037]">
                <input v-model="allCollectionsSelected" type="checkbox" class="rounded border-slate-300 text-[#008037]" />
                <span>Select All</span>
              </label>
            </div>
            <div class="mt-2.5 space-y-2">
              <label
                v-for="col in LOAN_COLLECTION_OPTIONS"
                :key="col"
                class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300"
              >
                <input v-model="form.loan_collection_types" type="checkbox" :value="col" class="rounded border-slate-300 text-[#008037]" />
                <span>{{ col }}</span>
              </label>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer Tombol Aksi -->
      <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/60 px-5 py-3.5 dark:border-slate-800 dark:bg-slate-800/30 sm:px-6">
        <div class="flex items-center gap-2">
          <button
            v-if="activeCategoryTab !== 'personal'"
            type="button"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            @click="activeCategoryTab = activeCategoryTab === 'membership' ? 'institution' : 'personal'"
          >
            Sebelumnya
          </button>
          <button
            v-if="activeCategoryTab !== 'membership'"
            type="button"
            class="rounded-lg border border-[#B3DFC5] bg-[#E6F4EC] px-3 py-1.5 text-xs font-semibold text-[#008037] hover:bg-[#D1EAD9] dark:border-blue-900 dark:bg-blue-950/40 dark:text-emerald-300"
            @click="activeCategoryTab = activeCategoryTab === 'personal' ? 'institution' : 'membership'"
          >
            Lanjut ke Tab Berikutnya
          </button>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            @click="resetForm"
          >
            <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
            <span>Reset</span>
          </button>
          <button
            type="submit"
            :disabled="createMutation.isPending.value"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#008037] px-4 py-2 text-xs font-semibold text-white hover:bg-[#006B2E] disabled:opacity-50"
          >
            <Loader2 v-if="createMutation.isPending.value" class="h-3.5 w-3.5 animate-spin" />
            <UserPlus v-else class="h-3.5 w-3.5" />
            <span>Simpan Anggota</span>
          </button>
        </div>
      </div>
    </form>

    <PrintPreviewDialog ref="printDialog" />
  </div>
</template>
