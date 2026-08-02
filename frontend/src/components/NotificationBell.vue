<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { Bell, BellOff, CheckCheck } from '@lucide/vue'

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
  document.addEventListener('keydown', handleEscape)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleOutside)
  document.removeEventListener('keydown', handleEscape)
})

function handleOutside(event: MouseEvent): void {
  if (root.value && !root.value.contains(event.target as Node)) {
    open.value = false
  }
}

function handleEscape(event: KeyboardEvent): void {
  if (event.key === 'Escape') {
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
      class="relative rounded-lg p-2 text-gray-500 transition hover:bg-brand-50 hover:text-brand-700"
      :class="open ? 'bg-brand-50 text-brand-700' : ''"
      :aria-label="`Pemberitahuan${notifications.unread ? `, ${notifications.unread} belum dibaca` : ''}`"
      :aria-expanded="open"
      @click="toggle"
    >
      <Bell :size="19" />
      <span
        v-if="notifications.hasUnread"
        class="absolute top-1 right-1 flex min-w-4.25 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] leading-3.75 font-semibold text-white ring-2 ring-white tabular"
      >
        {{ notifications.unread > 99 ? '99+' : notifications.unread }}
      </span>
    </button>

    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="-translate-y-1 scale-95 opacity-0"
      leave-active-class="transition duration-100 ease-in"
      leave-to-class="scale-95 opacity-0"
    >
      <div
        v-if="open"
        class="absolute right-0 z-30 mt-2 w-[min(22rem,calc(100vw-2rem))] origin-top-right overflow-hidden rounded-xl border border-gray-200 bg-white shadow-overlay"
      >
        <header class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
          <p class="text-sm font-semibold text-gray-900">Pemberitahuan</p>
          <button
            v-if="notifications.hasUnread"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium text-brand-700 transition hover:bg-brand-50"
            @click="notifications.markAllAsRead()"
          >
            <CheckCheck :size="14" aria-hidden="true" />
            Tandai dibaca
          </button>
        </header>

        <div class="max-h-104 overflow-y-auto">
          <div v-if="notifications.loading" class="space-y-3 px-4 py-4">
            <div v-for="row in 3" :key="row" class="flex gap-3">
              <span class="skeleton mt-1 size-2 rounded-full" />
              <span class="flex-1 space-y-2">
                <span class="skeleton block h-3.5 w-2/3" />
                <span class="skeleton block h-3 w-full" />
              </span>
            </div>
          </div>

          <div v-else-if="!notifications.items.length" class="flex flex-col items-center px-4 py-10 text-center">
            <BellOff :size="22" class="text-gray-300" aria-hidden="true" />
            <p class="mt-2.5 text-sm font-medium text-gray-700">Belum ada pemberitahuan</p>
            <p class="mt-0.5 text-xs text-gray-500">Kabar tentang permohonan Anda akan muncul di sini.</p>
          </div>

          <ul v-else class="divide-y divide-gray-100">
            <li v-for="item in notifications.items" :key="item.id">
              <button
                type="button"
                class="flex w-full gap-3 px-4 py-3 text-left transition hover:bg-gray-50"
                :class="item.is_read ? '' : 'bg-brand-50/40'"
                @click="openItem(item)"
              >
                <span
                  class="mt-1.5 size-2 shrink-0 rounded-full"
                  :class="item.is_read ? 'bg-transparent' : 'bg-brand-500'"
                  aria-hidden="true"
                />
                <span class="min-w-0 flex-1">
                  <span class="block text-[13px] font-medium text-gray-900">{{ item.title }}</span>
                  <span class="mt-0.5 block text-xs leading-relaxed text-gray-600">{{ item.body }}</span>
                  <span v-if="item.note" class="mt-1.5 block rounded-md bg-gray-100 px-2 py-1 text-xs text-gray-600">
                    {{ item.note }}
                  </span>
                  <span class="mt-1.5 block font-mono text-[11px] text-gray-400">
                    {{ formatDateTime(item.created_at) }}
                  </span>
                </span>
              </button>
            </li>
          </ul>
        </div>
      </div>
    </Transition>
  </div>
</template>
