<script setup lang="ts">
import { ChevronDown, Filter, type LucideIcon } from '@lucide/vue'

withDefaults(
  defineProps<{
    label: string
    /** Ikon di kiri; bawaannya corong penyaring karena dipakai pada bilah filter. */
    icon?: LucideIcon | null
    hideLabel?: boolean
    errors?: string[]
    id?: string
  }>(),
  { icon: () => Filter, hideLabel: true },
)

const model = defineModel<string | number>({ required: true })
</script>

<template>
  <div>
    <label v-if="!hideLabel" :for="id" class="mb-1.5 block text-sm font-medium text-gray-700">
      {{ label }}
    </label>

    <div class="relative">
      <component
        :is="icon"
        v-if="icon"
        :size="18"
        class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"
        aria-hidden="true"
      />
      <select
        :id="id"
        v-model="model"
        :aria-label="hideLabel ? label : undefined"
        class="h-10 w-full appearance-none rounded-lg border bg-white pr-9 text-sm text-gray-900 shadow-card transition hover:border-gray-400 focus:ring-2 focus:outline-none"
        :class="[
          icon ? 'pl-10' : 'pl-3.5',
          errors?.length
            ? 'border-red-300 focus:border-red-500 focus:ring-red-100'
            : 'border-gray-300 focus:border-brand-500 focus:ring-brand-100',
        ]"
      >
        <slot />
      </select>
      <ChevronDown
        :size="16"
        class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-gray-400"
        aria-hidden="true"
      />
    </div>

    <p v-for="text in errors" :key="text" class="mt-1.5 text-xs text-red-600">{{ text }}</p>
  </div>
</template>
