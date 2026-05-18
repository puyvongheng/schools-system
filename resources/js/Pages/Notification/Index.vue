<template>
  <AuthenticatedLayout :title="t('notifications') || 'Notifications'">
    <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
      <PageHeader>
        <template #title>
          <div class="flex items-center gap-4">
            <a-badge :count="unreadCount" :overflow-count="99" class="premium-badge">
              <div class="w-14 h-14 rounded-2xl bg-[#2d9bd9]/10 text-[#2d9bd9] flex items-center justify-center text-2xl shadow-xl shadow-[#2d9bd9]/10 border border-[#2d9bd9]/20"
                :style="{ backgroundColor: '#2d9bd915', color: '#2d9bd9' }">
                <BellOutlined />
              </div>
            </a-badge>
            <div class="flex flex-col">
              <span class="text-2xl font-black text-slate-900 dark:text-white leading-tight">{{ t('notification_center') }}</span>
              <span class="text-xs font-bold text-[#2d9bd9] uppercase tracking-widest mt-1">{{ t('stay_updated_desc') }}</span>
            </div>
          </div>
        </template>
        <template #extra>
          <div class="flex items-center gap-3">
            <a-button
              type="primary"
              :disabled="unreadCount === 0"
              @click="markAllRead"
              class="!h-auto !px-6 !py-3 !rounded-xl !text-xs !font-black shadow-lg shadow-[#2d9bd9]/30 flex items-center gap-2 border-none"
            >
              <template #icon><CheckOutlined /></template>
              {{ t('mark_all_read') }}
            </a-button>

            <a-button @click="settingsModal = true"
              class="!h-auto !px-6 !py-3 !rounded-xl !bg-slate-100 dark:!bg-white/5 !text-slate-600 dark:!text-slate-300 !font-black !text-xs transition-all hover:!bg-slate-200 dark:hover:!bg-white/10 border-none flex items-center gap-2"
            >
              <template #icon><SettingOutlined /></template>
              {{ t('settings') || 'ការកំណត់' }}
            </a-button>
          </div>
        </template>
      </PageHeader>

      <!-- FILTERS -->
      <a-card class="premium-card !mb-8">
        <a-row :gutter="[24, 24]" align="middle">
          <a-col :xs="24" :md="8">
            <a-input
              v-model:value="filters.search"
              :placeholder="t('search_keywords')"
              size="large"
              class="premium-input"
              @input="filter"
            >
              <template #prefix>
                <SearchOutlined class="text-slate-400" />
              </template>
            </a-input>
          </a-col>

          <a-col :xs="24" :md="16">
            <div class="flex flex-wrap gap-3">
              <a-select
                v-model:value="filters.status"
                class="min-w-[200px] flex-1"
                allow-clear
                size="large"
                :placeholder="t('status')"
                @change="filter"
              >
                <a-select-option value="unread">{{ t('unread_label') }}</a-select-option>
                <a-select-option value="read">{{ t('read_label') }}</a-select-option>
              </a-select>

              <a-date-picker
                v-model:value="filters.expires_before"
                class="min-w-[200px] flex-1 !rounded-2xl"
                size="large"
                :placeholder="t('before_date')"
                @change="filter"
              />
            </div>
          </a-col>
        </a-row>
      </a-card>

      <!-- LIST -->
      <div v-if="loading" class="p-20 flex justify-center bg-white dark:bg-slate-900 rounded-2xl shadow border dark:border-slate-800">
        <a-spin size="large" />
      </div>
      <div v-else-if="items.data.length === 0" class="p-20 text-center opacity-30 bg-white dark:bg-slate-900 rounded-2xl shadow border dark:border-slate-800">
        <a-empty :description="t('no_notifications')" />
      </div>
      <div v-else class="bg-white dark:bg-slate-900 rounded-2xl shadow border dark:border-slate-800 overflow-hidden">
        <NotificationListCard
          class="!border-none !shadow-none !rounded-none"
          :notifications="normalizedNotifications"
          :unread-count="unreadCount"
          :show-footer="false"
          @markAllRead="markAllRead"
          @openItem="(item) => openDetail(item.id)"
        />

        <div v-if="items.total > items.per_page" class="p-8 border-t dark:border-slate-800 flex justify-center">
          <a-pagination
            :total="items.total"
            :page-size="items.per_page"
            :current="items.current_page"
            @change="pageChange"
            show-less-items
            class="premium-pagination"
          />
        </div>
      </div>
    </div>

    <!-- DETAIL MODAL -->
    <a-modal v-model:open="detailModal" :footer="null" centered width="650px" class="premium-modal">
      <div v-if="selectedItem" class="py-6 space-y-8">
        <div class="flex items-center gap-6 p-6 rounded-[2.5rem] bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
          <a-avatar :size="80" class="shadow-xl !rounded-[1.5rem] ring-4 ring-white dark:ring-slate-900">
            <template #icon><BellOutlined /></template>
          </a-avatar>
          <div class="flex-1 min-w-0">
            <h4 class="text-2xl font-black text-slate-900 dark:text-white m-0 leading-tight truncate">{{ selectedItem.payload?.title }}</h4>
          </div>
        </div>

        <div class="h-px bg-slate-100 dark:bg-slate-800"></div>

        <div class="space-y-6">
          <div class="text-sm font-bold text-slate-700 dark:text-slate-300 leading-loose whitespace-pre-wrap message-content" v-html="selectedItem.payload?.message"></div>
        </div>

        <div class="h-px bg-slate-100 dark:bg-slate-800"></div>

        <div class="flex items-center justify-between gap-4">
          <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1.5">
            <CalendarOutlined />
            {{ selectedItem.time }}
          </span>
          <div class="flex items-center gap-3">
            <a-popconfirm :title="t('msg_confirm_delete_notif')" @confirm="deleteItem(selectedItem.id); detailModal = false">
              <a-button danger class="!h-auto !px-6 !py-2.5 !rounded-xl !border !border-red-200 hover:!bg-red-500 hover:!text-white !font-black !text-xs transition-all flex items-center gap-1.5">
                <template #icon><DeleteOutlined /></template>
                {{ t('delete') }}
              </a-button>
            </a-popconfirm>
          </div>
        </div>
      </div>
      <div v-else class="py-20">
        <a-skeleton active :paragraph="{ rows: 6 }" />
      </div>
    </a-modal>

    <!-- SETTINGS MODAL -->
    <a-modal v-model:open="settingsModal" :title="t('notification_settings') || 'Notification Settings'" @ok="saveSettings" :confirmLoading="savingSettings" centered class="premium-modal">
      <div class="py-6 space-y-8">
        <div class="space-y-4">
          <div v-for="s in [
            { key: 'notify_telegram', title: 'Telegram Notification', desc: 'Receive alerts via Telegram Bot', icon: SendOutlined, color: '#0088cc' },
            { key: 'notify_email', title: 'Email Notification', desc: 'Receive alerts via Email', icon: MailOutlined, color: '#ef4444' },
            { key: 'notify_system', title: 'System Notification', desc: 'Receive in-app bell alerts', icon: BellOutlined, color: '#8b5cf6' }
          ]" :key="s.key"
            class="p-5 rounded-3xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 flex items-center justify-between group">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white text-xl shadow-lg shadow-black/10 transition-transform group-hover:scale-110"
                :style="{ background: s.color }">
                <component :is="s.icon" />
              </div>
              <div>
                <div class="text-xs font-black text-slate-900 dark:text-white">{{ s.title }}</div>
                <div class="text-[10px] font-bold text-slate-500">{{ s.desc }}</div>
              </div>
            </div>
            <a-switch v-model:checked="localSettings[s.key]" size="small" />
          </div>
        </div>

        <div class="space-y-4">
          <div class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] border-l-2 border-primary pl-3" :style="{ borderLeftColor: token.colorPrimary }">Security Alerts (New Login)</div>
          <div class="grid grid-cols-1 gap-3">
            <div v-for="s in [
              { key: 'notify_login_email', title: 'Login Alert via Email' },
              { key: 'notify_login_telegram', title: 'Login Alert via Telegram' },
              { key: 'notify_login_system', title: 'Login Alert via System' }
            ]" :key="s.key"
              class="p-4 rounded-2xl bg-slate-100/50 dark:bg-white/5 flex items-center justify-between">
              <span class="text-xs font-bold text-slate-600 dark:text-slate-300">{{ s.title }}</span>
              <a-switch v-model:checked="localSettings[s.key]" size="small" />
            </div>
          </div>
        </div>
      </div>
    </a-modal>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue'
