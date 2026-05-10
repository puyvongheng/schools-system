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
            <Btn
              :disabled="unreadCount === 0"
              @click="markAllRead"
              gradient="primary"
              class="!px-6 !py-3 !rounded-xl !text-xs !font-black shadow-lg shadow-[#2d9bd9]/30"
              :icon-name="CheckOutlined"
              :text="t('mark_all_read')"
            />

            <Btn @click="settingsModal = true"
              class="!px-6 !py-3 !rounded-xl !bg-slate-100 dark:!bg-white/5 !text-slate-600 dark:!text-slate-300 !font-black !text-xs transition-all hover:!bg-slate-200 dark:hover:!bg-white/10"
              :icon-name="SettingOutlined"
              :text="t('settings') || 'ការកំណត់'"
            />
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
                v-model:value="filters.category"
                class="min-w-[150px] flex-1"
                allow-clear
                size="large"
                :placeholder="t('category')"
                @change="filter"
              >
                <a-select-option value="student_registration">{{ t('registration') }}</a-select-option>
                <a-select-option value="payment">{{ t('payment') }}</a-select-option>
                <a-select-option value="system">{{ t('system') }}</a-select-option>
              </a-select>

              <a-select
                v-model:value="filters.status"
                class="min-w-[150px] flex-1"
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
                class="min-w-[150px] flex-1 !rounded-2xl"
                size="large"
                :placeholder="t('before_date')"
                @change="filter"
              />

              <a-select
                v-model:value="filters.priority"
                class="min-w-[150px] flex-1"
                allow-clear
                size="large"
                :placeholder="t('priority_label')"
                @change="filter"
              >
                <a-select-option value="1">{{ t('normal_priority') }}</a-select-option>
                <a-select-option value="2">{{ t('high_priority') }}</a-select-option>
              </a-select>
            </div>
          </a-col>
        </a-row>
      </a-card>

      <!-- LIST -->
      <a-card class="premium-card !p-0 overflow-hidden">
        <div v-if="loading" class="p-20 flex justify-center">
          <a-spin size="large" />
        </div>
        <div v-else-if="items.data.length === 0" class="p-20 text-center opacity-30">
          <a-empty :description="t('no_notifications')" />
        </div>
        <div v-else>
          <a-list item-layout="horizontal" :data-source="items.data" :split="false" class="premium-list">
            <template #renderItem="{ item }">
              <a-list-item 
                @click="openDetail(item.id)" 
                class="!px-8 !py-6 cursor-pointer transition-all hover:bg-slate-50 dark:hover:bg-white/5 group relative"
                :class="{ 'bg-[#2d9bd9]/5 dark:bg-[#2d9bd9]/10': !item.is_read }"
              >
                <a-list-item-meta>
                  <template #avatar>
                    <a-badge :dot="!item.is_read" color="#2d9bd9" :offset="[-4, 4]">
                      <a-avatar :size="64" :src="item.notification?.avatar" class="shadow-xl !rounded-2xl ring-4 ring-white dark:ring-slate-900 group-hover:scale-105 transition-transform">
                        <template #icon><BellOutlined /></template>
                      </a-avatar>
                    </a-badge>
                  </template>

                  <template #title>
                    <div class="flex justify-between items-start gap-4 mb-1">
                      <span class="text-lg leading-tight transition-colors" 
                        :class="!item.is_read ? 'font-black text-[#2d9bd9]' : 'font-bold text-slate-800 dark:text-slate-200'">
                        {{ item.notification?.title }}
                      </span>
                      <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest shrink-0 mt-1 flex items-center gap-1.5">
                        <ClockCircleOutlined />
                        {{ timeAgo(item.created_at) }}
                      </span>
                    </div>
                  </template>

                  <template #description>
                    <div class="flex flex-col gap-3">
                      <p class="text-sm font-medium text-slate-500 dark:text-slate-400 line-clamp-2 m-0 leading-relaxed">
                        {{ item.notification?.message?.replace(/<[^>]*>?/gm, '') }}
                      </p>

                      <div class="flex flex-wrap items-center justify-between gap-4 mt-2">
                        <!-- TAGS -->
                        <div class="flex flex-wrap gap-2">
                          <span v-if="item.payload?.category" class="px-3 py-1 rounded-lg bg-slate-100 dark:bg-white/10 text-[9px] font-black uppercase text-slate-500">
                            {{ item.payload.category }}
                          </span>
                          <span v-if="item.payload?.priority == 2" class="px-3 py-1 rounded-lg bg-red-500/10 text-red-500 text-[9px] font-black uppercase">
                            {{ t('high_priority') }}
                          </span>
                        </div>

                        <!-- ACTIONS -->
                        <div class="flex items-center gap-3 opacity-0 group-hover:opacity-100 transition-all transform translate-x-4 group-hover:translate-x-0">
                          <Btn @click.stop="openDetail(item.id)"
                            class="!h-9 !px-4 !rounded-xl !bg-slate-100 dark:!bg-white/10 !text-slate-500 hover:!text-[#2d9bd9] !text-[11px] !font-black uppercase tracking-wider transition-all"
                            :icon-name="EyeOutlined"
                            :text="t('view') || 'View'"
                          />
                          <a-popconfirm :title="t('msg_confirm_delete_notif')" @confirm="deleteItem(item.id)">
                            <Btn @click.stop
                              class="!h-9 !w-9 !rounded-xl !flex !items-center !justify-center !bg-red-500/10 !text-red-400 hover:!bg-red-500 hover:!text-white transition-all"
                              :icon-name="DeleteOutlined"
                            />
                          </a-popconfirm>
                        </div>
                      </div>
                    </div>
                  </template>
                </a-list-item-meta>

                <!-- Unread indicator line -->
                <div v-if="!item.is_read" class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#2d9bd9]"></div>
              </a-list-item>
            </template>
          </a-list>
        </div>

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
      </a-card>
    </div>

    <!-- DETAIL MODAL -->
    <a-modal v-model:open="detailModal" :footer="null" centered width="650px" class="premium-modal">
      <div v-if="selectedItem" class="py-6 space-y-8">
        <div class="flex items-center gap-6 p-6 rounded-[2.5rem] bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
          <a-avatar :size="80" :src="selectedItem.payload?.avatar" class="shadow-xl !rounded-[1.5rem] ring-4 ring-white dark:ring-slate-900">
            <template #icon><BellOutlined /></template>
          </a-avatar>
          <div class="flex-1 min-w-0">
            <h4 class="text-2xl font-black text-slate-900 dark:text-white m-0 leading-tight truncate">{{ selectedItem.payload?.title }}</h4>
            <p class="text-xs font-bold text-slate-500 mt-1 m-0">{{ selectedItem.payload?.subtitle }}</p>
          </div>
        </div>

        <div class="h-px bg-slate-100 dark:bg-slate-800"></div>

        <div class="space-y-6">
          <div class="text-sm font-bold text-slate-700 dark:text-slate-300 leading-loose whitespace-pre-wrap message-content" v-html="selectedItem.payload?.message"></div>

          <div v-if="selectedItem.payload?.meta" class="space-y-4">
            <div class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">{{ t('detail') }}</div>
            <div class="grid grid-cols-2 gap-4">
              <div v-for="(v, k) in selectedItem.payload.meta" :key="k"
                class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                <div class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ k }}</div>
                <div class="text-xs font-black text-slate-900 dark:text-white">{{ v }}</div>
              </div>
            </div>
          </div>

          <div v-if="selectedItem.payload?.tags?.length" class="flex flex-wrap gap-2">
            <span v-for="tag in selectedItem.payload.tags" :key="tag"
              class="px-3 py-1 rounded-full bg-primary/10 text-primary text-[10px] font-black uppercase tracking-widest"
              :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
              #{{ tag }}
            </span>
          </div>
        </div>

        <div class="h-px bg-slate-100 dark:bg-slate-800"></div>

        <div class="flex items-center justify-between gap-4">
          <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1.5">
            <CalendarOutlined />
            {{ selectedItem.time }}
          </span>
          <div class="flex items-center gap-3">
            <a-popconfirm :title="t('msg_confirm_delete_notif')" @confirm="deleteItem(selectedItem.id); detailModal = false">
              <Btn class="!px-6 !py-2.5 !rounded-xl !border !border-red-200 !text-red-500 !font-black !text-xs transition-all hover:!bg-red-50"
                :icon-name="DeleteOutlined"
                :text="t('delete')"
              />
            </a-popconfirm>
            <Btn v-if="selectedItem.payload?.url" @click="go(selectedItem.payload.url)"
              gradient="primary"
              class="!px-6 !py-2.5 !rounded-xl !font-black !text-xs shadow-lg shadow-primary/30"
              :icon-name="ArrowRightOutlined"
              icon-position="right"
              :text="t('open_link')"
            />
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
  SendOutlined, MailOutlined
} from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  items: Object,
  filters: Object,
  settings: Object,
});

const filters = reactive({ ...props.filters });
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





