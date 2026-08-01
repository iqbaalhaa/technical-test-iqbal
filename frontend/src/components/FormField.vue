<script setup lang="ts">
defineProps<{
  id: string
  label: string
  type?: string
  placeholder?: string
  autocomplete?: string
  required?: boolean
  errors?: string[]
}>()

const model = defineModel<string>({ required: true })
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-medium text-slate-700">
      {{ label }}
      <span v-if="required" class="text-rose-600">*</span>
    </label>

    <input
      :id="id"
      v-model="model"
      :type="type ?? 'text'"
      :placeholder="placeholder"
      :autocomplete="autocomplete"
      :aria-invalid="errors && errors.length > 0"
      class="w-full rounded-lg border px-3.5 py-2.5 text-sm outline-none transition focus:ring-2"
      :class="
        errors && errors.length > 0
          ? 'border-rose-400 bg-rose-50 focus:border-rose-500 focus:ring-rose-200'
          : 'border-slate-300 bg-white focus:border-indigo-500 focus:ring-indigo-200'
      "
    />

    <p v-for="message in errors" :key="message" class="mt-1.5 text-xs text-rose-600">
      {{ message }}
    </p>
  </div>
</template>
