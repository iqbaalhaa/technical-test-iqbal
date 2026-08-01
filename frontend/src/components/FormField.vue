<script setup lang="ts">
import { computed } from 'vue'
import { CircleAlert, type LucideIcon } from '@lucide/vue'

const props = defineProps<{
  id: string
  label: string
  type?: string
  placeholder?: string
  autocomplete?: string
  required?: boolean
  hint?: string
  icon?: LucideIcon
  errors?: string[]
}>()

const model = defineModel<string>({ required: true })
const invalid = computed(() => (props.errors?.length ?? 0) > 0)
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 flex items-center gap-1 text-sm font-medium text-gray-700">
      {{ label }}
      <span v-if="required" class="text-red-500" aria-hidden="true">*</span>
      <span v-if="required" class="sr-only">wajib diisi</span>
    </label>

    <div class="relative">
      <component
        :is="icon"
        v-if="icon"
        :size="18"
        class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-gray-400"
        aria-hidden="true"
      />
      <input
        :id="id"
        v-model="model"
        :type="type ?? 'text'"
        :placeholder="placeholder"
        :autocomplete="autocomplete"
        :required="required"
        :aria-invalid="invalid"
        :aria-describedby="invalid ? `${id}-error` : hint ? `${id}-hint` : undefined"
        class="h-10 w-full rounded-lg border bg-white text-sm text-gray-900 shadow-card transition placeholder:text-gray-400 focus:ring-2 focus:outline-none"
        :class="[
          icon ? 'pl-10' : 'pl-3.5',
          'pr-3.5',
          invalid
            ? 'border-red-300 focus:border-red-500 focus:ring-red-100'
            : 'border-gray-300 hover:border-gray-400 focus:border-brand-500 focus:ring-brand-100',
        ]"
      />
    </div>

    <p v-if="hint && !invalid" :id="`${id}-hint`" class="mt-1.5 text-xs text-gray-500">{{ hint }}</p>

    <p
      v-for="text in errors"
      :id="`${id}-error`"
      :key="text"
      class="mt-1.5 flex items-start gap-1 text-xs text-red-600"
    >
      <CircleAlert :size="13" class="mt-px shrink-0" aria-hidden="true" />
      {{ text }}
    </p>
  </div>
</template>
