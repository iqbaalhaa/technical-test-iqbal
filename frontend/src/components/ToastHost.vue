<script setup lang="ts">
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()

const styles: Record<string, string> = {
  success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
  error: 'border-rose-200 bg-rose-50 text-rose-800',
  info: 'border-sky-200 bg-sky-50 text-sky-800',
}
</script>

<template>
  <div class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4">
    <TransitionGroup
      enter-active-class="transition duration-200"
      enter-from-class="-translate-y-2 opacity-0"
      leave-active-class="transition duration-150"
      leave-to-class="opacity-0"
    >
      <div
        v-for="item in toast.items"
        :key="item.id"
        class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-lg border px-4 py-3 text-sm shadow-sm"
        :class="styles[item.variant]"
        role="status"
      >
        <span class="flex-1">{{ item.message }}</span>
        <button type="button" class="shrink-0 opacity-60 hover:opacity-100" @click="toast.dismiss(item.id)">
          &times;
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
