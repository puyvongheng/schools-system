<template>
  <AuthenticatedLayout title="Notifications">
    <div style="padding: 24px; max-width: 1200px; margin: 0 auto;">
      
      <!-- HEADER -->
      <a-page-header
        title="Notifications Center"
        sub-title="Stay updated with latest activities"
        style="padding: 0 0 24px 0;"
      >
        <template #tags>
          <a-tag color="blue">Total: {{ items.total }}</a-tag>
        </template>
        <template #avatar>
          <a-avatar style="background-color: #f0f2f5; color: #1890ff">
            <template #icon><BellOutlined /></template>
          </a-avatar>
        </template>
        <template #extra>
          <a-button @click="markAllRead" :disabled="unreadCount === 0">Mark all as read</a-button>
        </template>
      </a-page-header>

      <!-- FILTERS -->
      <a-card :bordered="false" style="margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <a-row :gutter="[16, 16]">
          <a-col :xs="24" :sm="12" :md="6">
            <a-input v-model:value="filters.search" placeholder="Search keywords..." allow-clear @change="filter">
              <template #prefix><SearchOutlined style="color: rgba(0,0,0,.25)" /></template>
            </a-input>
          </a-col>
          <a-col :xs="12" :sm="6" :md="4">
            <a-select v-model:value="filters.category" style="width: 100%" allow-clear placeholder="Category" @change="filter">
              <a-select-option value="student_registration">Registration</a-select-option>
              <a-select-option value="payment">Payment</a-select-option>
              <a-select-option value="system">System</a-select-option>
            </a-select>
          </a-col>
          <a-col :xs="12" :sm="6" :md="4">
            <a-select v-model:value="filters.status" style="width: 100%" allow-clear placeholder="Status" @change="filter">
              <a-select-option value="unread">Unread</a-select-option>
              <a-select-option value="read">Read</a-select-option>
            </a-select>
          </a-col>
          <a-col :xs="24" :sm="12" :md="5">
            <a-date-picker v-model:value="filters.expires_before" style="width: 100%" placeholder="Before Date" @change="filter" />
          </a-col>
          <a-col :xs="24" :sm="12" :md="5">
             <a-select v-model:value="filters.priority" style="width: 100%" allow-clear placeholder="Priority" @change="filter">
                <a-select-option value="1">Normal</a-select-option>
                <a-select-option value="2">High</a-select-option>
            </a-select>
          </a-col>
        </a-row>
      </a-card>

      <!-- LIST -->
      <a-card :bordered="false" style="box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <a-list
          item-layout="horizontal"
          :data-source="items.data"
          :loading="loading"
        >
          <template #renderItem="{ item }">
            <a-list-item 
              class="noti-item"
              :style="{ background: !item.is_read ? '#f0f7ff' : 'transparent' }"
              @click="openDetail(item.id)"
            >
              <template #actions>
                <a-space>
                  <a-tooltip title="View">
                    <a-button type="text" shape="circle" @click.stop="openDetail(item.id)">
                      <template #icon><EyeOutlined /></template>
                    </a-button>
                  </a-tooltip>
                  <a-popconfirm title="Delete this notification?" @confirm="deleteItem(item.id)">
                    <a-button type="text" danger shape="circle" @click.stop>
                      <template #icon><DeleteOutlined /></template>
                    </a-button>
                  </a-popconfirm>
                </a-space>
              </template>
              <a-list-item-meta>
                <template #avatar>
                  <a-badge :dot="!item.is_read" color="blue" :offset="[-2, 2]">
                    <a-avatar :src="item.notification.avatar" :size="44">
                      <template #icon><BellOutlined /></template>
                    </a-avatar>
                  </a-badge>
                </template>
                <template #title>
                  <a-flex justify="space-between" align="baseline">
                    <a-typography-text :strong="!item.is_read" style="font-size: 15px">
                      {{ item.notification.title }}
                    </a-typography-text>
                    <a-typography-text type="secondary" style="font-size: 11px">
                      <ClockCircleOutlined style="margin-right: 4px" />
                      {{ timeAgo(item.created_at) }}
                    </a-typography-text>
                  </a-flex>
                </template>
                <template #description>
                   <a-typography-paragraph 
                    type="secondary" 
                    ellipsis 
                    :content="item.notification.message.replace(/<[^>]*>?/gm, '')" 
                    style="margin: 0; font-size: 13px"
                  />
                  <a-space v-if="item.payload?.category" style="margin-top: 4px">
                    <a-tag size="small">{{ item.payload.category }}</a-tag>
                  </a-space>
                </template>
              </a-list-item-meta>
            </a-list-item>
          </template>
          <template #footer v-if="items.total > items.per_page">
            <a-flex justify="center" style="padding: 16px 0;">
               <a-pagination 
                :total="items.total" 
                :pageSize="items.per_page" 
                :current="items.current_page"
                @change="pageChange" 
                show-less-items
              />
            </a-flex>
          </template>
        </a-list>
      </a-card>
    </div>

    <!-- DETAIL MODAL -->
    <a-modal 
      v-model:open="detailModal" 
      :footer="null" 
      centered
      width="600px"
      title="Notification Detail"
    >
      <div v-if="selectedItem" style="padding-top: 12px">
        <a-flex vertical gap="16">
          <a-flex align="center" gap="16">
            <a-avatar :size="64" :src="selectedItem.payload.avatar">
               <template #icon><BellOutlined /></template>
            </a-avatar>
            <div>
              <a-typography-title :level="4" style="margin: 0">{{ selectedItem.payload.title }}</a-typography-title>
              <a-typography-text type="secondary">{{ selectedItem.payload.subtitle }}</a-typography-text>
            </div>
          </a-flex>

          <a-divider style="margin: 0" />

          <div class="message-content" v-html="selectedItem.payload.message"></div>

          <a-descriptions v-if="selectedItem.payload.meta" title="Details" bordered size="small" :column="2">
            <a-descriptions-item v-for="(v, k) in selectedItem.payload.meta" :key="k" :label="k">
              {{ v }}
            </a-descriptions-item>
          </a-descriptions>

          <a-flex v-if="selectedItem.payload.tags?.length" gap="8">
            <a-tag v-for="tag in selectedItem.payload.tags" :key="tag" color="blue">#{{ tag }}</a-tag>
          </a-flex>

          <a-flex justify="space-between" align="center">
            <a-typography-text type="secondary">
              <CalendarOutlined style="margin-right: 4px" />
              {{ selectedItem.time }}
            </a-typography-text>
            <a-space>
              <a-button danger @click="deleteItem(selectedItem.id); detailModal=false">Delete</a-button>
              <a-button type="primary" v-if="selectedItem.payload.url" @click="go(selectedItem.payload.url)">
                Open Link <ArrowRightOutlined />
              </a-button>
            </a-space>
          </a-flex>
        </a-flex>
      </div>
    </a-modal>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { router } from "@inertiajs/vue3";
