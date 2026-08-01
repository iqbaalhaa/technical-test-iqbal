<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'

import AlertMessage from '@/components/AlertMessage.vue'
import FormField from '@/components/FormField.vue'
import { readErrorMessage, readValidationErrors } from '@/services/http'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  name: '',
  email: '',
  institution: '',
  phone: '',
  password: '',
  password_confirmation: '',
})

const errors = ref<Record<string, string[]>>({})
const message = ref('')
const submitting = ref(false)

async function handleSubmit(): Promise<void> {
  submitting.value = true
  errors.value = {}
  message.value = ''

  try {
    await auth.register({ ...form })
    await router.push({ name: 'dashboard' })
  } catch (error) {
    errors.value = readValidationErrors(error)
    message.value = readErrorMessage(error, 'Pendaftaran gagal. Silakan periksa kembali isian Anda.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center px-6 py-12">
    <div class="w-full max-w-xl">
      <div class="mb-8 text-center">
        <h1 class="text-xl font-semibold text-slate-900">Pendaftaran Pemohon</h1>
        <p class="mt-1 text-sm text-slate-500">
          Akun penilai dan administrator diterbitkan oleh administrator sistem
        </p>
      </div>

      <form
        class="space-y-5 rounded-2xl border border-slate-200 bg-white p-7 shadow-sm"
        novalidate
        @submit.prevent="handleSubmit"
      >
        <AlertMessage v-if="message">{{ message }}</AlertMessage>

        <FormField
          id="name"
          v-model="form.name"
          label="Nama Lengkap"
          autocomplete="name"
          required
          :errors="errors.name"
        />

        <div class="grid gap-5 sm:grid-cols-2">
          <FormField
            id="email"
            v-model="form.email"
            label="Surel"
            type="email"
            autocomplete="email"
            required
            :errors="errors.email"
          />
          <FormField
            id="phone"
            v-model="form.phone"
            label="Nomor Telepon"
            autocomplete="tel"
            placeholder="08xxxxxxxxxx"
            :errors="errors.phone"
          />
        </div>

        <FormField
          id="institution"
          v-model="form.institution"
          label="Instansi atau Perusahaan"
          autocomplete="organization"
          :errors="errors.institution"
        />

        <div class="grid gap-5 sm:grid-cols-2">
          <FormField
            id="password"
            v-model="form.password"
            label="Kata Sandi"
            type="password"
            autocomplete="new-password"
            required
            :errors="errors.password"
          />
          <FormField
            id="password_confirmation"
            v-model="form.password_confirmation"
            label="Konfirmasi Kata Sandi"
            type="password"
            autocomplete="new-password"
            required
          />
        </div>

        <p class="text-xs text-slate-500">Kata sandi minimal 8 karakter serta memuat huruf dan angka.</p>

        <button
          type="submit"
          class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
          :disabled="submitting"
        >
          {{ submitting ? 'Memproses…' : 'Daftar' }}
        </button>

        <p class="text-center text-sm text-slate-600">
          Sudah punya akun?
          <RouterLink :to="{ name: 'login' }" class="font-medium text-indigo-600 hover:underline">
            Masuk di sini
          </RouterLink>
        </p>
      </form>
    </div>
  </div>
</template>
