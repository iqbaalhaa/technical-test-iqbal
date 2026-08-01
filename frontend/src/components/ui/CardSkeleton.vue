<script setup lang="ts">
withDefaults(defineProps<{ count?: number }>(), { count: 4 })
</script>

<template>
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" role="status" aria-label="Memuat ringkasan">
    <div
      v-for="index in count"
      :key="index"
      class="rounded-xl border border-gray-200/80 bg-white p-5 shadow-card"
    >
      <div class="skeleton size-10 rounded-lg" :style="{ animationDelay: `${(index - 1) * 80}ms` }" />
      <div class="skeleton mt-4 h-7 w-20" :style="{ animationDelay: `${(index - 1) * 80}ms` }" />
      <div class="skeleton mt-2 h-3.5 w-28" :style="{ animationDelay: `${(index - 1) * 80}ms` }" />
    </div>
  </div>
</template>
