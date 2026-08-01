<script setup lang="ts">
import { computed } from 'vue'
import { CircleAlert, TriangleAlert } from '@lucide/vue'

import BaseButton from '@/components/ui/BaseButton.vue'

const props = withDefaults(
  defineProps<{
    open: boolean
    title: string
    description?: string
    confirmLabel?: string
    tone?: 'primary' | 'danger'
    busy?: boolean
  }>(),
  { confirmLabel: 'Lanjutkan', tone: 'primary', busy: false },
)

const emit = defineEmits<{ confirm: []; cancel: [] }>()

const isDanger = computed(() => props.tone === 'danger')
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="opacity-0"
    >
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 px-4 backdrop-blur-[2px]"
        role="alertdialog"
        aria-modal="true"
        @click.self="emit('cancel')"
      >
        <Transition
          appear
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="translate-y-2 scale-[0.98] opacity-0"
        >
          <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-overlay">
            <div class="flex items-start gap-3.5">
              <span
                class="flex size-10 shrink-0 items-center justify-center rounded-full"
                :class="isDanger ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-600'"
                aria-hidden="true"
              >
                <component :is="isDanger ? TriangleAlert : CircleAlert" :size="20" />
              </span>

              <div class="min-w-0">
                <h2 class="text-[15px] font-semibold text-gray-900">{{ title }}</h2>
                <p v-if="description" class="mt-1.5 text-sm leading-relaxed text-gray-600">
                  {{ description }}
                </p>
              </div>
            </div>

            <div class="mt-6 flex justify-end gap-2.5">
              <BaseButton variant="ghost" :disabled="busy" @click="emit('cancel')">Batal</BaseButton>
              <BaseButton
                :variant="isDanger ? 'danger' : 'primary'"
                :loading="busy"
                @click="emit('confirm')"
              >
                {{ confirmLabel }}
              </BaseButton>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
