<template>
  <a-dropdown :trigger="['click']" placement="bottomRight" :open="open" @openChange="open = $event">
    <a-badge :count="unreadCount" :offset="[-2, 2]" size="small" class="cursor-pointer">
      <BellOutlined 
        :class="{ 'ringing': unreadCount > 0 }" 
        class="text-xl transition-colors text-gray-500 dark:text-gray-400 hover:text-primary" 
      />
    </a-badge>

    <template #overlay>
      <NotificationListCard
        class="w-[380px]"
        :notifications="notifications"
        :unread-count="unreadCount"
        @markAllRead="markAllRead"
        @openItem="openItem"
        @goToAll="goToAll"
      />

    </template>
  </a-dropdown>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed, h } from "vue";
import { router } from '@inertiajs/vue3'
import axios from "axios";
import { BellOutlined } from "@ant-design/icons-vue";
import { message, notification } from "ant-design-vue";
import { usePage } from "@inertiajs/vue3";
import { useI18n } from 'vue-i18n';
import { setFaviconBadge } from "@/utils/browser/favicon";
import NotificationListCard from "./components/NotificationListCard.vue";

const notifications = ref([]);
const unreadCount = ref(0);
const open = ref(false);

let currentSubscribedUserId = null;

const updateTitle = (count) => {
    const base = document.title.replace(/^\(\d+\)\s*/, '');
    document.title = count > 0 ? `(${count}) ${base}` : base;
};

const { t } = useI18n();
const page = usePage();
const userId = computed(() => page.props.auth?.user?.id);

const loadNotifications = async () => {
    if (!userId.value) return;
    try {
        const { data } = await axios.get("/notifications/data");
        const list = Array.isArray(data) ? data : (data.data || []); 
        notifications.value = list.map(n => ({
            id: n.id,
            is_read: !!n.read_at,
            title: n.payload?.title || '',
            message: n.payload?.message || '',
            url: n.payload?.url || '',
            created_at: n.created_at
        }));
        unreadCount.value = notifications.value.filter(n => !n.is_read).length;
        setFaviconBadge(unreadCount.value);
    } catch (err) { console.error(err); }
};

const markAllRead = async () => {
    try {
        await axios.post("/notifications/mark-all-read");
        notifications.value = notifications.value.map(n => ({ ...n, is_read: true }));
        unreadCount.value = 0;
        message.success(t('msg_marked_all_read'));
        updateTitle(0);
        setFaviconBadge(0);
    } catch (err) { console.error(err); }
};

const goToAll = () => { open.value = false; router.get('/notifications'); };

const markOneRead = async (item) => {
    try {
        if (item.is_read) return;
        await axios.post(`/notifications/${item.id}/read`);
        item.is_read = true;
        unreadCount.value = Math.max(0, unreadCount.value - 1);
        updateTitle(unreadCount.value);
        setFaviconBadge(unreadCount.value);
    } catch (err) {}
};

const openItem = async (item) => {
    if (!item.is_read) await markOneRead(item);
    if (item.url) window.location.href = item.url;
};

const showToast = (payload) => {
    notification.success({ message: payload.title, description: payload.message, placement: "bottomRight" });
};

const notificationAudio = typeof Audio !== 'undefined' ? new Audio('/sounds/notification.mp3') : null;
const isAudioUnlocked = ref(false);

const unlockAudio = () => {
    if (notificationAudio && !isAudioUnlocked.value) {
        notificationAudio.play().then(() => {
            notificationAudio.pause();
            notificationAudio.currentTime = 0;
            isAudioUnlocked.value = true;
            document.removeEventListener('click', unlockAudio);
            document.removeEventListener('touchstart', unlockAudio);
            console.log('Audio successfully unlocked for this session');
        }).catch(err => console.log('Audio unlock failed:', err));
    }
};

const playNotificationSound = () => {
    console.log('🔔 Attempting to play notification sound...');
    if (notificationAudio) {
        notificationAudio.currentTime = 0;
        notificationAudio.play()
            .then(() => console.log('✅ Sound played successfully'))
            .catch(err => {
                console.warn('❌ Audio playback blocked by phone policy.', err);
            });
    }
    if ('vibrate' in navigator) {
        navigator.vibrate([200, 100, 200]);
        console.log('📳 Phone vibration triggered');
    }
};