import { reactive, ref, computed } from "vue";
import axios from "axios";
import { message } from "ant-design-vue";
import { 
    SearchOutlined, BellOutlined, ClockCircleOutlined,
    EyeOutlined, DeleteOutlined, ArrowRightOutlined,
    CalendarOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
    items: Object,
    filters: Object
});

const filters = reactive({ ...props.filters });
const loading = ref(false);
const detailModal = ref(false);
const selectedItem = ref(null);

const unreadCount = computed(() => props.items.data.filter(i => !i.is_read).length);

const filter = () => {
    loading.value = true;
    router.get("/notifications", filters, { 
        preserveScroll: true,
        onFinish: () => loading.value = false 
    });
};

const pageChange = (page) => {
    loading.value = true;
    router.get("/notifications", { ...filters, page }, { 
        preserveScroll: true,
        onFinish: () => loading.value = false 
    });
};

const markAllRead = async () => {
    try {
        await axios.post("/api/notifications/mark-all-read");
        // Update local state instead of full page reload
        props.items.data.forEach(item => item.is_read = true);
        message.success("All marked as read");
    } catch (err) {
        message.error("Failed to mark as read");
    }
};

const go = (url) => { window.location.href = url; };

const timeAgo = (date) => {
    const seconds = Math.floor((new Date() - new Date(date)) / 1000);
    if (seconds < 60) return "Just now";
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}m ago`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h ago`;
    const days = Math.floor(hours / 24);
    if (days === 1) return "Yesterday";
    return `${days}d ago`;
};

const openDetail = async (id) => {
    try {
        const res = await fetch(`/notifications/${id}`, {
            headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) throw new Error("Failed to load");
        const data = await res.json();
        data.time = new Date(data.created_at).toLocaleString();
        selectedItem.value = data;
        detailModal.value = true;
        
        // Mark as read locally
        const itemInList = props.items.data.find(i => i.id === id);
        if(itemInList) itemInList.is_read = true;
    } catch (e) {
        console.error(e);
        message.error("Failed to load details");
    }
};

const deleteItem = async (id) => {
    try {
        await axios.delete(`/api/notifications/${id}`);
        // Remove item from local list
        const index = props.items.data.findIndex(i => i.id === id);
        if (index !== -1) props.items.data.splice(index, 1);
        message.success("Deleted");
    } catch (err) {
        message.error("Failed to delete");
    }
};
</script>

<style scoped>
.noti-item {
  padding: 16px 24px !important;
  cursor: pointer;
  transition: all 0.3s;
  border-bottom: 1px solid #f0f0f0;
}
.noti-item:hover {
  background: #fff6c63c !important;
}
.message-content {
  line-height: 1.6;
  color: #595959;
}
:deep(.message-content p) {
  margin-bottom: 8px;
}
</style>