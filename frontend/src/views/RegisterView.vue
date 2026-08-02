<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowLeft, Building2, KeyRound, Mail, Phone, UserPlus } from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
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
    message.value = readErrorMessage(error, 'Pendaftaran gagal. Periksa kembali isian Anda.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="min-h-screen px-6 py-10 sm:py-16">
    <div class="mx-auto max-w-xl">
      <RouterLink
        :to="{ name: 'login' }"
        class="inline-flex items-center gap-1.5 rounded-lg text-sm font-medium text-brand-700 transition hover:text-brand-800"
      >
        <ArrowLeft :size="16" aria-hidden="true" />
        Kembali ke halaman masuk
      </RouterLink>

      <header class="mt-6">
        <h1 class="text-page font-semibold tracking-tight text-gray-900">Pendaftaran Pemohon</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-gray-500">
          Akun penilai dan administrator diterbitkan oleh administrator sistem, tidak melalui halaman ini.
        </p>
      </header>

      <form
        class="mt-8 rounded-xl border border-gray-200/80 bg-white shadow-card"
        novalidate
        @submit.prevent="handleSubmit"
      >
        <div class="space-y-5 px-6 py-6 sm:px-8">
          <AlertMessage v-if="message">{{ message }}</AlertMessage>

          <FormField
            id="name"
            v-model="form.name"
            label="Nama Lengkap"
            autocomplete="name"
            placeholder="Nama sesuai identitas"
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
              :icon="Mail"
              required
              :errors="errors.email"
            />
            <FormField
              id="phone"
              v-model="form.phone"
              label="Nomor Telepon"
              autocomplete="tel"
              placeholder="08xxxxxxxxxx"
              :icon="Phone"
              :errors="errors.phone"
            />
          </div>

          <FormField
            id="institution"
            v-model="form.institution"
            label="Instansi atau Perusahaan"
            autocomplete="organization"
            :icon="Building2"
            hint="Nama badan usaha yang Anda wakili, bila ada."
            :errors="errors.institution"
          />

          <div class="border-t border-gray-100 pt-5">
            <div class="grid gap-5 sm:grid-cols-2">
              <FormField
                id="password"
                v-model="form.password"
                label="Kata Sandi"
                type="password"
                autocomplete="new-password"
                :icon="KeyRound"
                hint="Minimal 8 karakter, memuat huruf dan angka."
                required
                :errors="errors.password"
              />
              <FormField
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Konfirmasi Kata Sandi"
                type="password"
                autocomplete="new-password"
                :icon="KeyRound"
                required
              />
            </div>
          </div>
        </div>

        <footer class="flex items-center justify-end gap-3 rounded-b-xl border-t border-gray-100 bg-gray-50/60 px-6 py-4 sm:px-8">
          <RouterLink :to="{ name: 'login' }">
            <BaseButton variant="ghost">Batal</BaseButton>
          </RouterLink>
          <BaseButton type="submit" variant="primary" :loading="submitting">
            <template #icon><UserPlus :size="17" /></template>
            {{ submitting ? 'Memproses' : 'Daftar' }}
          </BaseButton>
        </footer>
      </form>
    </div>
  </div>
</template>
