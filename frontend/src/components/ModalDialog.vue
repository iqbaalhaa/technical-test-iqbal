<script setup lang="ts">
import { onBeforeUnmount, onMounted, watch } from 'vue'
import { X, type LucideIcon } from '@lucide/vue'

const props = defineProps<{ open: boolean; title: string; description?: string; icon?: LucideIcon }>()
const emit = defineEmits<{ close: [] }>()

function handleEscape(event: KeyboardEvent): void {
  if (event.key === 'Escape' && props.open) {
    emit('close')
  }
}

onMounted(() => document.addEventListener('keydown', handleEscape))
onBeforeUnmount(() => {
  document.removeEventListener('keydown', handleEscape)
  document.body.style.removeProperty('overflow')
})

// Gulir halaman di belakang dikunci selama dialog terbuka.
watch(
  () => props.open,
  (open) => {
    document.body.style.overflow = open ? 'hidden' : ''
  },
)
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
        class="fixed inset-0 z-40 overflow-y-auto bg-gray-900/50 px-4 py-8 backdrop-blur-[2px] sm:py-12"
        role="dialog"
        aria-modal="true"
        @click.self="emit('close')"
      >
        <Transition
          appear
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="translate-y-2 scale-[0.98] opacity-0"
        >
          <div class="mx-auto w-full max-w-xl overflow-hidden rounded-xl bg-white shadow-overlay">
            <header class="flex items-start gap-3.5 border-b border-gray-100 px-6 py-5">
              <span
                v-if="icon"
                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700"
                aria-hidden="true"
              >
                <component :is="icon" :size="20" />
              </span>

              <div class="min-w-0 flex-1">
                <h2 class="text-[15px] font-semibold text-gray-900">{{ title }}</h2>
                <p v-if="description" class="mt-0.5 text-sm leading-relaxed text-gray-500">
                  {{ description }}
                </p>
              </div>

              <button
                type="button"
                class="-mt-1 -mr-1 shrink-0 rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                aria-label="Tutup dialog"
                @click="emit('close')"
              >
                <X :size="18" />
              </button>
            </header>

            <div class="px-6 py-6">
              <slot />
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
