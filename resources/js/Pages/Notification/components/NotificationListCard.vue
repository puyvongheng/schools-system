<template>
  <a-card 
    :bordered="false" 
    class="shadow-2xl !rounded-2xl overflow-hidden border dark:bg-gray-800 dark:border-gray-700" 
    :body-style="{ padding: 0 }"
  >
    <template #title>
      <div class="flex items-center justify-between">
        <a-space>
          <span class="font-bold text-[15px] dark:text-gray-100">{{ t('notifications') || 'Notifications' }}</span>
          <a-badge v-if="unreadCount > 0" :count="unreadCount" class="!bg-red-500" size="small" />
        </a-space>
        <a-button type="text" size="small" @click="$emit('markAllRead')" :disabled="unreadCount === 0" class="!flex !items-center !justify-center">
          <template #icon><CheckOutlined /></template>
        </a-button>
      </div>
    </template>

    <div class="max-h-[450px] overflow-y-auto">
      <a-list item-layout="horizontal" :data-source="notifications" :split="false">
        <template #renderItem="{ item }">
          <a-list-item 
            @click="$emit('openItem', item)" 
            class="!px-4 !py-3 cursor-pointer transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/50"
            :class="{ 'bg-blue-50/30 dark:bg-blue-900/10': !item.is_read }"
          >
            <a-list-item-meta>
              <template #avatar>
                <a-badge :dot="!item.is_read" color="blue" :offset="[-2, 2]">
                  <a-avatar :size="40" class="border border-gray-100 dark:border-gray-700">
                    <template #icon><NotificationOutlined /></template>
                  </a-avatar>
                </a-badge>
              </template>
              <template #title>
                <div class="flex justify-between items-baseline gap-2">
                  <span class="text-sm dark:text-gray-200" :class="!item.is_read ? 'font-bold' : 'font-medium'">
                    {{ item.title }}
                  </span>
                  <span class="text-[11px] text-gray-400 whitespace-nowrap">{{ timeAgo(item.created_at) }}</span>
                </div>
              </template>
              <template #description>
                <div class="flex flex-col gap-2">
                  <div class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed">
                    {{ item.message }}
                  </div>
                  <a 
                    v-if="item.url" 
                    :href="item.url" 
                    @click.stop
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-500 hover:text-blue-600 dark:text-blue-400 dark:hover:text-blue-300 transition-colors w-fit"
                  >
                    <LinkOutlined />
                    {{ t('open') || 'Open' }}
                  </a>
                </div>
              </template>
            </a-list-item-meta>
          </a-list-item>
        </template>
        <template #emptyText>
          <div class="py-10">
            <a-empty :image="Empty.PRESENTED_IMAGE_SIMPLE" :description="t('notificationsempty') || 'គ្មានការជូនដំណឹង'" class="dark:opacity-50" />
          </div>
        </template>
      </a-list>
    </div>

    <template #actions v-if="showFooter">
      <a-button type="link" block @click="$emit('goToAll')" class="!font-bold">
        {{ t('view_all_history') || 'View All History' }}
      </a-button>
    </template>
  </a-card>
</template>

<script setup>
import { CheckOutlined, NotificationOutlined, LinkOutlined } from "@ant-design/icons-vue";
import { Empty } from "ant-design-vue";
import { useI18n } from 'vue-i18n';

defineProps({
  notifications: { type: Array, required: true },
  unreadCount: { type: Number, required: true },
  showFooter: { type: Boolean, default: true }
});

defineEmits(['markAllRead', 'openItem', 'goToAll']);

const { t } = useI18n();

const timeAgo = (date) => {
  if (!date) return '';
  const seconds = Math.floor((new Date() - new Date(date)) / 1000);
  if (seconds < 60) return t('just_now') || 'Just now';
  const minutes = Math.floor(seconds / 60);
  if (minutes < 60) return t('n_min_ago', { n: minutes }) || `${minutes}m ago`;
  const hours = Math.floor(minutes / 60);
  if (hours < 24) return t('n_hour_ago', { n: hours }) || `${hours}h ago`;
  const days = Math.floor(hours / 24);
  if (days === 1) return t('yesterday') || 'Yesterday';
  return t('n_day_ago', { n: days }) || `${days}d ago`;
};
</script>