import { router } from "@inertiajs/vue3";
import { reactive, ref, computed } from "vue";
import axios from "axios";
import { message, theme } from "ant-design-vue";
import { useI18n } from 'vue-i18n';
import {
  SearchOutlined, BellOutlined, ClockCircleOutlined,
  EyeOutlined, DeleteOutlined, ArrowRightOutlined,
  CalendarOutlined, CheckOutlined, SettingOutlined,
  SendOutlined, MailOutlined, NotificationOutlined
} from '@ant-design/icons-vue';
import NotificationListCard from './components/NotificationListCard.vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  items: Object,
  filters: Object,
  settings: Object,
});

const filters = reactive({ ...props.filters });

const normalizedNotifications = computed(() => {
  return (props.items?.data || []).map(n => ({
    id: n.id,
    is_read: !!n.is_read,
    title: n.notification?.title || '',
    message: n.notification?.message || '',
    created_at: n.created_at
  }));
});
const loading = ref(false);
const detailModal = ref(false);
const selectedItem = ref(null);
const settingsModal = ref(false);
const savingSettings = ref(false);
const localSettings = reactive({ 
  notify_telegram: props.settings?.notify_telegram ?? true,
  notify_email: props.settings?.notify_email ?? true,
  notify_system: props.settings?.notify_system ?? true,
  notify_login_email: props.settings?.notify_login_email ?? true,
  notify_login_telegram: props.settings?.notify_login_telegram ?? true,
  notify_login_system: props.settings?.notify_login_system ?? true,
});

