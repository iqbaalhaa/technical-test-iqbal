<script setup lang="ts">
import { computed, ref } from 'vue'
import {
  BadgeCheck,
  CircleX,
  ClipboardCheck,
  FilePenLine,
  Gavel,
  HandGrab,
  MessageSquarePlus,
  Undo2,
  Unlock,
  type LucideIcon,
} from '@lucide/vue'

import BaseButton from '@/components/ui/BaseButton.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import { readErrorMessage, readValidationErrors } from '@/services/http'
import { reviewApi } from '@/services/reviews'
import { useNavigationStore } from '@/stores/navigation'
import { useToastStore } from '@/stores/toast'
import type { Application, ReviewDecision } from '@/types'

const props = defineProps<{ application: Application }>()
const emit = defineEmits<{ changed: [] }>()

const navigation = useNavigationStore()
const toast = useToastStore()

const note = ref('')
const decisionNote = ref('')
const decision = ref<ReviewDecision | ''>('')
const errors = ref<Record<string, string[]>>({})
const working = ref(false)
const confirming = ref(false)

const decisions: Array<{
  value: ReviewDecision
  label: string
  hint: string
  icon: LucideIcon
  classes: string
}> = [
  {
    value: 'approved',
    label: 'Setujui',
    hint: 'Dokumen diterbitkan dan permohonan dinyatakan selesai.',
    icon: BadgeCheck,
    classes: 'peer-checked:border-brand-400 peer-checked:bg-brand-50/70 peer-checked:ring-brand-100',
  },
  {
    value: 'revision_requested',
    label: 'Minta Revisi',
    hint: 'Berkas dikembalikan kepada pemohon untuk diperbaiki.',
    icon: FilePenLine,
    classes: 'peer-checked:border-orange-400 peer-checked:bg-orange-50/70 peer-checked:ring-orange-100',
  },
  {
    value: 'rejected',
    label: 'Tolak',
    hint: 'Permohonan ditolak dan tidak dapat diperbaiki lagi.',
    icon: CircleX,
    classes: 'peer-checked:border-red-400 peer-checked:bg-red-50/70 peer-checked:ring-red-100',
  },
]

const selected = computed(() => decisions.find((item) => item.value === decision.value) ?? null)
const noteRequired = computed(() => decision.value !== '' && decision.value !== 'approved')

async function run(action: () => Promise<{ message: string }>): Promise<void> {
  working.value = true
  errors.value = {}

  try {
    const outcome = await action()
    toast.success(outcome.message)
    emit('changed')

    // Mengambil, melepas, maupun memutuskan berkas semuanya menggeser isi
    // antrean dan meja penilai, sementara halamannya tidak berpindah.
    void navigation.refresh()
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
    const outcome = await reviewApi.addNote(props.application.id, note.value)
    note.value = ''

    return outcome
  })
}

async function submitDecision(): Promise<void> {
  if (decision.value === '') {
    return
  }

  await run(async () => {
    const outcome = await reviewApi.decide(
      props.application.id,
      decision.value as ReviewDecision,
      decisionNote.value,
    )
    decision.value = ''
    decisionNote.value = ''

    return outcome
  })
}
</script>

