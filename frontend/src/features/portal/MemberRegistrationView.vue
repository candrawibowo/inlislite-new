<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import ThemeToggleButton from '@/components/ThemeToggleButton.vue'
import IopriLogo from '@/components/IopriLogo.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import {
  ArrowLeft,
  ArrowRight,
  CheckCircle2,
  ClipboardCheck,
  IdCard,
  Printer,
  RefreshCw,
  ShieldCheck,
} from 'lucide-vue-next'
import {
  fetchRegistrationOptions,
  submitPublicRegistration,
  type RegistrationOptions,
  type RegistrationSuccessResult,
} from '@/services/publicRegistrationService'
import { memberService } from '@/services/memberService'
import { ApiClientError } from '@/services/apiClient'

type StepMode = 'rules' | 'form' | 'success'
const step = ref<StepMode>('rules')

const loadingOptions = ref(true)
const loadError = ref('')
const ruleIcons = [ClipboardCheck, IdCard, ShieldCheck]
const DEFAULT_RULES = [
  {
    title: 'Persyaratan Umum Pendaftaran Anggota',
    content:
      'Calon anggota wajib mengisi formulir pendaftaran sesuai data identitas resmi (KTP/SIM/Paspor/Kartu Pelajar/KTM) yang masih berlaku.',
  },
  {
    title: 'Verifikasi & Pengambilan Kartu Anggota',
    content:
      'Setelah registrasi online berhasil, status keanggotaan berada pada tahap menunggu verifikasi. Silakan menghubungi petugas layanan keanggotaan untuk verifikasi berkas dan pencetakan kartu anggota.',
  },
  {
    title: 'Hak & Kewajiban Anggota',
    content:
      'Anggota berhak meminjam koleksi sesuai kuota yang ditetapkan dan wajib menjaga serta mengembalikan koleksi tepat waktu sesuai peraturan Perpustakaan Pusat Penelitian Kelapa Sawit.',
  },
]
const options = ref<RegistrationOptions>({
  rules: [...DEFAULT_RULES],
  member_types: [],
  identity_types: [],
  education_levels: [],
  jobs: [],
  religions: [],
  marital_statuses: [],
  loan_locations: [],
  loan_collection_types: [],
})

const provinces = ref<Array<{ code: string; name: string }>>([])
const regencies = ref<Array<{ code: string; name: string }>>([])
const regenciesNow = ref<Array<{ code: string; name: string }>>([])

const selectedProvinceCode = ref('')
const selectedProvinceNowCode = ref('')
const sameAddress = ref(true)
const agreedStatement = ref(false)

const form = reactive({
  identity_type: 'KTP / NIK',
  identity_no: '',
  jenis_anggota_id: 1,
  password: '',
  email: '',
  fullname: '',
  mother_name: '',
  place_of_birth: '',
  date_of_birth: '',
  gender: 'Laki-laki',
  address: '',
  province: '',
  city: '',
  address_now: '',
  province_now: '',
  city_now: '',
  education_level: '',
  job_name: '',
  religion: '',
  marital_status: '',
  unit_kerja: '',
  home_phone: '',
  phone: '',
  institution_name: '',
  institution_address: '',
  institution_phone: '',
  loan_locations: [] as string[],
  loan_collection_types: [] as string[],
})

const submitting = ref(false)
const submitError = ref('')
const successResult = ref<RegistrationSuccessResult | null>(null)

const allLocationsSelected = computed(
  () =>
    options.value.loan_locations.length > 0 &&
    form.loan_locations.length === options.value.loan_locations.length,
)

const allCollectionsSelected = computed(
  () =>
    options.value.loan_collection_types.length > 0 &&
    form.loan_collection_types.length === options.value.loan_collection_types.length,
)

function toggleAllLocations(checked: boolean) {
  form.loan_locations = checked ? [...options.value.loan_locations] : []
}

function toggleAllCollections(checked: boolean) {
  form.loan_collection_types = checked ? [...options.value.loan_collection_types] : []
}

function sanitizeNumericInput(field: 'identity_no' | 'phone' | 'home_phone' | 'institution_phone') {
  if (field === 'identity_no' && !form.identity_type.includes('NIK') && !form.identity_type.includes('NIP')) {
    return
  }
  form[field] = form[field].replace(/\D+/g, '')
}

watch(selectedProvinceCode, async (code) => {
  const found = provinces.value.find((p) => p.code === code)
  form.province = found?.name ?? ''
  form.city = ''
  regencies.value = []
  if (code) {
    try {
      const res = await memberService.listRegencies(code)
      regencies.value = res.data
    } catch {
      regencies.value = []
    }
  }
})

