<script setup lang="ts">
import { Inbox, type LucideIcon } from '@lucide/vue'

withDefaults(defineProps<{ title: string; description?: string; icon?: LucideIcon }>(), {
  icon: () => Inbox,
})
</script>

<template>
  <div class="flex flex-col items-center px-6 py-16 text-center">
    <span class="inline-flex size-12 items-center justify-center rounded-xl bg-gray-100 text-gray-400">
      <component :is="icon" :size="24" aria-hidden="true" />
    </span>

    <p class="mt-4 text-[15px] font-semibold text-gray-900">{{ title }}</p>
    <p v-if="description" class="mt-1.5 max-w-sm text-sm leading-relaxed text-gray-500">
      {{ description }}
    </p>

    <div class="mt-6 empty:hidden">
      <slot />
    </div>
  </div>
</template>
