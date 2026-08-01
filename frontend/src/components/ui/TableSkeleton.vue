<script setup lang="ts">
withDefaults(defineProps<{ rows?: number; columns?: number }>(), { rows: 6, columns: 5 })
</script>

<template>
  <!--
    Kerangka baris dipakai alih-alih pemutar, supaya tinggi tabel tidak
    melompat saat data datang dan mata pembaca tetap pada tempatnya.
  -->
  <div class="divide-y divide-gray-100" role="status" aria-label="Memuat data">
    <div v-for="row in rows" :key="row" class="flex items-center gap-4 px-5 py-4">
      <div
        v-for="column in columns"
        :key="column"
        class="skeleton h-3.5"
        :class="column === 2 ? 'flex-[2]' : 'flex-1'"
        :style="{ animationDelay: `${(row - 1) * 60}ms` }"
      />
    </div>
  </div>
</template>
