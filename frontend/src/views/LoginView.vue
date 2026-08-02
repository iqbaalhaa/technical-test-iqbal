<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowRight, ClipboardCheck, KeyRound, Mail } from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import FormField from '@/components/FormField.vue'
import { readErrorMessage, readValidationErrors } from '@/services/http'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const errors = ref<Record<string, string[]>>({})
const message = ref('')
const submitting = ref(false)

async function handleSubmit(): Promise<void> {
  submitting.value = true
  errors.value = {}
  message.value = ''

  try {
    await auth.login({ ...form })

    const redirect = route.query.redirect
    await router.push(typeof redirect === 'string' ? redirect : { name: 'dashboard' })
  } catch (error) {
    errors.value = readValidationErrors(error)
    message.value = readErrorMessage(error, 'Gagal masuk. Periksa kembali surel dan kata sandi Anda.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="grid min-h-screen lg:grid-cols-[1fr_460px]">
    <!--
      Kolom kiri hanya tampil pada layar lebar. Isinya menjelaskan sistem
      sekilas, agar halaman masuk tidak berupa kotak melayang di ruang kosong.
    -->
    <section class="relative hidden overflow-hidden bg-brand-800 p-12 lg:flex lg:flex-col lg:justify-between">
      <div
        class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-brand-600/40 blur-3xl"
        aria-hidden="true"
      />
      <div
        class="pointer-events-none absolute -bottom-32 -left-16 size-80 rounded-full bg-brand-500/25 blur-3xl"
        aria-hidden="true"
      />

      <div class="relative flex items-center gap-3">
        <span class="flex size-11 items-center justify-center rounded-xl bg-white/15 backdrop-blur">
          <ClipboardCheck :size="22" class="text-white" aria-hidden="true" />
        </span>
        <div>
          <p class="text-sm font-semibold text-white">Sistem Informasi</p>
          <p class="text-sm text-brand-100">Persetujuan Dokumen</p>
        </div>
      </div>

      <div class="relative max-w-md">
        <h2 class="text-display font-semibold text-white">
          Pengelolaan permohonan dokumen kelayakan dalam satu alur yang tertelusur.
        </h2>
        <p class="mt-4 text-[15px] leading-relaxed text-brand-100">
          Setiap pengajuan, catatan penilaian, dan keputusan tercatat lengkap beserta pelakunya, dari
          pengajuan pertama sampai dokumen diterbitkan.
        </p>
      </div>

      <dl class="relative grid grid-cols-3 gap-6 border-t border-white/15 pt-6">
        <div>
          <dt class="text-xs text-brand-200">Tahapan</dt>
          <dd class="mt-1 text-lg font-semibold text-white">6 status</dd>
        </div>
        <div>
          <dt class="text-xs text-brand-200">Peran</dt>
          <dd class="mt-1 text-lg font-semibold text-white">3 tingkat</dd>
        </div>
        <div>
          <dt class="text-xs text-brand-200">Riwayat</dt>
          <dd class="mt-1 text-lg font-semibold text-white">Terekam</dd>
        </div>
      </dl>
    </section>

    <section class="flex items-center justify-center bg-white px-6 py-12 sm:px-10">
      <div class="w-full max-w-sm">
        <div class="mb-8 lg:hidden">
          <span class="mb-4 inline-flex size-11 items-center justify-center rounded-xl bg-brand-600">
            <ClipboardCheck :size="22" class="text-white" aria-hidden="true" />
          </span>
        </div>

        <h1 class="text-page font-semibold tracking-tight text-gray-900">Masuk</h1>
        <p class="mt-1.5 text-sm text-gray-500">Gunakan akun yang terdaftar pada sistem.</p>

        <form class="mt-8 space-y-5" novalidate @submit.prevent="handleSubmit">
          <AlertMessage v-if="message">{{ message }}</AlertMessage>

          <FormField
            id="email"
            v-model="form.email"
            label="Surel"
            type="email"
            autocomplete="email"
            placeholder="nama@instansi.go.id"
            :icon="Mail"
            required
            :errors="errors.email"
          />

          <FormField
            id="password"
            v-model="form.password"
            label="Kata Sandi"
            type="password"
            autocomplete="current-password"
            placeholder="Masukkan kata sandi"
            :icon="KeyRound"
            required
            :errors="errors.password"
          />

          <BaseButton type="submit" variant="primary" block :loading="submitting">
            <template #icon><ArrowRight :size="17" /></template>
            {{ submitting ? 'Memproses' : 'Masuk' }}
          </BaseButton>
        </form>

        <p class="mt-8 text-center text-sm text-gray-500">
          Belum punya akun?
          <RouterLink :to="{ name: 'register' }" class="font-medium text-brand-700 hover:underline">
            Daftar sebagai pemohon
          </RouterLink>
        </p>
      </div>
    </section>
  </div>
</template>
