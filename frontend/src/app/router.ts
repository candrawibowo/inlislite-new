import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/features/auth/authStore'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      name: 'portal',
      component: () => import('@/features/portal/PortalView.vue'),
      meta: { title: 'Iopri Library Portal Layanan Perpustakaan Pusat Penelitian Kelapa Sawit' },
    },
    {
      path: '/opac',
      name: 'public-opac',
      component: () => import('@/features/portal/OpacView.vue'),
      meta: {
        title: 'OPAC - Iopri Library Perpustakaan Pusat Penelitian Kelapa Sawit',
      },
    },
    {
      path: '/opac/:id',
      name: 'public-opac-detail',
      component: () => import('@/features/portal/OpacDetailView.vue'),
      meta: {
        title: 'Detail Katalog OPAC - Iopri Library Perpustakaan Pusat Penelitian Kelapa Sawit',
      },
    },
    {
      path: '/layanan-digital',
      name: 'public-digital',
      component: () => import('@/features/portal/DigitalCollectionPublicView.vue'),
      meta: {
        title: 'Layanan Koleksi Digital - Iopri Library Portal Layanan',
      },
    },
    {
      path: '/artikel',
      name: 'public-articles',
      component: () => import('@/features/portal/ArticlesPublicView.vue'),
      meta: {
        title: 'Artikel - Iopri Library Portal Layanan',
      },
    },
    {
      path: '/artikel/:id',
      name: 'public-article-detail',
      component: () => import('@/features/portal/ArticleDetailView.vue'),
      meta: {
        title: 'Detail Artikel - Iopri Library Portal Layanan',
      },
    },
    {
      path: '/buku-tamu',
      name: 'public-guestbook',
      component: () => import('@/features/portal/GuestbookPublicView.vue'),
      meta: {
        title: 'Buku Tamu - Iopri Library Portal Layanan',
      },
    },
    {
      path: '/baca-ditempat',
      name: 'public-read-on-location',
      component: () => import('@/features/portal/ReadOnLocationView.vue'),
      meta: {
        title: 'Baca Ditempat - Iopri Library Portal Layanan',
      },
    },
    {
      path: '/pendaftaran-anggota',
      name: 'public-member-register',
      component: () => import('@/features/portal/MemberRegistrationView.vue'),
      meta: {
        title: 'Pendaftaran Anggota - Iopri Library Portal Layanan',
      },
    },
    {
      path: '/keanggotaan-online',
      name: 'public-member-portal',
      component: () => import('@/features/portal/MemberPortalView.vue'),
      meta: {
        title: 'Keanggotaan Online - Iopri Library Portal Layanan',
      },
    },
    {
      path: '/statistik',
      name: 'public-statistics',
      component: () => import('@/features/portal/StatisticsPublicView.vue'),
      meta: {
        title: 'Statistik - Iopri Library Portal Layanan',
      },
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/features/auth/LoginView.vue'),
      meta: { guestOnly: true, title: 'Masuk - Iopri Library Back Office' },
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
          meta: { title: 'Beranda - Iopri Library Back Office' },
        },
        {
          path: 'acquisitions',
          name: 'acquisitions',
          component: () => import('@/features/acquisitions/AcquisitionsView.vue'),
          meta: { title: 'Akuisisi - Iopri Library Back Office' },
        },
        {
          path: 'acquisitions/collections/create',
          name: 'collection-create',
          component: () => import('@/features/acquisitions/CollectionCreateView.vue'),
          meta: { title: 'Entri Koleksi Baru - Iopri Library Back Office' },
        },
        {
          path: 'acquisitions/collections/:id',
          name: 'collection-detail',
          component: () => import('@/features/acquisitions/CollectionDetailView.vue'),
          meta: { title: 'Edit Koleksi & Bibliografis - Iopri Library Back Office' },
        },
        {
          path: 'catalogs',
          name: 'catalogs',
          component: () => import('@/features/catalogs/CatalogsView.vue'),
          meta: { title: 'Katalog - Iopri Library Back Office' },
        },
        {
          path: 'catalogs/:id',
          name: 'catalog-detail',
          component: () => import('@/features/catalogs/CatalogDetailView.vue'),
          meta: { title: 'Detail Katalog - Iopri Library Back Office' },
        },
        {
          path: 'members',
          name: 'members',
          component: () => import('@/features/members/MembersView.vue'),
          meta: { title: 'Keanggotaan - Iopri Library Back Office' },
        },
        {
          path: 'members/:id',
          name: 'member-detail',
          component: () => import('@/features/members/MemberDetailView.vue'),
          meta: { title: 'Detail & Koreksi Anggota - Iopri Library Back Office' },
        },
        {
          path: 'circulation',
          name: 'circulation',
          component: () => import('@/features/circulation/CirculationView.vue'),
          meta: { title: 'Sirkulasi - Iopri Library Back Office' },
        },
        {
          path: 'guestbook',
          name: 'guestbook',
          component: () => import('@/features/guestbook/GuestbookView.vue'),
          meta: { title: 'Buku Tamu - Iopri Library Back Office' },
        },
        {
          path: 'opac',
          name: 'opac',
          component: () => import('@/features/opac/OpacAdminView.vue'),
          meta: { title: 'OPAC - Iopri Library Back Office' },
        },
        {
          path: 'digital',
          name: 'digital',
          component: () => import('@/features/digital/DigitalCollectionView.vue'),
          meta: { title: 'Layanan Koleksi Digital - Iopri Library Back Office' },
        },
        {
          path: 'read-on-location',
          name: 'read-on-location',
          component: () => import('@/features/readonlocation/ReadOnLocationView.vue'),
          meta: { title: 'Baca Ditempat - Iopri Library Back Office' },
        },
        {
          path: 'reports',
          name: 'reports',
          component: () => import('@/features/reports/ReportsSurveysView.vue'),
          meta: { title: 'Laporan - Iopri Library Back Office' },
        },
        {
          path: 'administration',
          name: 'administration',
          component: () => import('@/features/admin/AdministrationView.vue'),
          meta: { title: 'Administrasi - Iopri Library Back Office' },
        },
        {
          path: 'profile',
          name: 'profile',
          component: () => import('@/features/auth/ProfileView.vue'),
          meta: { title: 'Profil Petugas - Iopri Library Back Office' },
        },
        {
          path: 'operations',
          redirect: { name: 'administration' },
        },
      ],
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/features/portal/NotFoundView.vue'),
      meta: { title: 'Tidak Ditemukan - Iopri Library' },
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