watch(selectedProvinceNowCode, async (code) => {
  const found = provinces.value.find((p) => p.code === code)
  form.province_now = found?.name ?? ''
  form.city_now = ''
  regenciesNow.value = []
  if (code) {
    try {
      const res = await memberService.listRegencies(code)
      regenciesNow.value = res.data
    } catch {
      regenciesNow.value = []
    }
  }
})

async function loadInitial() {
  loadingOptions.value = true
  loadError.value = ''
  try {
    const [optRes, provRes] = await Promise.all([
      fetchRegistrationOptions(),
      memberService.listProvinces().catch(() => ({ data: [] })),
    ])
    options.value = {
      ...optRes.data,
      rules: optRes.data.rules?.length ? optRes.data.rules : [...DEFAULT_RULES],
    }
    provinces.value = provRes.data ?? []

    if (options.value.member_types.length > 0) {
      form.jenis_anggota_id = options.value.member_types[0]?.id ?? 1
    }
    form.loan_locations = [...options.value.loan_locations]
    form.loan_collection_types = [...options.value.loan_collection_types]
  } catch (err) {
    loadError.value =
      err instanceof ApiClientError
        ? err.message
        : 'Gagal memuat opsi pendaftaran dari server. Pastikan server API lokal berjalan.'
  } finally {
    loadingOptions.value = false
  }
}

async function handleSubmit() {
  submitError.value = ''
  if (!agreedStatement.value) {
    submitError.value = 'Silakan centang pernyataan persetujuan kebenaran data terlebih dahulu.'
    return
  }

  submitting.value = true
  try {
    const payload = {
      ...form,
      address_now: sameAddress.value ? form.address : form.address_now,
      province_now: sameAddress.value ? form.province : form.province_now,
      city_now: sameAddress.value ? form.city : form.city_now,
      password: form.password.trim() || null,
      email: form.email.trim() || null,
    }
    const res = await submitPublicRegistration(payload)
    successResult.value = res.data
    step.value = 'success'
    window.scrollTo({ top: 0, behavior: 'smooth' })
  } catch (err) {
    submitError.value =
      err instanceof ApiClientError ? err.message : 'Pendaftaran gagal disimpan. Periksa kembali isian Anda.'
  } finally {
    submitting.value = false
  }
}

function printSlip() {
  window.print()
}

function resetAll() {
  successResult.value = null
  submitError.value = ''
  agreedStatement.value = false
  form.identity_no = ''
  form.password = ''
  form.email = ''
  form.fullname = ''
  form.mother_name = ''
  form.place_of_birth = ''
  form.date_of_birth = ''
  form.address = ''
  form.phone = ''
  form.home_phone = ''
  step.value = 'rules'
}

