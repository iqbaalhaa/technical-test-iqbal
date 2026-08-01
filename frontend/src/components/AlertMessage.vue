<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(defineProps<{ variant?: 'error' | 'info' | 'success' }>(), {
  variant: 'error',
})

const classes = computed(
  () =>
    ({
      error: 'border-rose-200 bg-rose-50 text-rose-800',
      info: 'border-sky-200 bg-sky-50 text-sky-800',
      success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    })[props.variant],
)
</script>

<template>
  <div class="rounded-lg border px-4 py-3 text-sm" :class="classes" role="alert">
    <slot />
  </div>
</template>
