<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { CirclePlus, Save, SquarePen, Trash2, UserCog, Users, UsersRound } from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import DataPanel from '@/components/ui/DataPanel.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import FormField from '@/components/FormField.vue'
import IconButton from '@/components/ui/IconButton.vue'
import ModalDialog from '@/components/ModalDialog.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import SelectField from '@/components/ui/SelectField.vue'
import TableSkeleton from '@/components/ui/TableSkeleton.vue'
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
  { value: 'admin', label: 'Administrator', hint: 'Mengelola master data dan akun pengguna' },
]

/*
 * Peran bukan status permohonan, sehingga tidak boleh meminjam warna
 * semantiknya. Pembedanya dibuat berdasarkan kedalaman kewenangan: pemohon
 * sebagai pihak luar memakai abu netral, penilai memakai brand muda, dan
 * administrator memakai brand pekat. Violet sebelumnya berdiri sendiri di
 * luar palet mana pun.
 */
const roleTone: Record<string, string> = {
  pemohon: 'border-gray-200 bg-gray-50 text-gray-700',
  penilai: 'border-brand-200 bg-brand-50 text-brand-700',
  admin: 'border-brand-600 bg-brand-600 text-white',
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

const isFiltering = computed(() => filters.q !== '' || filters.role !== '')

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
    // Dikosongkan berarti kata sandi lama tetap dipertahankan.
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
    const outcome = editing.value
      ? await masterDataApi.updateUser(editing.value.id, { ...form })
      : await masterDataApi.createUser({ ...form })

    toast.success(outcome.message)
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
    /*
     * Pengaman di server menolak penghapusan administrator terakhir maupun
     * pengguna yang masih memiliki permohonan; alasannya ditampilkan apa adanya.
     */
    toast.error(readErrorMessage(exception, 'Akun gagal dihapus.'))
    deleting.value = null
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppLayout
    title="Manajemen Pengguna"
    description="Akun penilai dan administrator diterbitkan melalui halaman ini. Pemohon mendaftar sendiri lewat halaman pendaftaran."
    :breadcrumb="[{ label: 'Master Data' }, { label: 'Pengguna' }]"
  >
    <template #actions>
      <BaseButton variant="primary" size="sm" @click="openCreate">
        <template #icon><CirclePlus :size="16" /></template>
        <span class="hidden sm:inline">Tambah Pengguna</span>
        <span class="sm:hidden">Tambah</span>
      </BaseButton>
    </template>

    <AlertMessage v-if="error" class="mb-5">{{ error }}</AlertMessage>

    <DataPanel flush>
      <template #actions>
        <div class="grid w-full gap-2.5 sm:grid-cols-[minmax(0,1fr)_200px]">
          <SearchInput v-model="filters.q" placeholder="Cari nama, surel, atau instansi" />
          <SelectField v-model="filters.role" label="Saring peran" :icon="UsersRound">
            <option value="">Semua peran</option>
            <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
          </SelectField>
        </div>
      </template>

      <TableSkeleton v-if="loading" :columns="6" />

      <EmptyState
        v-else-if="!result?.data.length"
        :icon="Users"
        :title="isFiltering ? 'Tidak ada pengguna yang cocok' : 'Belum ada pengguna'"
        :description="
          isFiltering
            ? 'Coba ubah kata kunci pencarian atau pilih peran yang berbeda.'
            : 'Terbitkan akun penilai atau administrator untuk mulai menjalankan alur penilaian.'
        "
      >
        <BaseButton variant="primary" size="sm" @click="openCreate">
          <template #icon><CirclePlus :size="16" /></template>
          Tambah pengguna
        </BaseButton>
      </EmptyState>

      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-208 text-sm">
          <!--
            Kepala tabel sengaja tidak dibuat sticky. Pembungkus gulir mendatar di
            atasnya sudah menjadi scroll container tersendiri, sehingga offset sticky
            tidak diukur terhadap layar melainkan terhadap pembungkus itu: kepala
            tabel justru turun setinggi bilah atas dan menutupi baris pertama.
          -->
          <thead class="bg-gray-50">
            <tr class="border-b border-gray-200 text-left text-xs font-medium tracking-wide text-gray-500 uppercase">
              <th scope="col" class="px-5 py-3">Nama</th>
              <th scope="col" class="px-5 py-3">Surel</th>
              <th scope="col" class="px-5 py-3">Instansi</th>
              <th scope="col" class="px-5 py-3">Peran</th>
              <th scope="col" class="px-5 py-3">Terdaftar</th>
              <th scope="col" class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr
              v-for="user in result.data"
              :key="user.id"
              class="transition-colors duration-100 hover:bg-brand-50/40"
            >
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-2.5">
                  <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-[11px] font-semibold text-gray-600"
                    aria-hidden="true"
                  >
                    {{ user.name.split(' ').slice(0, 2).map((part) => part.charAt(0).toUpperCase()).join('') }}
                  </span>
                  <span class="font-medium text-gray-900">
                    {{ user.name }}
                    <span v-if="user.id === auth.user?.id" class="ml-1 text-xs font-normal text-gray-400">
                      (Anda)
                    </span>
                  </span>
                </div>
              </td>
              <td class="px-5 py-3.5 text-gray-600">{{ user.email }}</td>
              <td class="max-w-44 px-5 py-3.5">
                <span class="block truncate text-gray-600">{{ user.institution ?? '-' }}</span>
              </td>
              <td class="px-5 py-3.5">
                <span
                  class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                  :class="roleTone[user.role ?? ''] ?? 'border-gray-200 bg-gray-50 text-gray-700'"
                >
                  {{ user.role_label ?? '-' }}
                </span>
              </td>
              <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 tabular">{{ formatDate(user.created_at) }}</td>
              <td class="px-5 py-3.5">
                <div class="flex items-center justify-end gap-0.5">
                  <IconButton label="Ubah pengguna" tone="brand" @click="openEdit(user)">
                    <SquarePen :size="16" />
                  </IconButton>
                  <IconButton label="Hapus pengguna" tone="danger" @click="deleting = user">
                    <Trash2 :size="16" />
                  </IconButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <template v-if="result?.data.length && !loading" #footer>
        <PaginationBar :meta="result.meta" @change="(page) => ((filters.page = page), load())" />
      </template>
    </DataPanel>

    <ModalDialog
      :open="showForm"
      :title="editing ? 'Ubah Pengguna' : 'Tambah Pengguna'"
      :description="editing ? 'Kosongkan kata sandi bila tidak ingin menggantinya.' : 'Akun langsung aktif setelah disimpan.'"
      :icon="editing ? SquarePen : UserCog"
      @close="showForm = false"
    >
      <form class="space-y-5" novalidate @submit.prevent="save">
        <FormField id="name" v-model="form.name" label="Nama Lengkap" required :errors="errors.name" />
        <FormField id="email" v-model="form.email" label="Surel" type="email" required :errors="errors.email" />

        <SelectField id="role" v-model="form.role" label="Peran" :hide-label="false" :icon="null" :errors="errors.role">
          <option value="">Pilih peran</option>
          <option v-for="role in roles" :key="role.value" :value="role.value">
            {{ role.label }} - {{ role.hint }}
          </option>
        </SelectField>

        <div class="grid gap-5 sm:grid-cols-2">
          <FormField id="institution" v-model="form.institution" label="Instansi" :errors="errors.institution" />
          <FormField id="phone" v-model="form.phone" label="Nomor Telepon" :errors="errors.phone" />
        </div>

        <div class="grid gap-5 border-t border-gray-100 pt-5 sm:grid-cols-2">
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

        <AlertMessage v-if="errors.user">{{ errors.user[0] }}</AlertMessage>

        <div class="flex justify-end gap-2.5 border-t border-gray-100 pt-5">
          <BaseButton variant="ghost" @click="showForm = false">Batal</BaseButton>
          <BaseButton type="submit" variant="primary" :loading="saving">
            <template #icon><Save :size="16" /></template>
            Simpan
          </BaseButton>
        </div>
      </form>
    </ModalDialog>

    <ConfirmDialog
      :open="deleting !== null"
      title="Hapus akun pengguna?"
      :description="`Akun ${deleting?.name ?? ''} akan dihapus permanen dan tidak dapat dipulihkan.`"
      confirm-label="Hapus Akun"
      tone="danger"
      :busy="saving"
      @confirm="remove"
      @cancel="deleting = null"
    />
  </AppLayout>
</template>
