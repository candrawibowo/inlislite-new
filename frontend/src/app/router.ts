import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/features/auth/authStore'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      name: 'portal',
      component: () => import('@/features/portal/PortalView.vue'),
      meta: { title: 'INLISLite Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit' },
    },
    {
      path: '/opac',
      name: 'public-opac',
      component: () => import('@/features/portal/OpacView.vue'),
      meta: {
        title: 'OPAC - INLISLite Perpustakaan Pusat Penelitian Kelapa Sawit',
      },
    },
    {
      path: '/opac/:id',
      name: 'public-opac-detail',
      component: () => import('@/features/portal/OpacDetailView.vue'),
      meta: {
        title: 'Detail Katalog OPAC - INLISLite Perpustakaan Pusat Penelitian Kelapa Sawit',
      },
    },
    {
      path: '/layanan-digital',
      name: 'public-digital',
      component: () => import('@/features/portal/PortalServicePlaceholder.vue'),
      meta: {
        title: 'Layanan Koleksi Digital - INLISLite Portal Layanan',
        serviceTitle: 'Layanan Koleksi Digital',
        serviceDescription: 'Akses e-book, repositori PDF, dan konten digital perpustakaan.',
      },
    },
    {
      path: '/artikel',
      name: 'public-articles',
      component: () => import('@/features/portal/PortalServicePlaceholder.vue'),
      meta: {
        title: 'Artikel - INLISLite Portal Layanan',
        serviceTitle: 'Indeks Artikel',
        serviceDescription: 'Penelusuran indeks artikel jurnal, majalah, dan terbitan berkala.',
      },
    },
    {
      path: '/buku-tamu',
      name: 'public-guestbook',
      component: () => import('@/features/portal/PortalServicePlaceholder.vue'),
      meta: {
        title: 'Buku Tamu - INLISLite Portal Layanan',
        serviceTitle: 'Buku Tamu Pengunjung',
        serviceDescription: 'Pencatatan kunjungan harian anggota maupun non-anggota perpustakaan.',
      },
    },
    {
      path: '/baca-ditempat',
      name: 'public-read-on-location',
      component: () => import('@/features/portal/PortalServicePlaceholder.vue'),
      meta: {
        title: 'Baca Ditempat - INLISLite Portal Layanan',
        serviceTitle: 'Layanan Baca Ditempat',
        serviceDescription: 'Pencatatan pemanfaatan koleksi yang dibaca langsung di ruang layanan.',
      },
    },
    {
      path: '/pendaftaran-anggota',
      name: 'public-member-register',
      component: () => import('@/features/portal/PortalServicePlaceholder.vue'),
      meta: {
        title: 'Pendaftaran Anggota - INLISLite Portal Layanan',
        serviceTitle: 'Pendaftaran Anggota Mandiri',
        serviceDescription: 'Formulir pendaftaran anggota baru perpustakaan secara online.',
      },
    },
    {
      path: '/keanggotaan-online',
      name: 'public-member-portal',
      component: () => import('@/features/portal/PortalServicePlaceholder.vue'),
      meta: {
        title: 'Keanggotaan Online - INLISLite Portal Layanan',
        serviceTitle: 'Keanggotaan Online',
        serviceDescription: 'Portal mandiri untuk cek status keanggotaan, pinjaman aktif, dan jatuh tempo.',
      },
    },
    {
      path: '/statistik',
      name: 'public-statistics',
      component: () => import('@/features/portal/PortalServicePlaceholder.vue'),
      meta: {
        title: 'Statistik - INLISLite Portal Layanan',
        serviceTitle: 'Statistik Perpustakaan',
        serviceDescription: 'Ringkasan publik statistik koleksi, kunjungan, dan sirkulasi perpustakaan.',
      },
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/features/auth/LoginView.vue'),
      meta: { guestOnly: true, title: 'Masuk - INLISLite Back Office' },
    },
    {
      path: '/backoffice',
      component: () => import('@/components/AppShell.vue'),
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'dashboard',
          component: () => import('@/features/dashboard/DashboardView.vue'),
          meta: { title: 'Beranda - INLISLite Back Office' },
        },
        {
          path: 'acquisitions',
          name: 'acquisitions',
          component: () => import('@/features/acquisitions/AcquisitionsView.vue'),
          meta: { title: 'Akuisisi - INLISLite Back Office' },
        },
        {
          path: 'acquisitions/collections/create',
          name: 'collection-create',
          component: () => import('@/features/acquisitions/CollectionCreateView.vue'),
          meta: { title: 'Entri Koleksi Baru - INLISLite Back Office' },
        },
        {
          path: 'acquisitions/collections/:id',
          name: 'collection-detail',
          component: () => import('@/features/acquisitions/CollectionDetailView.vue'),
          meta: { title: 'Edit Koleksi & Bibliografis - INLISLite Back Office' },
        },
        {
          path: 'catalogs',
          name: 'catalogs',
          component: () => import('@/features/catalogs/CatalogsView.vue'),
          meta: { title: 'Katalog - INLISLite Back Office' },
        },
        {
          path: 'members',
          name: 'members',
          component: () => import('@/features/members/MembersView.vue'),
          meta: { title: 'Keanggotaan - INLISLite Back Office' },
        },
        {
          path: 'circulation',
          name: 'circulation',
          component: () => import('@/features/circulation/CirculationView.vue'),
          meta: { title: 'Sirkulasi - INLISLite Back Office' },
        },
        {
          path: 'guestbook',
          name: 'guestbook',
          component: () => import('@/features/guestbook/GuestbookView.vue'),
          meta: { title: 'Buku Tamu - INLISLite Back Office' },
        },
        {
          path: 'opac',
          name: 'opac',
          component: () => import('@/features/opac/OpacAdminView.vue'),
          meta: { title: 'OPAC - INLISLite Back Office' },
        },
        {
          path: 'digital',
          name: 'digital',
          component: () => import('@/features/digital/DigitalCollectionView.vue'),
          meta: { title: 'Layanan Koleksi Digital - INLISLite Back Office' },
        },
        {
          path: 'read-on-location',
          name: 'read-on-location',
          component: () => import('@/features/readonlocation/ReadOnLocationView.vue'),
          meta: { title: 'Baca Ditempat - INLISLite Back Office' },
        },
        {
          path: 'reports',
          name: 'reports',
          component: () => import('@/features/reports/ReportsSurveysView.vue'),
          meta: { title: 'Laporan - INLISLite Back Office' },
        },
        {
          path: 'administration',
          name: 'administration',
          component: () => import('@/features/admin/AdministrationView.vue'),
          meta: { title: 'Administrasi - INLISLite Back Office' },
        },
        {
          path: 'profile',
          name: 'profile',
          component: () => import('@/features/auth/ProfileView.vue'),
          meta: { title: 'Profil Petugas - INLISLite Back Office' },
        },
        {
          path: 'operations',
          redirect: { name: 'administration' },
        },
      ],
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.isInitialized) {
    await auth.initialize()
  }

  if (to.meta.title) {
    document.title = String(to.meta.title)
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }

  return true
})

export default router
