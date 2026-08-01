<script setup lang="ts">
withDefaults(defineProps<{ title?: string; description?: string; flush?: boolean }>(), { flush: false })
</script>

<template>
  <!--
    Wadah baku untuk tabel dan daftar. Bagian kepala hanya muncul bila
    memang diisi, sehingga panel tanpa judul tidak menyisakan ruang kosong.
  -->
  <section class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-card">
    <header
      v-if="title || $slots.actions"
      class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4"
    >
      <div v-if="title">
        <h2 class="text-[15px] font-semibold text-gray-900">{{ title }}</h2>
        <p v-if="description" class="mt-0.5 text-sm text-gray-500">{{ description }}</p>
      </div>
      <div class="flex items-center gap-2">
        <slot name="actions" />
      </div>
    </header>

    <div :class="flush ? '' : 'px-5 py-4'">
      <slot />
    </div>

    <slot name="footer" />
  </section>
</template>
