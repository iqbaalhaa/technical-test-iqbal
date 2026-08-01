<script setup lang="ts">
import { computed } from 'vue'
import { CircleAlert, CircleCheck, Info, type LucideIcon } from '@lucide/vue'

const props = withDefaults(defineProps<{ variant?: 'error' | 'info' | 'success' }>(), {
  variant: 'error',
})

const styles: Record<string, { classes: string; icon: LucideIcon }> = {
  error: { classes: 'border-red-200 bg-red-50 text-red-800', icon: CircleAlert },
  info: { classes: 'border-blue-200 bg-blue-50 text-blue-800', icon: Info },
  success: { classes: 'border-emerald-200 bg-emerald-50 text-emerald-800', icon: CircleCheck },
}

const style = computed(() => styles[props.variant] ?? styles.error!)
</script>

<template>
  <div class="flex items-start gap-2.5 rounded-lg border px-4 py-3 text-sm" :class="style.classes" role="alert">
    <component :is="style.icon" :size="17" class="mt-px shrink-0" aria-hidden="true" />
    <div class="leading-relaxed"><slot /></div>
  </div>
</template>
