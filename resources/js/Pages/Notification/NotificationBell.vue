<template>
  <a-dropdown :trigger="['click']" placement="bottomRight" :open="open" @openChange="open = $event">
    
    <a-badge :count="unreadCount" :offset="[-2, 2]" size="small" style="cursor: pointer; ">
      <BellOutlined :class="{ 'ringing': unreadCount > 0 }" style="font-size: 20px; color: #64748b" />
    </a-badge>


    <template #overlay>
      <a-card :bordered="false" style="width: 380px; box-shadow: 0 6px 16px rgba(0,0,0,0.08);" :body-style="{ padding: 0 }">
        <template #title>
          <a-flex align="center" justify="space-between">
            <a-space>
              <a-typography-text strong>{{ t('notifications') }}</a-typography-text>
              <a-badge v-if="unreadCount > 0" :count="unreadCount" :number-style="{ backgroundColor: '#ff4d4f' }" size="small" />
            </a-space>
            <a-button type="text" size="small" @click="markAllRead" :disabled="unreadCount === 0">
              <template #icon><CheckOutlined /></template>
            </a-button>
          </a-flex>
        </template>

        <div style="max-height: 450px; overflow-y: auto;">
          <a-list item-layout="horizontal" :data-source="notifications" :split="false">
            <template #renderItem="{ item }">
              <a-list-item 
                @click="openItem(item)" 
                style="padding: 12px 16px; transition: background 0.3s; cursor: pointer;"
                class="noti-item-hover"
              >
                <a-list-item-meta>
                  <template #avatar>
                    <a-badge :dot="!item.read_at" color="blue" :offset="[-2, 2]">
                      <a-avatar :size="40" :src="item.payload.avatar"><template #icon><NotificationOutlined /></template></a-avatar>
                    </a-badge>
                  </template>
                  <template #title>
                    <a-flex justify="space-between" align="baseline">
                      <a-typography-text :strong="!item.read_at" style="font-size: 14px">{{ item.payload.title }}</a-typography-text>
                      <a-typography-text type="secondary" style="font-size: 11px">{{ timeAgo(item.time) }}</a-typography-text>
                    </a-flex>
                  </template>
                  <template #description>
                    <a-flex vertical gap="8">
                      <a-typography-paragraph type="secondary" ellipsis :content="item.payload.message" style="margin: 0; font-size: 13px" />
              <a-space v-if="item.payload.actions?.length" @click.stop>
    <Link 
      v-for="(btn, i) in item.payload.actions" 
      :key="i" 
      :href="btn.url || '#'" 
      @click="runAction(item, btn)"
    >
      <a-button size="small" :type="btn.type === 'primary' ? 'primary' : 'default'">
        {{ btn.label }}
      </a-button>
    </Link>
  </a-space>
                    </a-flex>
                  </template>
                </a-list-item-meta>
              </a-list-item>
            </template>
            <template #emptyText>
              <div style="padding: 40px 0;"><a-empty :image="Empty.PRESENTED_IMAGE_SIMPLE" :description="t('notificationsempty')" /></div>
            </template>
          </a-list>
        </div>

        <template #actions>
          <a-button type="link" block @click="goToAll">{{ t('view_all_history') }}</a-button>
        </template>
      </a-card>
    </template>
  </a-dropdown>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from "vue";
import { router } from '@inertiajs/vue3'
import axios from "axios";
import { BellOutlined, NotificationOutlined, CheckOutlined } from "@ant-design/icons-vue";
import { message, notification, Empty } from "ant-design-vue";
import { usePage, Link } from "@inertiajs/vue3";
import { useI18n } from 'vue-i18n';
import { setFaviconBadge } from "@/utils/browser/favicon";

const notifications = ref([]);
const unreadCount = ref(0);
const open = ref(false);

// Track current subscription to prevent duplicate listeners
let currentSubscribedUserId = null;

// Update browser tab title with unread count
const updateTitle = (count) => {
    const base = document.title.replace(/^\(\d+\)\s*/, '');
    document.title = count > 0 ? `(${count}) ${base}` : base;
};

const { t } = useI18n();
const page = usePage();
const userId = computed(() => page.props.auth?.user?.id);

