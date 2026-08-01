<script setup lang="ts">
import { computed } from 'vue'

import AppLayout from '@/layouts/AppLayout.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

/**
 * Ringkasan sementara. Kartu berisi data sesungguhnya menyusul setelah
 * modul permohonan dan penilaian tersedia.
 */
const summary = computed(() => {
  switch (auth.role) {
    case 'pemohon':
      return {
        heading: 'Dashboard Pemohon',
        description: 'Ajukan permohonan dokumen kelayakan dan pantau perkembangan penilaiannya.',
        next: ['Membuat permohonan dokumen', 'Mengunggah berkas pendukung', 'Memantau riwayat revisi'],
      }
    case 'penilai':
      return {
        heading: 'Dashboard Penilai',
        description: 'Ambil permohonan dari antrean, berikan catatan, lalu tentukan keputusan.',
        next: ['Antrean permohonan masuk', 'Halaman penilaian berkas', 'Histori seluruh penilaian'],
      }
    case 'admin':
      return {
        heading: 'Dashboard Administrator',
        description: 'Kelola data pengguna, jenis dokumen, dan pantau kondisi sistem secara menyeluruh.',
        next: ['Manajemen data pengguna', 'Master data jenis dokumen', 'Ringkasan seluruh permohonan'],
      }
    default:
      return { heading: 'Dashboard', description: '', next: [] }
  }
})
</script>

<template>
  <AppLayout>
    <section class="mb-8">
      <h1 class="text-2xl font-semibold text-slate-900">{{ summary.heading }}</h1>
      <p class="mt-1 text-sm text-slate-600">{{ summary.description }}</p>
    </section>

    <div class="grid gap-6 lg:grid-cols-3">
      <article class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
        <h2 class="text-sm font-semibold text-slate-900">Menu yang akan tersedia</h2>
        <p class="mt-1 text-xs text-slate-500">
          Autentikasi dan pembatasan hak akses sudah aktif. Modul berikut menyusul pada tahap selanjutnya.
        </p>

        <ul class="mt-5 space-y-3">
          <li
            v-for="item in summary.next"
            :key="item"
            class="flex items-center gap-3 rounded-lg border border-dashed border-slate-300 px-4 py-3 text-sm text-slate-600"
          >
            <span class="size-1.5 shrink-0 rounded-full bg-slate-400" aria-hidden="true" />
            {{ item }}
          </li>
        </ul>
      </article>

      <aside class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-sm font-semibold text-slate-900">Akun Anda</h2>

        <dl class="mt-4 space-y-3 text-sm">
          <div>
            <dt class="text-xs text-slate-500">Nama</dt>
            <dd class="text-slate-800">{{ auth.user?.name }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Surel</dt>
            <dd class="text-slate-800">{{ auth.user?.email }}</dd>
          </div>
          <div v-if="auth.user?.institution">
            <dt class="text-xs text-slate-500">Instansi</dt>
            <dd class="text-slate-800">{{ auth.user.institution }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-500">Peran</dt>
            <dd>
              <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                {{ auth.user?.role_label }}
              </span>
            </dd>
          </div>
        </dl>

        <h3 class="mt-6 text-xs font-semibold text-slate-900">
          Hak akses ({{ auth.user?.permissions.length ?? 0 }})
        </h3>
        <ul class="mt-2 flex flex-wrap gap-1.5">
          <li
            v-for="permission in auth.user?.permissions"
            :key="permission"
            class="rounded bg-slate-100 px-2 py-1 font-mono text-[11px] text-slate-600"
          >
            {{ permission }}
          </li>
        </ul>
      </aside>
    </div>
  </AppLayout>
</template>
