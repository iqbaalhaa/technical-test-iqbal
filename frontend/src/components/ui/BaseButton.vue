<script setup lang="ts">
import { computed } from 'vue'
import { LoaderCircle } from '@lucide/vue'

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger'
type Size = 'sm' | 'md'

const props = withDefaults(
  defineProps<{
    variant?: Variant
    size?: Size
    loading?: boolean
    disabled?: boolean
    type?: 'button' | 'submit'
    block?: boolean
  }>(),
  { variant: 'secondary', size: 'md', loading: false, disabled: false, type: 'button', block: false },
)

/*
 * Tinggi tombol dikunci pada dua ukuran saja supaya sederet tombol selalu
 * rata, dan area sentuhnya tetap nyaman pada layar sentuh.
 */
const sizes: Record<Size, string> = {
  sm: 'h-9 gap-1.5 px-3 text-[13px]',
  md: 'h-10 gap-2 px-4 text-sm',
}

const variants: Record<Variant, string> = {
  primary:
    'bg-brand-600 text-white shadow-card hover:bg-brand-700 active:bg-brand-800 disabled:bg-brand-600/50 disabled:shadow-none',
  secondary:
    'border border-gray-300 bg-white text-gray-700 shadow-card hover:border-gray-400 hover:bg-gray-50 active:bg-gray-100 disabled:bg-white disabled:text-gray-400',
  ghost: 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 active:bg-gray-200',
  // Tindakan merusak diberi warna sendiri agar tidak tertukar dengan tombol biasa.
  danger:
    'border border-red-200 bg-white text-red-700 shadow-card hover:border-red-300 hover:bg-red-50 active:bg-red-100 disabled:text-red-300',
}

const classes = computed(() => [
  'inline-flex select-none items-center justify-center rounded-lg font-medium transition-colors duration-150 disabled:cursor-not-allowed',
  sizes[props.size],
  variants[props.variant],
  props.block ? 'w-full' : '',
])
</script>

<template>
  <button :type="type" :class="classes" :disabled="disabled || loading">
    <LoaderCircle v-if="loading" :size="size === 'sm' ? 15 : 16" class="animate-spin" aria-hidden="true" />
    <slot v-else name="icon" />
    <slot />
  </button>
</template>