<template>
  <section class="overflow-hidden rounded-xl border border-brand-200 bg-white shadow-card">
    <header class="flex items-center gap-2.5 border-b border-brand-100 bg-brand-50/60 px-5 py-3.5">
      <span class="flex size-8 items-center justify-center rounded-lg bg-brand-600 text-white" aria-hidden="true">
        <ClipboardCheck :size="17" />
      </span>
      <h2 class="text-[15px] font-semibold text-brand-900">Panel Penilaian</h2>
    </header>

    <div class="px-5 py-5">
      <!-- Pengambilan berkas dari antrean -->
      <div v-if="application.abilities?.claim">
        <p class="text-sm leading-relaxed text-gray-600">
          Ambil permohonan ini untuk mulai menilai. Selama Anda memegangnya, penilai lain tidak dapat
          mengubahnya.
        </p>
        <BaseButton
          variant="primary"
          class="mt-4"
          block
          :loading="working"
          @click="run(() => reviewApi.claim(application.id))"
        >
          <template #icon><HandGrab :size="17" /></template>
          Ambil untuk Dinilai
        </BaseButton>
      </div>

      <!-- Berkas sedang dipegang: catatan dan keputusan -->
      <template v-if="application.abilities?.comment || application.abilities?.decide">
        <form novalidate @submit.prevent="submitNote">
          <label for="review-note" class="mb-1.5 block text-sm font-medium text-gray-700">
            Catatan Penilaian
          </label>
          <textarea
            id="review-note"
            v-model="note"
            rows="3"
            class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed text-gray-900 shadow-card transition placeholder:text-gray-400 hover:border-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none"
            placeholder="Tulis catatan tanpa mengubah status permohonan"
          />
          <p v-for="text in errors.note" :key="text" class="mt-1.5 text-xs text-red-600">{{ text }}</p>

          <BaseButton
            type="submit"
            variant="secondary"
            size="sm"
            class="mt-2.5"
            :disabled="working || note.trim().length < 5"
          >
            <template #icon><MessageSquarePlus :size="16" /></template>
            Simpan Catatan
          </BaseButton>
        </form>

        <div class="mt-6 border-t border-gray-100 pt-5">
          <p class="mb-3 text-sm font-medium text-gray-700">Keputusan Penilaian</p>

          <div class="space-y-2">
            <label v-for="option in decisions" :key="option.value" class="block cursor-pointer">
              <input v-model="decision" type="radio" :value="option.value" class="peer sr-only" />
              <span
                class="flex items-start gap-3 rounded-lg border border-gray-200 bg-white px-3.5 py-3 transition duration-150 hover:border-gray-300 peer-focus-visible:ring-2 peer-checked:ring-2"
                :class="option.classes"
              >
                <component :is="option.icon" :size="18" class="mt-0.5 shrink-0 text-gray-500" aria-hidden="true" />
                <span class="min-w-0">
                  <span class="block text-sm font-medium text-gray-900">{{ option.label }}</span>
                  <span class="block text-xs leading-relaxed text-gray-500">{{ option.hint }}</span>
                </span>
              </span>
            </label>
          </div>
          <p v-for="text in errors.decision" :key="text" class="mt-1.5 text-xs text-red-600">{{ text }}</p>

          <label for="decision-note" class="mt-4 mb-1.5 flex items-center gap-1 text-sm font-medium text-gray-700">
            Alasan Keputusan
            <span v-if="noteRequired" class="text-red-500" aria-hidden="true">*</span>
          </label>
          <textarea
            id="decision-note"
            v-model="decisionNote"
            rows="3"
            class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed text-gray-900 shadow-card transition placeholder:text-gray-400 hover:border-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none"
            :placeholder="
              noteRequired
                ? 'Wajib diisi agar pemohon tahu apa yang harus dilakukan'
                : 'Catatan persetujuan (opsional)'
            "
          />
          <p v-for="text in errors.status" :key="text" class="mt-1.5 text-xs text-red-600">{{ text }}</p>

          <div class="mt-4 flex flex-wrap gap-2.5">
            <BaseButton variant="primary" :disabled="working || decision === ''" @click="confirming = true">
              <template #icon><Gavel :size="17" /></template>
              Tetapkan Keputusan
            </BaseButton>

            <BaseButton
              v-if="application.abilities?.release"
              variant="secondary"
              :disabled="working"
              @click="run(() => reviewApi.release(application.id))"
            >
              <template #icon><Undo2 :size="16" /></template>
              Lepas ke Antrean
            </BaseButton>
          </div>
        </div>
      </template>

      <!-- Kewenangan administrator -->
      <div v-if="application.abilities?.force_release">
        <p class="text-sm leading-relaxed text-gray-600">
          Permohonan ini sedang dipegang {{ application.reviewer?.name ?? 'seorang penilai' }}. Lepaskan
          kuncinya bila penilai tersebut tidak lagi menanganinya.
        </p>
        <BaseButton
          variant="secondary"
          class="mt-4"
          :loading="working"
          @click="run(() => reviewApi.forceRelease(application.id))"
        >
          <template #icon><Unlock :size="16" /></template>
          Lepas Kunci
        </BaseButton>
      </div>
    </div>

    <ConfirmDialog
      :open="confirming"
      :title="`Tetapkan keputusan ${selected?.label ?? ''}?`"
      :description="
        decision === 'revision_requested'
          ? 'Permohonan dikembalikan kepada pemohon dan nomor revisinya bertambah.'
          : 'Keputusan persetujuan dan penolakan bersifat final serta tidak dapat diubah kembali.'
      "
      confirm-label="Tetapkan"
      :tone="decision === 'rejected' ? 'danger' : 'primary'"
      :busy="working"
      @confirm="submitDecision"
      @cancel="confirming = false"
    />
  </section>
</template>
