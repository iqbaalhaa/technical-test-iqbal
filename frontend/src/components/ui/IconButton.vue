<script setup lang="ts">
import { computed } from 'vue'

type Tone = 'neutral' | 'brand' | 'danger'

const props = withDefaults(
  defineProps<{ label: string; tone?: Tone; disabled?: boolean }>(),
  { tone: 'neutral', disabled: false },
)

const tones: Record<Tone, string> = {
  neutral: 'text-gray-500 hover:bg-gray-100 hover:text-gray-900',
  brand: 'text-gray-500 hover:bg-brand-50 hover:text-brand-700',
  danger: 'text-gray-500 hover:bg-red-50 hover:text-red-700',
}

const classes = computed(() => [
  'group/icon relative inline-flex size-8 items-center justify-center rounded-lg transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-40',
  tones[props.tone],
])
</script>

<template>
  <!--
    Tombol aksi pada tabel hanya berisi ikon, sehingga namanya disediakan
    lewat aria-label untuk pembaca layar dan lewat tooltip untuk pengguna
    yang mengarahkan penunjuk.
  -->
  <button type="button" :class="classes" :disabled="disabled" :aria-label="label">
    <slot />

    <span
      class="pointer-events-none absolute -top-8 left-1/2 z-20 -translate-x-1/2 scale-95 whitespace-nowrap rounded-md bg-gray-900 px-2 py-1 text-[11px] font-medium text-white opacity-0 transition duration-150 group-hover/icon:scale-100 group-hover/icon:opacity-100"
      role="tooltip"
    >
      {{ label }}
    </span>
  </button>
</template>
