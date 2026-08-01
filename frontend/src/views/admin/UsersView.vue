<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'

import AppLayout from '@/layouts/AppLayout.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import EmptyState from '@/components/EmptyState.vue'
import FormField from '@/components/FormField.vue'
import ModalDialog from '@/components/ModalDialog.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { readErrorMessage, readValidationErrors } from '@/services/http'
import { masterDataApi, type UserInput } from '@/services/masterData'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { formatDate } from '@/utils/format'
import type { Paginated, User, UserRole } from '@/types'

const auth = useAuthStore()
const toast = useToastStore()

const result = ref<Paginated<User> | null>(null)
const loading = ref(true)
const error = ref('')

const filters = reactive({ q: '', role: '', page: 1 })

const editing = ref<User | null>(null)
const showForm = ref(false)
const deleting = ref<User | null>(null)
const saving = ref(false)
const errors = ref<Record<string, string[]>>({})

const roles: Array<{ value: UserRole; label: string; hint: string }> = [
  { value: 'pemohon', label: 'Pemohon Dokumen', hint: 'Mengajukan permohonan dan mengunggah dokumen' },
  { value: 'penilai', label: 'Penilai Dokumen', hint: 'Menilai permohonan dan menetapkan keputusan' },
  { value: 'admin', label: 'Administrator', hint: 'Mengelola master data dan pengguna' },
]

const roleTone: Record<string, string> = {
  pemohon: 'border-sky-200 bg-sky-50 text-sky-800',
  penilai: 'border-violet-200 bg-violet-50 text-violet-800',
  admin: 'border-slate-300 bg-slate-100 text-slate-800',
}

const form = reactive<UserInput>({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: '',
  institution: '',
  phone: '',
})

onMounted(load)

async function load(): Promise<void> {
  loading.value = true
  error.value = ''

  try {
    result.value = await masterDataApi.users({
      q: filters.q || undefined,
      role: filters.role || undefined,
      page: filters.page,
    })
  } catch (exception) {
    error.value = readErrorMessage(exception, 'Daftar pengguna gagal dimuat.')
  } finally {
    loading.value = false
  }
}

let debounce: ReturnType<typeof setTimeout> | undefined

watch(
  () => [filters.q, filters.role],
  () => {
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      filters.page = 1
      void load()
    }, 350)
  },
)

function openCreate(): void {
  editing.value = null
  errors.value = {}
  Object.assign(form, {
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: '',
    institution: '',
    phone: '',
  })
  showForm.value = true
}

function openEdit(user: User): void {
  editing.value = user
  errors.value = {}
  Object.assign(form, {
    name: user.name,
    email: user.email,
    // Dikosongkan berarti kata sandi lama dipertahankan.
    password: '',
    password_confirmation: '',
    role: user.role ?? '',
    institution: user.institution ?? '',
    phone: user.phone ?? '',
  })
  showForm.value = true
}

async function save(): Promise<void> {
  saving.value = true
  errors.value = {}

  try {
    const result = editing.value
      ? await masterDataApi.updateUser(editing.value.id, { ...form })
      : await masterDataApi.createUser({ ...form })

    toast.success(result.message)
    showForm.value = false
    await load()
  } catch (exception) {
    errors.value = readValidationErrors(exception)

    if (Object.keys(errors.value).length === 0) {
      toast.error(readErrorMessage(exception, 'Akun gagal disimpan.'))
    }
  } finally {
    saving.value = false
  }
}

