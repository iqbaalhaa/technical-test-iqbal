import { createRouter, createWebHistory } from 'vue-router'

import { useAuthStore } from '@/stores/auth'
import type { UserRole } from '@/types'

declare module 'vue-router' {
  interface RouteMeta {
    /** Halaman hanya untuk pengguna yang sudah masuk. */
    requiresAuth?: boolean
    /** Halaman hanya untuk tamu; pengguna yang sudah masuk dialihkan. */
    guestOnly?: boolean
    /** Peran yang diizinkan membuka halaman. Kosong berarti seluruh peran. */
    roles?: UserRole[]
    title?: string
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/masuk',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
      meta: { guestOnly: true, title: 'Masuk' },
    },
    {
      path: '/daftar',
      name: 'register',
      component: () => import('@/views/RegisterView.vue'),
      meta: { guestOnly: true, title: 'Daftar' },
    },
    {
      path: '/',
      name: 'dashboard',
      component: () => import('@/views/DashboardView.vue'),
      meta: { requiresAuth: true, title: 'Dashboard' },
    },
    {
      path: '/permohonan',
      name: 'applications.index',
      component: () => import('@/views/applications/ApplicationsView.vue'),
      meta: { requiresAuth: true, title: 'Permohonan' },
    },
    {
      path: '/permohonan/baru',
      name: 'applications.create',
      component: () => import('@/views/applications/ApplicationFormView.vue'),
      meta: { requiresAuth: true, roles: ['pemohon'], title: 'Permohonan Baru' },
    },
    {
      path: '/permohonan/:id(\\d+)',
      name: 'applications.detail',
      component: () => import('@/views/applications/ApplicationDetailView.vue'),
      meta: { requiresAuth: true, title: 'Detail Permohonan' },
    },
    {
      path: '/permohonan/:id(\\d+)/ubah',
      name: 'applications.edit',
      component: () => import('@/views/applications/ApplicationFormView.vue'),
      meta: { requiresAuth: true, roles: ['pemohon'], title: 'Ubah Permohonan' },
    },
    {
      path: '/antrean-penilaian',
      name: 'reviews.queue',
      component: () => import('@/views/reviews/ReviewQueueView.vue'),
      meta: { requiresAuth: true, roles: ['penilai'], title: 'Antrean Penilaian' },
    },
    {
      path: '/histori-penilaian',
      name: 'reviews.history',
      component: () => import('@/views/reviews/ReviewHistoryView.vue'),
      meta: { requiresAuth: true, roles: ['penilai', 'admin'], title: 'Histori Penilaian' },
    },
    {
      path: '/master/pengguna',
      name: 'master.users',
      component: () => import('@/views/admin/UsersView.vue'),
      meta: { requiresAuth: true, roles: ['admin'], title: 'Manajemen Pengguna' },
    },
    {
      path: '/master/jenis-dokumen',
      name: 'master.document-types',
      component: () => import('@/views/admin/DocumentTypesView.vue'),
      meta: { requiresAuth: true, roles: ['admin'], title: 'Master Jenis Dokumen' },
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/NotFoundView.vue'),
      meta: { title: 'Halaman Tidak Ditemukan' },
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // Pemulihan sesi perlu selesai lebih dahulu, jika tidak pengguna yang
  // sudah masuk akan terlempar ke halaman masuk saat menyegarkan halaman.
  await auth.restore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }

  const allowed = to.meta.roles

  if (allowed && allowed.length > 0 && (auth.role === null || !allowed.includes(auth.role))) {
    return { name: 'dashboard' }
  }

  return true
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} — SI Persetujuan Dokumen` : 'SI Persetujuan Dokumen'
})

export default router
