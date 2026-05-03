<template>
  <AuthenticatedLayout :title="t('notifications')">

      <!-- HEADER -->
      <PageHeader>
        <template #title>
          <a-space>
            <a-badge :count="unreadCount" :overflow-count="99">
              <a-avatar>
                <template #icon><BellOutlined /></template>
              </a-avatar>
            </a-badge>
            <span>{{ t('notification_center') }}</span>
          </a-space>
        </template>
        <template #subTitle>
          <a-space wrap>
            <span>{{ t('stay_updated_desc') }}</span>
            <a-tag color="blue">{{ t('total') }}: {{ items.total }}</a-tag>
            <a-tag color="orange" v-if="unreadCount > 0">{{ t('unread_label') }}: {{ unreadCount }}</a-tag>
          </a-space>
        </template>
        <template #extra>
          <a-button
            type="primary"
            ghost
            :disabled="unreadCount === 0"
            @click="markAllRead"
          >
            <template #icon><CheckOutlined /></template>
            {{ t('mark_all_read') }}
          </a-button>

          <a-button @click="settingsModal = true">
            <template #icon><SettingOutlined /></template>
            {{ t('settings') || 'ការកំណត់' }}
          </a-button>
        </template>
      </PageHeader>

      <!-- FILTERS -->
      <a-card :bordered="false" style="margin-bottom: 16px;">
        <a-row :gutter="[12, 12]" align="middle">
          <a-col :xs="24" :sm="12" :md="6">
            <a-input
              v-model:value="filters.search"
              :placeholder="t('search_keywords')"
              allow-clear
              @change="filter"
            >
              <template #prefix><SearchOutlined /></template>
            </a-input>
          </a-col>

          <a-col :xs="12" :sm="6" :md="4">
            <a-select
              v-model:value="filters.category"
              style="width: 100%"
              allow-clear
              :placeholder="t('category')"
              @change="filter"
            >
              <a-select-option value="student_registration">{{ t('registration') }}</a-select-option>
              <a-select-option value="payment">{{ t('payment') }}</a-select-option>
              <a-select-option value="system">{{ t('system') }}</a-select-option>
            </a-select>
          </a-col>

          <a-col :xs="12" :sm="6" :md="4">
            <a-select
              v-model:value="filters.status"
              style="width: 100%"
              allow-clear
              :placeholder="t('status')"
              @change="filter"
            >
              <a-select-option value="unread">{{ t('unread_label') }}</a-select-option>
              <a-select-option value="read">{{ t('read_label') }}</a-select-option>
            </a-select>
          </a-col>

          <a-col :xs="24" :sm="12" :md="5">
            <a-date-picker
              v-model:value="filters.expires_before"
              style="width: 100%"
              :placeholder="t('before_date')"
              @change="filter"
            />
          </a-col>

          <a-col :xs="24" :sm="12" :md="5">
            <a-select
              v-model:value="filters.priority"
              style="width: 100%"
              allow-clear
              :placeholder="t('priority_label')"
              @change="filter"
            >
              <a-select-option value="1">{{ t('normal_priority') }}</a-select-option>
              <a-select-option value="2">{{ t('high_priority') }}</a-select-option>
            </a-select>
          </a-col>
        </a-row>
      </a-card>

      <!-- LIST -->
      <a-card :bordered="false">
        <a-list
          item-layout="horizontal"
          :data-source="items.data"
          :loading="loading"
        >
          <template #renderItem="{ item }">
            <a-list-item
              class="noti-item"
              :class="{ 'noti-unread': !item.is_read }"
              @click="openDetail(item.id)"
            >
              <template #actions>
                <a-space>
                  <a-tooltip :title="t('view')">
                    <a-button type="text" shape="circle" @click.stop="openDetail(item.id)">
                      <template #icon><EyeOutlined /></template>
                    </a-button>
                  </a-tooltip>
                  <a-popconfirm :title="t('msg_confirm_delete_notif')" @confirm="deleteItem(item.id)">
                    <a-button type="text" danger shape="circle" @click.stop>
                      <template #icon><DeleteOutlined /></template>
                    </a-button>
                  </a-popconfirm>
                </a-space>
              </template>

              <a-list-item-meta>
                <template #avatar>
                  <a-badge :dot="!item.is_read" color="blue" :offset="[-2, 2]">
                    <a-avatar :src="item.notification?.avatar" :size="44">
                      <template #icon><BellOutlined /></template>
                    </a-avatar>
                  </a-badge>
                </template>
                <template #title>
                  <a-flex justify="space-between" align="baseline" wrap="wrap" :gap="4">
                    <a-typography-text :strong="!item.is_read" style="font-size: 15px;">
                      {{ item.notification?.title }}
                    </a-typography-text>
                    <a-typography-text type="secondary" style="font-size: 11px;">
                      <ClockCircleOutlined style="margin-right: 4px;" />
                      {{ timeAgo(item.created_at) }}
                    </a-typography-text>
                  </a-flex>
                </template>
                <template #description>
                  <a-typography-paragraph
                    type="secondary"
                    ellipsis
                    :content="item.notification?.message?.replace(/<[^>]*>?/gm, '')"
                    style="margin: 0; font-size: 13px;"
                  />
                  <a-space v-if="item.payload?.category" style="margin-top: 4px;">
                    <a-tag>{{ item.payload.category }}</a-tag>
                    <a-tag v-if="item.payload?.priority == 2" color="red">{{ t('high_priority') }}</a-tag>
                  </a-space>
                </template>
              </a-list-item-meta>
            </a-list-item>
          </template>

          <template #footer v-if="items.total > items.per_page">
            <a-flex justify="center" style="padding: 16px 0;">
              <a-pagination
                :total="items.total"
                :page-size="items.per_page"
                :current="items.current_page"
                @change="pageChange"
                show-less-items
              />
            </a-flex>
          </template>

          <template #emptyText>
            <a-empty :description="t('no_notifications')" />
          </template>
        </a-list>
      </a-card>

    <!-- DETAIL MODAL -->
    <a-modal
      v-model:open="detailModal"
      :footer="null"
      centered
      width="620px"
      :title="t('notification_detail')"
      destroy-on-close
    >
      <div v-if="selectedItem" style="padding-top: 12px;">
        <a-flex vertical :gap="16">

          <!-- Header -->
          <a-flex align="center" :gap="16">
            <a-avatar :size="64" :src="selectedItem.payload?.avatar">
              <template #icon><BellOutlined /></template>
            </a-avatar>
            <div>
              <a-typography-title :level="4" style="margin: 0;">
                {{ selectedItem.payload?.title }}
              </a-typography-title>
              <a-typography-text type="secondary">
                {{ selectedItem.payload?.subtitle }}
              </a-typography-text>
            </div>
          </a-flex>

          <a-divider style="margin: 0;" />

          <!-- Message Body -->
          <a-typography>
            <div class="message-content" v-html="selectedItem.payload?.message"></div>
          </a-typography>

          <!-- Meta Details -->
          <a-descriptions
            v-if="selectedItem.payload?.meta"
            :title="t('detail')"
            bordered
            size="small"
            :column="2"
          >
            <a-descriptions-item
              v-for="(v, k) in selectedItem.payload.meta"
              :key="k"
              :label="k"
            >
              {{ v }}
            </a-descriptions-item>
          </a-descriptions>

          <!-- Tags -->
          <a-flex v-if="selectedItem.payload?.tags?.length" gap="8" wrap="wrap">
            <a-tag
              v-for="tag in selectedItem.payload.tags"
              :key="tag"
              color="blue"
            >
              #{{ tag }}
            </a-tag>
          </a-flex>

          <a-divider style="margin: 0;" />

          <!-- Footer Actions -->
          <a-flex justify="space-between" align="center">
            <a-typography-text type="secondary">
              <CalendarOutlined style="margin-right: 4px;" />
              {{ selectedItem.time }}
            </a-typography-text>
            <a-space>
              <a-popconfirm
                :title="t('msg_confirm_delete_notif')"
                @confirm="deleteItem(selectedItem.id); detailModal = false"
              >
                <a-button danger>
                  <template #icon><DeleteOutlined /></template>
                  {{ t('delete') }}
                </a-button>
              </a-popconfirm>
              <a-button
                type="primary"
                v-if="selectedItem.payload?.url"
                @click="go(selectedItem.payload.url)"
              >
                {{ t('open_link') }}
                <template #icon><ArrowRightOutlined /></template>
              </a-button>
            </a-space>
          </a-flex>

        </a-flex>
      </div>

      <!-- Loading skeleton -->
      <a-skeleton v-else active :paragraph="{ rows: 5 }" />
    </a-modal>

    <!-- SETTINGS MODAL -->
    <a-modal
      v-model:open="settingsModal"
      :title="t('notification_settings') || 'ការកំណត់ការជូនដំណឹង'"
      @ok="saveSettings"
      :confirmLoading="savingSettings"
      centered
    >
      <div class="py-4">
        <a-list item-layout="horizontal">
          <!-- Telegram -->
          <a-list-item>
            <a-list-item-meta
              title="Telegram Notification"
              description="ទទួលបានការជូនដំណឹងតាមរយៈ Telegram Bot"
            >
              <template #avatar><a-avatar style="background-color: #0088cc"><SendOutlined /></a-avatar></template>
            </a-list-item-meta>
            <template #actions>
              <a-switch v-model:checked="localSettings.notify_telegram" />
            </template>
          </a-list-item>

          <!-- Email -->
          <a-list-item>
            <a-list-item-meta
              title="Email Notification"
              description="ទទួលបានការជូនដំណឹងតាមរយៈ Email"
            >
              <template #avatar><a-avatar style="background-color: #ff4d4f"><MailOutlined /></a-avatar></template>
            </a-list-item-meta>
            <template #actions>
              <a-switch v-model:checked="localSettings.notify_email" />
            </template>
          </a-list-item>

          <!-- System -->
          <a-list-item>
            <a-list-item-meta
              title="System Notification"
              description="ទទួលបានការជូនដំណឹងក្នុងប្រព័ន្ធ (Popup/Bell)"
            >
              <template #avatar><a-avatar style="background-color: #722ed1"><BellOutlined /></a-avatar></template>
            </a-list-item-meta>
            <template #actions>
              <a-switch v-model:checked="localSettings.notify_system" />
            </template>
          </a-list-item>
        </a-list>

        <a-divider orientation="left">Security Alerts (New Login)</a-divider>

        <a-list item-layout="horizontal">
          <!-- Login Email -->
          <a-list-item>
            <a-list-item-meta title="Login Alert via Email" />
            <template #actions>
              <a-switch v-model:checked="localSettings.notify_login_email" />
            </template>
          </a-list-item>

          <!-- Login Telegram -->
          <a-list-item>
            <a-list-item-meta title="Login Alert via Telegram" />
            <template #actions>
              <a-switch v-model:checked="localSettings.notify_login_telegram" />
            </template>
          </a-list-item>

          <!-- Login System -->
          <a-list-item>
            <a-list-item-meta title="Login Alert via System" />
            <template #actions>
              <a-switch v-model:checked="localSettings.notify_login_system" />
            </template>
          </a-list-item>
        </a-list>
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
import { message } from "ant-design-vue";
import { useI18n } from 'vue-i18n';
import {
  SearchOutlined, BellOutlined, ClockCircleOutlined,
  EyeOutlined, DeleteOutlined, ArrowRightOutlined,
  CalendarOutlined, CheckOutlined, SettingOutlined,
  SendOutlined, MailOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
  items: Object,
  filters: Object,
  settings: Object,
});

const { t } = useI18n();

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
.noti-item {
  padding: 16px 24px !important;
  cursor: pointer;
  transition: background 0.2s ease;
}

/* Unread highlight — uses Ant Design CSS token so dark mode works */
.noti-unread {
  background-color: var(--ant-color-primary-bg) !important;
}

.noti-item:hover {
  background-color: var(--ant-color-bg-text-hover) !important;
}

/* Message HTML body inherits theme text color */
.message-content {
  line-height: 1.7;
}

:deep(.message-content p) {
  margin-bottom: 8px;
}
</style>