const saveSettings = async () => {
  savingSettings.value = true;
  try {
    await axios.post("/notifications/settings", localSettings);
    message.success(t('msg_settings_updated') || 'បានរក្សាទុកការកំណត់ជោគជ័យ');
    settingsModal.value = false;
  } catch (e) {
    message.error('បរាជ័យក្នុងការរក្សាទុក');
  } finally {
    savingSettings.value = false;
  }
};

const unreadCount = computed(() => props.items.data.filter(i => !i.is_read).length);

const filter = () => {
  loading.value = true;
  router.get("/notifications", filters, {
    preserveScroll: true,
    onFinish: () => (loading.value = false),
  });
};

const pageChange = (page) => {
  loading.value = true;
  router.get("/notifications", { ...filters, page }, {
    preserveScroll: true,
    onFinish: () => (loading.value = false),
  });
};

const markAllRead = async () => {
  try {
    await axios.post("/notifications/mark-all-read");
    props.items.data.forEach(item => (item.is_read = true));
    message.success(t('msg_all_marked_read'));
  } catch {
    message.error(t('msg_mark_read_failed'));
  }
};

const go = (url) => { window.location.href = url; };

const timeAgo = (date) => {
  const seconds = Math.floor((new Date() - new Date(date)) / 1000);
  if (seconds < 60) return t('just_now');
  const minutes = Math.floor(seconds / 60);
  if (minutes < 60) return t('n_min_ago', { n: minutes });
  const hours = Math.floor(minutes / 60);
  if (hours < 24) return t('n_hour_ago', { n: hours });
  const days = Math.floor(hours / 24);
  if (days === 1) return t('yesterday');
  return t('n_day_ago', { n: days });
};

const openDetail = async (id) => {
  selectedItem.value = null;
  detailModal.value = true;
  try {
    const res = await fetch(`/notifications/${id}`, {
      headers: { Accept: "application/json" },
    });
    if (!res.ok) throw new Error("Failed to load");
    const data = await res.json();
    data.time = new Date(data.created_at).toLocaleString();
    selectedItem.value = data;
    const itemInList = props.items.data.find(i => i.id === id);
    if (itemInList) itemInList.is_read = true;
  } catch (e) {
    console.error(e);
    message.error(t('msg_detail_failed'));
    detailModal.value = false;
  }
};

const deleteItem = async (id) => {
  try {
    await axios.delete(`/notifications/${id}`);
    const index = props.items.data.findIndex(i => i.id === id);
    if (index !== -1) props.items.data.splice(index, 1);
    message.success(t('msg_delete_notif_success'));
  } catch {
    message.error(t('msg_delete_notif_failed'));
  }
};
</script>

<style scoped>
.premium-card {
    @apply !rounded-[2.5rem] !bg-white dark:!bg-antdark !border-slate-100 dark:!border-slate-800 !shadow-2xl !shadow-slate-200/50 dark:!shadow-none transition-all duration-300;
}

.premium-input :deep(.ant-input-affix-wrapper) {
    @apply !rounded-2xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-3;
}

.premium-input :deep(.ant-input) {
    @apply !bg-transparent !text-xs !font-bold dark:!text-white;
}

:deep(.ant-select-selector) {
    @apply !rounded-2xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}

:deep(.ant-modal-content) {
    @apply !rounded-[3rem] !p-8 dark:!bg-antdark;
}

:deep(.ant-modal-header) {
    @apply !p-0 !mb-4 dark:!bg-antdark dark:!border-slate-800;
}

:deep(.ant-modal-title) {
    @apply !text-xl !font-black dark:!text-white;
}

.message-content :deep(p) {
  margin-bottom: 8px;
}
</style>