onMounted(loadInitial)
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <!-- Header -->
    <header class="border-b border-slate-200 bg-white print:hidden dark:border-slate-800 dark:bg-slate-900">
      <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
        <RouterLink
          to="/"
          class="group flex items-center gap-3 rounded-lg transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#008037]"
          aria-label="Kembali ke halaman awal Iopri Library"
        >
          <IopriLogo size="md" class="transition-transform group-hover:scale-105" />
          <div>
            <p class="text-sm font-semibold leading-tight">Pendaftaran Anggota Mandiri</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
              Iopri Library • Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit
            </p>
          </div>
        </RouterLink>

        <div class="flex items-center gap-2">
          <ThemeToggleButton />
          <RouterLink
            to="/"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
          >
            <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
            Portal
          </RouterLink>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
      <div
        v-if="loadingOptions"
        class="rounded-2xl border border-slate-200 bg-white p-10 text-center shadow-xs dark:border-slate-800 dark:bg-slate-900"
      >
        <RefreshCw class="mx-auto h-7 w-7 animate-spin text-[#008037]" aria-hidden="true" />
        <p class="mt-3 text-sm text-slate-500">Memuat formulir pendaftaran...</p>
      </div>

      <!-- LANGKAH 1: Peraturan & Persyaratan (index.php) -->
      <section
        v-else-if="step === 'rules'"
        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="rounded-xl border border-[#B3DFC5] bg-[#E6F4EC]/70 p-4 text-xs text-blue-900 dark:border-[#008037]/30 dark:bg-emerald-500/10 dark:text-emerald-200">
          Klik
          <RouterLink to="/keanggotaan-online" class="font-bold underline hover:text-[#008037]">
            di sini
          </RouterLink>
          jika Anda telah terdaftar sebagai anggota, namun belum memiliki password akses layanan Keanggotaan Online.
        </div>

        <h1 class="mt-6 text-lg font-semibold tracking-tight">Ketentuan & Persyaratan Pendaftaran Anggota</h1>

        <div
          v-if="loadError"
          role="alert"
          class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200"
        >
          <span>{{ loadError }}</span>
          <button type="button" class="font-bold underline" @click="loadInitial">Muat Ulang</button>
        </div>

        <div class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
          <article v-for="(rule, idx) in options.rules" :key="idx" class="flex items-start gap-3.5 py-4">
            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E6F4EC] text-[#008037] dark:bg-emerald-500/15 dark:text-emerald-400">
              <component :is="ruleIcons[idx % ruleIcons.length]" class="h-4.5 w-4.5" aria-hidden="true" />
            </div>
            <div>
              <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ rule.title }}</h2>
              <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-400">{{ rule.content }}</p>
            </div>
          </article>
        </div>

        <div class="mt-6 flex justify-end">
          <button
            type="button"
            class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-amber-600"
            @click="step = 'form'"
          >
            Lanjutkan Registrasi
            <ArrowRight class="h-4 w-4" aria-hidden="true" />
          </button>
        </div>
      </section>

      <!-- LANGKAH 2: Form Pendaftaran Anggota (_form.php) -->
      <form
        v-else-if="step === 'form'"
        class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
        @submit.prevent="handleSubmit"
      >
        <div class="flex items-center justify-between border-b border-slate-200 pb-4 dark:border-slate-800">
          <div>
            <h1 class="text-lg font-semibold tracking-tight">Formulir Pendaftaran Anggota</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
              Kolom bertanda <span class="text-rose-500">*</span> wajib diisi.
            </p>
          </div>
          <button
            type="button"
            class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400"
            @click="step = 'rules'"
          >
            ← Kembali ke Ketentuan
          </button>
        </div>

        <div
          v-if="submitError"
          role="alert"
          class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
        >
          {{ submitError }}
        </div>

        <!-- Identitas & Akun -->
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="reg-idtype" class="block text-xs font-semibold">
              Jenis Identitas <span class="text-rose-500">*</span>
            </label>
            <select
              id="reg-idtype"
              v-model="form.identity_type"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option v-for="t in options.identity_types" :key="t" :value="t">{{ t }}</option>
            </select>
          </div>

          <div>
            <label for="reg-idno" class="block text-xs font-semibold">
              Nomor Identitas <span class="text-rose-500">*</span>
            </label>
            <input
              id="reg-idno"
              v-model="form.identity_no"
              type="text"
              required
              placeholder="Contoh: 127101..."
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              @input="sanitizeNumericInput('identity_no')"
            />
          </div>

          <div>
            <label for="reg-type" class="block text-xs font-semibold">
              Jenis Anggota <span class="text-rose-500">*</span>
            </label>
            <select
              id="reg-type"
              v-model.number="form.jenis_anggota_id"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option v-for="m in options.member_types" :key="m.id" :value="m.id">{{ m.name }}</option>
            </select>
          </div>

          <div>
            <label for="reg-pw" class="block text-xs font-semibold">
              Password Keanggotaan Online (min. 6 karakter)
            </label>
            <PasswordInput
              id="reg-pw"
              v-model="form.password"
              minlength="6"
              placeholder="Opsional untuk login mandiri"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <div>
            <label for="reg-name" class="block text-xs font-semibold">
              Nama Lengkap <span class="text-rose-500">*</span>
            </label>
            <input
              id="reg-name"
              v-model="form.fullname"
              type="text"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <div>
            <label for="reg-email" class="block text-xs font-semibold">Email</label>
            <input
              id="reg-email"
              v-model="form.email"
              type="email"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <div>
            <label for="reg-pob" class="block text-xs font-semibold">Tempat Lahir</label>
            <input
              id="reg-pob"
              v-model="form.place_of_birth"
              type="text"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <div>
            <label for="reg-dob" class="block text-xs font-semibold">
              Tanggal Lahir <span class="text-rose-500">*</span>
            </label>
            <input
              id="reg-dob"
              v-model="form.date_of_birth"
              type="date"
              required
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <div>
            <label for="reg-mother" class="block text-xs font-semibold">Ibu Kandung</label>
            <input
              id="reg-mother"
              v-model="form.mother_name"
              type="text"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <div>
            <p class="block text-xs font-semibold">Jenis Kelamin <span class="text-rose-500">*</span></p>
            <div class="mt-2 flex gap-4">
              <label v-for="jk in ['Laki-laki', 'Perempuan']" :key="jk" class="flex items-center gap-2 text-xs">
                <input v-model="form.gender" type="radio" :value="jk" class="accent-[#008037]" />
                {{ jk }}
              </label>
            </div>
          </div>
        </div>

        <!-- Alamat Identitas -->
        <div class="border-t border-slate-200 pt-5 dark:border-slate-800">
          <h2 class="text-sm font-semibold">Alamat Sesuai Identitas</h2>
          <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
              <label for="reg-addr" class="block text-xs font-semibold">Alamat</label>
              <textarea
                id="reg-addr"
                v-model="form.address"
                rows="2"
                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
            </div>

            <div>
              <label for="reg-prov" class="block text-xs font-semibold">Provinsi</label>
              <select
                id="reg-prov"
                v-model="selectedProvinceCode"
                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              >
                <option value="">Pilih Provinsi</option>
                <option v-for="p in provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
              </select>
            </div>

            <div>
              <label for="reg-city" class="block text-xs font-semibold">Kabupaten/Kota</label>
              <select
                id="reg-city"
                v-model="form.city"
                :disabled="regencies.length === 0"
                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800"
              >
                <option value="">Pilih Kabupaten/Kota</option>
                <option v-for="c in regencies" :key="c.code" :value="c.name">{{ c.name }}</option>
              </select>
            </div>
          </div>

          <label class="mt-4 inline-flex cursor-pointer items-center gap-2 text-xs font-medium">
            <input v-model="sameAddress" type="checkbox" class="accent-[#008037]" />
            Alamat tinggal sama dengan alamat Identitas
          </label>

          <div v-if="!sameAddress" class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
              <label for="reg-addr-now" class="block text-xs font-semibold">Alamat Tempat Tinggal Saat Ini</label>
              <textarea
                id="reg-addr-now"
                v-model="form.address_now"
                rows="2"
                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              />
            </div>

            <div>
              <label for="reg-prov-now" class="block text-xs font-semibold">Provinsi Tinggal Sekarang</label>
              <select
                id="reg-prov-now"
                v-model="selectedProvinceNowCode"
                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              >
                <option value="">Pilih Provinsi</option>
                <option v-for="p in provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
              </select>
            </div>

            <div>
              <label for="reg-city-now" class="block text-xs font-semibold">Kabupaten/Kota Tinggal Sekarang</label>
              <select
                id="reg-city-now"
                v-model="form.city_now"
                :disabled="regenciesNow.length === 0"
                class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800"
              >
                <option value="">Pilih Kabupaten/Kota</option>
                <option v-for="c in regenciesNow" :key="c.code" :value="c.name">{{ c.name }}</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Pendidikan, Pekerjaan, Kontak & Institusi -->
        <div class="grid gap-4 border-t border-slate-200 pt-5 sm:grid-cols-2 dark:border-slate-800">
          <div>
            <label for="reg-edu" class="block text-xs font-semibold">Pendidikan</label>
            <select
              id="reg-edu"
              v-model="form.education_level"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option value="">Pilih Pendidikan</option>
              <option v-for="e in options.education_levels" :key="e" :value="e">{{ e }}</option>
            </select>
          </div>

          <div>
            <label for="reg-job" class="block text-xs font-semibold">Pekerjaan</label>
            <select
              id="reg-job"
              v-model="form.job_name"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option value="">Pilih Pekerjaan</option>
              <option v-for="j in options.jobs" :key="j" :value="j">{{ j }}</option>
            </select>
          </div>

          <div>
            <label for="reg-rel" class="block text-xs font-semibold">Agama</label>
            <select
              id="reg-rel"
              v-model="form.religion"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option value="">Pilih Agama</option>
              <option v-for="r in options.religions" :key="r" :value="r">{{ r }}</option>
            </select>
          </div>

          <div>
            <label for="reg-mar" class="block text-xs font-semibold">Status Perkawinan</label>
            <select
              id="reg-mar"
              v-model="form.marital_status"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            >
              <option value="">Pilih Status</option>
              <option v-for="m in options.marital_statuses" :key="m" :value="m">{{ m }}</option>
            </select>
          </div>

          <div>
            <label for="reg-hp" class="block text-xs font-semibold">Nomor Handphone</label>
            <input
              id="reg-hp"
              v-model="form.phone"
              type="text"
              inputmode="numeric"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              @input="sanitizeNumericInput('phone')"
            />
          </div>

          <div>
            <label for="reg-tel" class="block text-xs font-semibold">No. Telepon</label>
            <input
              id="reg-tel"
              v-model="form.home_phone"
              type="text"
              inputmode="numeric"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              @input="sanitizeNumericInput('home_phone')"
            />
          </div>

          <div>
            <label for="reg-inst" class="block text-xs font-semibold">Nama Institusi / Perusahaan / Sekolah</label>
            <input
              id="reg-inst"
              v-model="form.institution_name"
              type="text"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>

          <div>
            <label for="reg-inst-tel" class="block text-xs font-semibold">Telepon Institusi</label>
            <input
              id="reg-inst-tel"
              v-model="form.institution_phone"
              type="text"
              inputmode="numeric"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
              @input="sanitizeNumericInput('institution_phone')"
            />
          </div>

          <div class="sm:col-span-2">
            <label for="reg-inst-addr" class="block text-xs font-semibold">Alamat Institusi</label>
            <textarea
              id="reg-inst-addr"
              v-model="form.institution_address"
              rows="2"
              class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#008037] dark:border-slate-700 dark:bg-slate-800"
            />
          </div>
        </div>

        <!-- Lokasi Pinjam & Koleksi yang dapat dipinjam -->
        <div class="grid gap-6 border-t border-slate-200 pt-5 sm:grid-cols-2 dark:border-slate-800">
          <div>
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold">Lokasi Pinjam</p>
              <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs">
                <input
                  type="checkbox"
                  :checked="allLocationsSelected"
                  class="accent-[#008037]"
                  @change="toggleAllLocations(($event.target as HTMLInputElement).checked)"
                />
                Select All
              </label>
            </div>
            <div class="mt-2 space-y-1.5">
              <label v-for="loc in options.loan_locations" :key="loc" class="flex items-center gap-2 text-xs">
                <input v-model="form.loan_locations" type="checkbox" :value="loc" class="accent-[#008037]" />
                {{ loc }}
              </label>
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold">Koleksi yang dapat dipinjam</p>
              <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs">
                <input
                  type="checkbox"
                  :checked="allCollectionsSelected"
                  class="accent-[#008037]"
                  @change="toggleAllCollections(($event.target as HTMLInputElement).checked)"
                />
                Select All
              </label>
            </div>
            <div class="mt-2 space-y-1.5">
              <label v-for="col in options.loan_collection_types" :key="col" class="flex items-center gap-2 text-xs">
                <input v-model="form.loan_collection_types" type="checkbox" :value="col" class="accent-[#008037]" />
                {{ col }}
              </label>
            </div>
          </div>
        </div>

        <!-- Pernyataan & Submit -->
        <div class="border-t border-slate-200 pt-5 dark:border-slate-800">
          <label class="flex cursor-pointer items-start gap-2 text-xs">
            <input v-model="agreedStatement" type="checkbox" class="mt-0.5 accent-[#008037]" />
            <span>
              Saya menyatakan bahwa data yang saya isikan di atas adalah benar dan siap mematuhi segala peraturan
              Perpustakaan Pusat Penelitian Kelapa Sawit.
            </span>
          </label>

          <div class="mt-5 flex items-center gap-3">
            <button
              type="submit"
              :disabled="submitting"
              class="rounded-xl bg-emerald-600 px-6 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:opacity-60"
            >
              {{ submitting ? 'Menyimpan...' : 'Simpan / Daftar' }}
            </button>
            <button
              type="button"
              class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
              @click="step = 'rules'"
            >
              Batal
            </button>
          </div>
        </div>
      </form>

      <!-- LANGKAH 3: Sukses Pendaftaran Anggota (view.php) -->
      <section
        v-else-if="successResult"
        class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
          <CheckCircle2 class="h-8 w-8" aria-hidden="true" />
        </div>
        <h1 class="mt-4 text-xl font-bold">{{ successResult.fullname }}</h1>
        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
          Anda telah terdaftar sebagai anggota <strong>Perpustakaan Pusat Penelitian Kelapa Sawit</strong> dengan nomor anggota:
        </p>

        <div class="mt-4 rounded-xl border border-dashed border-blue-300 bg-[#E6F4EC]/70 px-6 py-4 dark:border-[#008037]/40 dark:bg-emerald-500/10">
          <p class="font-mono text-2xl font-bold tracking-wider text-[#008037]">
            {{ successResult.member_no }}
          </p>
        </div>

        <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">
          Silakan menghubungi petugas layanan keanggotaan untuk verifikasi dan mendapatkan kartu anggota Anda.
        </p>

        <div class="mt-6 flex flex-wrap justify-center gap-3 print:hidden">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-amber-600"
            @click="printSlip"
          >
            <Printer class="h-4 w-4" aria-hidden="true" />
            Cetak
          </button>
          <button
            type="button"
            class="rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-700"
            @click="resetAll"
          >
            Selesai
          </button>
        </div>
      </section>
    </main>
  </div>
</template>