async function remove(): Promise<void> {
  if (!deleting.value) {
    return
  }

  saving.value = true

  try {
    await masterDataApi.removeUser(deleting.value.id)
    toast.success('Akun pengguna dihapus.')
    deleting.value = null
    await load()
  } catch (exception) {
    // Pengaman di server menolak penghapusan administrator terakhir maupun
    // pengguna yang masih memiliki permohonan; alasannya ditampilkan apa adanya.
    toast.error(readErrorMessage(exception, 'Akun gagal dihapus.'))
    deleting.value = null
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppLayout>
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-semibold text-slate-900">Manajemen Pengguna</h1>
        <p class="mt-1 text-sm text-slate-600">
          Akun penilai dan administrator diterbitkan di sini; pemohon mendaftar sendiri lewat halaman
          pendaftaran.
        </p>
      </div>

      <button
        type="button"
        class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
        @click="openCreate"
      >
        Tambah Pengguna
      </button>
    </header>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
      <input
        v-model="filters.q"
        type="search"
        placeholder="Cari nama, surel, atau instansi"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 sm:col-span-2"
      />
      <select
        v-model="filters.role"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      >
        <option value="">Semua peran</option>
        <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
      </select>
    </div>

    <p v-if="error" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      {{ error }}
    </p>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
      <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-500">Memuat data…</div>

      <EmptyState v-else-if="!result?.data.length" title="Tidak ada pengguna yang cocok" />

      <template v-else>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
              <tr>
                <th class="px-4 py-3 font-medium">Nama</th>
                <th class="px-4 py-3 font-medium">Surel</th>
                <th class="px-4 py-3 font-medium">Instansi</th>
                <th class="px-4 py-3 font-medium">Peran</th>
                <th class="px-4 py-3 font-medium">Terdaftar</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="user in result.data" :key="user.id" class="hover:bg-slate-50">
                <td class="px-4 py-3 font-medium text-slate-900">
                  {{ user.name }}
                  <span v-if="user.id === auth.user?.id" class="ml-1 text-xs font-normal text-slate-400">
                    (Anda)
                  </span>
                </td>
                <td class="px-4 py-3 text-slate-600">{{ user.email }}</td>
                <td class="px-4 py-3 text-slate-600">{{ user.institution ?? '—' }}</td>
                <td class="px-4 py-3">
                  <span
                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                    :class="roleTone[user.role ?? ''] ?? 'border-slate-200 bg-slate-100 text-slate-700'"
                  >
                    {{ user.role_label ?? '—' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-slate-500">{{ formatDate(user.created_at) }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <button type="button" class="text-xs font-medium text-indigo-600 hover:underline" @click="openEdit(user)">
                    Ubah
                  </button>
                  <button
                    type="button"
                    class="ml-3 text-xs font-medium text-rose-600 hover:underline"
                    @click="deleting = user"
                  >
                    Hapus
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <PaginationBar :meta="result.meta" @change="(page) => ((filters.page = page), load())" />
      </template>
    </div>

    <ModalDialog
      :open="showForm"
      :title="editing ? 'Ubah Pengguna' : 'Tambah Pengguna'"
      :description="editing ? 'Kosongkan kata sandi bila tidak ingin menggantinya.' : undefined"
      @close="showForm = false"
    >
      <form class="space-y-4" novalidate @submit.prevent="save">
        <FormField id="name" v-model="form.name" label="Nama Lengkap" required :errors="errors.name" />
        <FormField id="email" v-model="form.email" label="Surel" type="email" required :errors="errors.email" />

        <div>
          <label for="role" class="mb-1.5 block text-sm font-medium text-slate-700">
            Peran <span class="text-rose-600">*</span>
          </label>
          <select
            id="role"
            v-model="form.role"
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm outline-none focus:ring-2"
            :class="
              errors.role
                ? 'border-rose-400 bg-rose-50 focus:border-rose-500 focus:ring-rose-200'
                : 'border-slate-300 bg-white focus:border-indigo-500 focus:ring-indigo-200'
            "
          >
            <option value="">Pilih peran</option>
            <option v-for="role in roles" :key="role.value" :value="role.value">
              {{ role.label }} — {{ role.hint }}
            </option>
          </select>
          <p v-for="text in errors.role" :key="text" class="mt-1.5 text-xs text-rose-600">{{ text }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField id="institution" v-model="form.institution" label="Instansi" :errors="errors.institution" />
          <FormField id="phone" v-model="form.phone" label="Nomor Telepon" :errors="errors.phone" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField
            id="password"
            v-model="form.password"
            label="Kata Sandi"
            type="password"
            :required="!editing"
            :errors="errors.password"
          />
          <FormField
            id="password_confirmation"
            v-model="form.password_confirmation"
            label="Konfirmasi Kata Sandi"
            type="password"
            :required="!editing"
          />
        </div>

        <p v-for="text in errors.user" :key="text" class="text-xs text-rose-600">{{ text }}</p>

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            @click="showForm = false"
          >
            Batal
          </button>
          <button
            type="submit"
            class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
            :disabled="saving"
          >
            {{ saving ? 'Menyimpan…' : 'Simpan' }}
          </button>
        </div>
      </form>
    </ModalDialog>

    <ConfirmDialog
      :open="deleting !== null"
      title="Hapus akun pengguna?"
      :description="`Akun ${deleting?.name ?? ''} akan dihapus permanen.`"
      confirm-label="Hapus"
      tone="danger"
      :busy="saving"
      @confirm="remove"
      @cancel="deleting = null"
    />
  </AppLayout>
</template>
