<script setup lang="ts">
import { Search, X } from '@lucide/vue'

withDefaults(defineProps<{ placeholder?: string; label?: string }>(), {
  placeholder: 'Cari...',
  label: 'Pencarian',
})

const model = defineModel<string>({ required: true })
</script>

<template>
  <div class="relative">
    <Search
      :size="18"
      class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"
      aria-hidden="true"
    />
    <input
      v-model="model"
      type="search"
      :aria-label="label"
      :placeholder="placeholder"
      class="h-10 w-full rounded-lg border border-gray-300 bg-white pr-9 pl-10 text-sm text-gray-900 shadow-card transition placeholder:text-gray-400 hover:border-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none [&::-webkit-search-cancel-button]:hidden"
    />
    <button
      v-if="model"
      type="button"
      class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
      aria-label="Bersihkan pencarian"
      @click="model = ''"
    >
      <X :size="14" />
    </button>
  </div>
</template>
