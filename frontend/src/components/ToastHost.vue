<script setup lang="ts">
import { CircleAlert, CircleCheck, Info, X, type LucideIcon } from '@lucide/vue'

import { useToastStore } from '@/stores/toast'

const toast = useToastStore()

const styles: Record<string, { classes: string; icon: LucideIcon; iconColor: string }> = {
  success: {
    classes: 'border-emerald-200 bg-white',
    icon: CircleCheck,
    iconColor: 'text-emerald-600',
  },
  error: { classes: 'border-red-200 bg-white', icon: CircleAlert, iconColor: 'text-red-600' },
  info: { classes: 'border-blue-200 bg-white', icon: Info, iconColor: 'text-blue-600' },
}
</script>

<template>
  <div
    class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4 sm:top-4 sm:right-4 sm:bottom-auto sm:left-auto sm:items-end"
  >
    <TransitionGroup
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="translate-y-2 scale-95 opacity-0 sm:translate-x-3 sm:translate-y-0"
      leave-active-class="transition duration-150 ease-in"
      leave-to-class="scale-95 opacity-0"
      move-class="transition duration-200"
    >
      <div
        v-for="item in toast.items"
        :key="item.id"
        class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-overlay"
        :class="styles[item.variant]?.classes"
        role="status"
      >
        <component
          :is="styles[item.variant]?.icon"
          :size="18"
          class="mt-px shrink-0"
          :class="styles[item.variant]?.iconColor"
          aria-hidden="true"
        />
        <span class="flex-1 leading-relaxed text-gray-700">{{ item.message }}</span>
        <button
          type="button"
          class="-mt-0.5 -mr-1 shrink-0 rounded-md p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
          aria-label="Tutup pemberitahuan"
          @click="toast.dismiss(item.id)"
        >
          <X :size="14" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