const timeAgo = (dateString) => dateString; 
const loadNotifications = async () => {
    if (!userId.value) return; // ✅ Security check
    try {
        const { data } = await axios.get("/notifications/data");
        const list = Array.isArray(data) ? data : (data.data || []); 
        notifications.value = list.map(n => ({ ...n, time: new Date(n.created_at).toLocaleString() }));
        unreadCount.value = notifications.value.filter(n => !n.read_at).length;
        // updateTitle(unreadCount.value);
        setFaviconBadge(unreadCount.value);
    } catch (err) { console.error(err); }
};

const markAllRead = async () => {
    try {
        await axios.post("/notifications/mark-all-read");
        notifications.value = notifications.value.map(n => ({ ...n, read_at: new Date() }));
        unreadCount.value = 0;
        message.success(t('msg_marked_all_read'));
        updateTitle(0);
        setFaviconBadge(0);
    } catch (err) { console.error(err); }
};

const goToAll = () => { open.value = false; router.get('/notifications'); };

const runAction = async (item, btn) => {
    if (btn.action === "open_url" && item.payload.url) window.location.href = item.payload.url;
    else if (btn.action === "remove") await deleteNotification(item.id);
    else if (btn.action === "mark_read") await markOneRead(item);
};

const markOneRead = async (item) => {
    try {
        if(item.read_at) return;
        await axios.post(`/notifications/${item.id}/read`);
        item.read_at = new Date();
        unreadCount.value = Math.max(0, unreadCount.value - 1);
        updateTitle(unreadCount.value);
        setFaviconBadge(unreadCount.value);
    } catch (err) {}
};

const deleteNotification = async (id) => {
    try {
        await axios.delete(`/notifications/${id}`);
        notifications.value = notifications.value.filter(x => x.id !== id);
        unreadCount.value = notifications.value.filter(n => !n.read_at).length;
        message.success(t('msg_deleted'));
        updateTitle(unreadCount.value);
        setFaviconBadge(unreadCount.value);
    } catch (err) { message.error(t('msg_failed')); }
};

const openItem = async (item) => {
    if (!item.read_at) await markOneRead(item);
    if (item.payload.url) window.location.href = item.payload.url;
};

const showToast = (payload) => {
    notification.success({ message: payload.title, description: payload.message, placement: "bottomRight" });
};

// Sound notification
const notificationAudio = typeof Audio !== 'undefined' ? new Audio('/sounds/notification.mp3') : null;
const playNotificationSound = () => {
    if (notificationAudio) {
        notificationAudio.currentTime = 0;
        notificationAudio.play().catch(err => console.warn('Audio playback delayed or blocked by browser policy:', err));
    }
};

// Subscribe to Echo private channel, with retry in case Echo loads slightly late
const subscribeEcho = () => {
    if (!userId.value) return; // ✅ Security check
    if (!window.Echo) {
        setTimeout(subscribeEcho, 500);
        return;
    }

    // Prevent duplicate listeners for the same user
    if (currentSubscribedUserId === userId.value) return;

    // Cleanup previous listener if user changed
    if (currentSubscribedUserId) {
        window.Echo.leave(`notification.user.${currentSubscribedUserId}`);
    }

    currentSubscribedUserId = userId.value;
    console.log("Subscribing to Echo for user:", userId.value);

    window.Echo.private(`notification.user.${userId.value}`)
        .stopListening('.system.notification') // Ensure no other listener on this channel for this event
        .listen('.system.notification', (e) => {
            const newItem = {
                id: crypto.randomUUID(),
                payload: e.payload,
                created_at: new Date().toISOString(),
                time: new Date().toLocaleString(),
                read_at: null,
            };
            notifications.value.unshift(newItem);
            unreadCount.value++;
            updateTitle(unreadCount.value);
            setFaviconBadge(unreadCount.value);
            showToast(e.payload);
            playNotificationSound();
        });
};

onMounted(() => {
    if (page.props.auth?.user) {
        loadNotifications();
        subscribeEcho();
    }
});

onUnmounted(() => {
    if (window.Echo && userId.value) {
        window.Echo.leave(`notification.user.${userId.value}`);
        currentSubscribedUserId = null;
    }
});
</script>

<style scoped>
.noti-item-hover:hover { background: rgba(0,0,0,0.02) !important; }

.ringing {
  animation: bell-swing 2s ease-in-out infinite;
  transform-origin: top center;
}
@keyframes bell-swing {
  0%, 100% { transform: rotate(0); }
  10% { transform: rotate(15deg); }
  20% { transform: rotate(-12deg); }
  30% { transform: rotate(8deg); }
  40% { transform: rotate(-5deg); }
  50% { transform: rotate(0); }
}
</style>
