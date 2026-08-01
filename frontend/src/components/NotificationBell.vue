<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import AppIcon from '@/components/AppIcon.vue'
import { useNotificationStore } from '@/stores/notifications'
import { formatDateTime } from '@/utils/format'
import type { AppNotification } from '@/services/notifications'

const notifications = useNotificationStore()
const router = useRouter()
const open = ref(false)
const root = ref<HTMLElement | null>(null)

onMounted(() => {
  void notifications.refresh()
  document.addEventListener('click', handleOutside)
})

onBeforeUnmount(() => document.removeEventListener('click', handleOutside))

function handleOutside(event: MouseEvent): void {
  if (root.value && !root.value.contains(event.target as Node)) {
    open.value = false
  }
}

function toggle(): void {
  open.value = !open.value

  if (open.value) {
    void notifications.refresh()
  }
}

async function openItem(item: AppNotification): Promise<void> {
  open.value = false

  if (!item.is_read) {
    await notifications.markAsRead(item.id)
  }

  if (item.application_id !== null) {
    await router.push({ name: 'applications.detail', params: { id: item.application_id } })
  }
}
</script>

<template>
  <div ref="root" class="relative">
    <button
      type="button"
      class="relative rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
      :aria-label="`Pemberitahuan${notifications.unread ? `, ${notifications.unread} belum dibaca` : ''}`"
      :aria-expanded="open"
      @click="toggle"
    >
      <AppIcon name="bell" :size="20" />
      <span
        v-if="notifications.hasUnread"
        class="absolute -top-0.5 -right-0.5 flex min-w-[18px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-semibold text-white"
      >
        {{ notifications.unread > 99 ? '99+' : notifications.unread }}
      </span>
    </button>

    <div
      v-if="open"
      class="absolute right-0 z-30 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg sm:w-96"
    >
      <header class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
        <p class="text-sm font-semibold text-slate-900">Pemberitahuan</p>
        <button
          v-if="notifications.hasUnread"
          type="button"
          class="text-xs font-medium text-indigo-600 hover:underline"
          @click="notifications.markAllAsRead()"
        >
          Tandai semua dibaca
        </button>
      </header>

      <div class="max-h-96 overflow-y-auto">
        <p v-if="notifications.loading" class="px-4 py-8 text-center text-sm text-slate-500">Memuat…</p>

        <p v-else-if="!notifications.items.length" class="px-4 py-8 text-center text-sm text-slate-500">
          Belum ada pemberitahuan.
        </p>

        <ul v-else class="divide-y divide-slate-100">
          <li v-for="item in notifications.items" :key="item.id">
            <button
              type="button"
              class="flex w-full gap-3 px-4 py-3 text-left transition hover:bg-slate-50"
              :class="item.is_read ? '' : 'bg-indigo-50/50'"
              @click="openItem(item)"
            >
              <span
                class="mt-1.5 size-2 shrink-0 rounded-full"
                :class="item.is_read ? 'bg-transparent' : 'bg-indigo-500'"
                aria-hidden="true"
              />
              <span class="min-w-0 flex-1">
                <span class="block text-sm font-medium text-slate-900">{{ item.title }}</span>
                <span class="mt-0.5 block text-xs text-slate-600">{{ item.body }}</span>
                <span v-if="item.note" class="mt-1 block rounded bg-slate-100 px-2 py-1 text-xs text-slate-600">
                  {{ item.note }}
                </span>
                <span class="mt-1 block text-[11px] text-slate-400">{{ formatDateTime(item.created_at) }}</span>
              </span>
            </button>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