const requestNotificationPermission = async () => {
    if ('Notification' in window) {
        return await Notification.requestPermission();
    }
    return 'default';
};

const checkAndPromptPermission = () => {
    if ('Notification' in window && Notification.permission === 'default') {
        const key = `notif-prompt-${Date.now()}`;
        notification.info({
            message: t('enable_notifications') || 'អនុញ្ញាតការជូនដំណឹង (Enable Notifications)',
            description: t('enable_notifications_desc') || 'សូមអនុញ្ញាតការជូនដំណឹង ដើម្បីទទួលបានព័ត៌មានថ្មីៗនៅលើទូរស័ព្ទរបស់អ្នក ទោះបីជាអ្នកបិទកម្មវិធីក៏ដោយ។',
            btn: () => h(
                'a-button',
                {
                    type: 'primary',
                    size: 'small',
                    style: { borderRadius: '6px', background: '#3a9bdb', borderColor: '#3a9bdb' },
                    onClick: () => {
                        notification.destroy(key);
                        requestNotificationPermission().then((permission) => {
                            if (permission === 'granted') {
                                subscribePush();
                                message.success(t('msg_notifications_enabled') || 'ការជូនដំណឹងត្រូវបានបើកដោយជោគជ័យ!');
                            }
                        });
                    },
                },
                t('enable_btn') || 'យល់ព្រមបើក (Enable Now)'
            ),
            key,
            duration: 0,
            placement: 'bottomRight',
            style: { borderRadius: '12px' }
        });
    }
};

const showNativeNotification = (payload) => {
    if ('Notification' in window && Notification.permission === 'granted' && document.visibilityState !== 'visible') {
        new Notification(payload.title, {
            body: payload.message,
            icon: '/img/logo/logo.png',
            tag: 'nmu-notification',
            badge: '/img/logo/logo.png'
        });
    }
};

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding)
        .replace(/\-/g, '+')
        .replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

const subscribePush = async () => {
    if (!('serviceWorker' in navigator)) return;
    if (!('PushManager' in window)) return;
    try {
        const registration = await navigator.serviceWorker.ready;
        const existingSubscription = await registration.pushManager.getSubscription();
        if (existingSubscription) return;

        const { data } = await axios.get('/notifications/vapid-key');
        if (!data.publicKey) return;

        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(data.publicKey)
        });

        await axios.post('/notifications/subscription', subscription);
    } catch (err) {
        console.error('❌ PWA: Web Push subscription failed:', err);
    }
};

const subscribeEcho = () => {
    if (!userId.value) return;
    if (!window.Echo) {
        setTimeout(subscribeEcho, 500);
        return;
    }
    if (currentSubscribedUserId === userId.value) return;
    if (currentSubscribedUserId) {
        window.Echo.leave(`notification.user.${currentSubscribedUserId}`);
    }
    currentSubscribedUserId = userId.value;

    window.Echo.private(`notification.user.${userId.value}`)
        .stopListening('.system.notification')
        .listen('.system.notification', (e) => {
            const newItem = {
                id: crypto.randomUUID(),
                is_read: false,
                title: e.payload.title,
                message: e.payload.message,
                url: e.payload.url || '',
                created_at: new Date().toISOString(),
            };
            notifications.value.unshift(newItem);
            unreadCount.value++;
            updateTitle(unreadCount.value);
            setFaviconBadge(unreadCount.value);
            showToast(e.payload);
            showNativeNotification(e.payload);
            playNotificationSound();
        });
};

onMounted(() => {
    if (page.props.auth?.user) {
        loadNotifications();
        subscribeEcho();
        setTimeout(() => {
            if (Notification.permission === 'default') {
                checkAndPromptPermission();
            } else if (Notification.permission === 'granted') {
                subscribePush();
            }
        }, 2000);

        document.addEventListener('click', unlockAudio);
        document.addEventListener('touchstart', unlockAudio);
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
