<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import AlertMessage from '@/components/AlertMessage.vue'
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
    message.value = readErrorMessage(error, 'Gagal masuk. Silakan periksa kembali kredensial Anda.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center px-6 py-12">
    <div class="w-full max-w-md">
      <div class="mb-8 text-center">
        <div
          class="mx-auto mb-4 flex size-12 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white"
          aria-hidden="true"
        >
          SI
        </div>
        <h1 class="text-xl font-semibold text-slate-900">Sistem Informasi Persetujuan Dokumen</h1>
        <p class="mt-1 text-sm text-slate-500">Masuk untuk melanjutkan</p>
      </div>

      <form
        class="space-y-5 rounded-2xl border border-slate-200 bg-white p-7 shadow-sm"
        novalidate
        @submit.prevent="handleSubmit"
      >
        <AlertMessage v-if="message">{{ message }}</AlertMessage>

        <FormField
          id="email"
          v-model="form.email"
          label="Surel"
          type="email"
          autocomplete="email"
          placeholder="nama@instansi.go.id"
          required
          :errors="errors.email"
        />

        <FormField
          id="password"
          v-model="form.password"
          label="Kata Sandi"
          type="password"
          autocomplete="current-password"
          placeholder="••••••••"
          required
          :errors="errors.password"
        />

        <button
          type="submit"
          class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
          :disabled="submitting"
        >
          {{ submitting ? 'Memproses…' : 'Masuk' }}
        </button>

        <p class="text-center text-sm text-slate-600">
          Belum punya akun?
          <RouterLink :to="{ name: 'register' }" class="font-medium text-indigo-600 hover:underline">
            Daftar sebagai pemohon
          </RouterLink>
        </p>
      </form>
    </div>
  </div>
</template>
