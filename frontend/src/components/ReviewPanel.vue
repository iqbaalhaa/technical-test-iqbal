<script setup lang="ts">
import { ref } from 'vue'

import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { readErrorMessage, readValidationErrors } from '@/services/http'
import { reviewApi } from '@/services/reviews'
import { useToastStore } from '@/stores/toast'
import type { Application, ReviewDecision } from '@/types'

const props = defineProps<{ application: Application }>()
const emit = defineEmits<{ changed: [] }>()

const toast = useToastStore()

const note = ref('')
const decisionNote = ref('')
const decision = ref<ReviewDecision | ''>('')
const errors = ref<Record<string, string[]>>({})
const working = ref(false)
const confirming = ref(false)

const decisions: Array<{ value: ReviewDecision; label: string; hint: string }> = [
  { value: 'approved', label: 'Setujui', hint: 'Dokumen diterbitkan dan permohonan selesai.' },
  { value: 'revision_requested', label: 'Minta Revisi', hint: 'Berkas dikembalikan kepada pemohon untuk diperbaiki.' },
  { value: 'rejected', label: 'Tolak', hint: 'Permohonan ditolak dan tidak dapat diperbaiki lagi.' },
]

async function run(action: () => Promise<{ message: string }>): Promise<void> {
  working.value = true
  errors.value = {}

  try {
    const result = await action()
    toast.success(result.message)
    emit('changed')
  } catch (exception) {
    errors.value = readValidationErrors(exception)
    toast.error(readErrorMessage(exception, 'Aksi gagal dijalankan.'))
  } finally {
    working.value = false
    confirming.value = false
  }
}

async function submitNote(): Promise<void> {
  await run(async () => {
    const result = await reviewApi.addNote(props.application.id, note.value)
    note.value = ''

    return result
  })
}

async function submitDecision(): Promise<void> {
  if (decision.value === '') {
    return
  }

  await run(async () => {
    const result = await reviewApi.decide(props.application.id, decision.value as ReviewDecision, decisionNote.value)
    decision.value = ''
    decisionNote.value = ''

    return result
  })
}
</script>

<template>
  <section class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-6">
    <h2 class="text-sm font-semibold text-slate-900">Panel Penilaian</h2>

    <!-- Pengambilan berkas -->
    <div v-if="application.abilities?.claim" class="mt-4">
      <p class="mb-3 text-sm text-slate-600">
        Ambil permohonan ini untuk mulai menilai. Selama Anda memegangnya, penilai lain tidak dapat
        mengubahnya.
      </p>
      <button
        type="button"
        class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
        :disabled="working"
        @click="run(() => reviewApi.claim(application.id))"
      >
        Ambil untuk Dinilai
      </button>
    </div>

    <!-- Berkas sedang dipegang: catatan dan keputusan -->
    <template v-if="application.abilities?.comment || application.abilities?.decide">
      <form class="mt-4" novalidate @submit.prevent="submitNote">
        <label for="note" class="mb-1.5 block text-sm font-medium text-slate-700">
          Catatan Penilaian
        </label>
        <textarea
          id="note"
          v-model="note"
          rows="3"
          class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
          placeholder="Tulis catatan tanpa mengubah status permohonan"
        />
        <p v-for="text in errors.note" :key="text" class="mt-1.5 text-xs text-rose-600">{{ text }}</p>

        <button
          type="submit"
          class="mt-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-60"
          :disabled="working || note.trim().length < 5"
        >
          Simpan Catatan
        </button>
      </form>

      <div class="mt-6 border-t border-indigo-200 pt-5">
        <p class="mb-3 text-sm font-medium text-slate-700">Keputusan Penilaian</p>

        <div class="space-y-2">
          <label
            v-for="option in decisions"
            :key="option.value"
            class="flex cursor-pointer items-start gap-3 rounded-lg border bg-white px-3.5 py-3 transition"
            :class="decision === option.value ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200 hover:border-slate-300'"
          >
            <input v-model="decision" type="radio" :value="option.value" class="mt-0.5" />
            <span>
              <span class="block text-sm font-medium text-slate-800">{{ option.label }}</span>
              <span class="block text-xs text-slate-500">{{ option.hint }}</span>
            </span>
          </label>
        </div>
        <p v-for="text in errors.decision" :key="text" class="mt-1.5 text-xs text-rose-600">{{ text }}</p>

        <textarea
          v-model="decisionNote"
          rows="3"
          class="mt-3 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
          :placeholder="
            decision === 'approved'
              ? 'Catatan persetujuan (opsional)'
              : 'Alasan wajib diisi agar pemohon tahu apa yang harus dilakukan'
          "
        />
        <p v-for="text in errors.status" :key="text" class="mt-1.5 text-xs text-rose-600">{{ text }}</p>

        <button
          type="button"
          class="mt-3 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
          :disabled="working || decision === ''"
          @click="confirming = true"
        >
          Tetapkan Keputusan
        </button>

        <button
          v-if="application.abilities?.release"
          type="button"
          class="ml-2 mt-3 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-60"
          :disabled="working"
          @click="run(() => reviewApi.release(application.id))"
        >
          Lepas ke Antrean
        </button>
      </div>
    </template>

    <!-- Kewenangan administrator -->
    <div v-if="application.abilities?.force_release" class="mt-4">
      <p class="mb-3 text-sm text-slate-600">
        Permohonan ini sedang dipegang {{ application.reviewer?.name ?? 'seorang penilai' }}. Lepaskan
        kuncinya bila penilai tersebut tidak lagi menanganinya.
      </p>
      <button
        type="button"
        class="rounded-lg border border-orange-300 bg-white px-4 py-2.5 text-sm font-medium text-orange-700 transition hover:bg-orange-50 disabled:opacity-60"
        :disabled="working"
        @click="run(() => reviewApi.forceRelease(application.id))"
      >
        Lepas Kunci
      </button>
    </div>

    <ConfirmDialog
      :open="confirming"
      title="Tetapkan keputusan penilaian?"
      description="Keputusan persetujuan dan penolakan bersifat final dan tidak dapat diubah kembali."
      confirm-label="Tetapkan"
      :busy="working"
      @confirm="submitDecision"
      @cancel="confirming = false"
    />
  </section>
</template>
