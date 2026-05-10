<template>
  <a-dropdown :trigger="['click']" placement="bottomRight" :open="open" @openChange="open = $event">
    
    <a-badge :count="unreadCount" :offset="[-2, 2]" size="small" class="cursor-pointer">
      <BellOutlined 
        :class="{ 'ringing': unreadCount > 0 }" 
        class="text-xl transition-colors text-gray-500 dark:text-gray-400 hover:text-primary" 
      />
    </a-badge>


    <template #overlay>
      <a-card 
        :bordered="false" 
        class="w-[380px] shadow-2xl !rounded-2xl overflow-hidden border dark:bg-gray-800 dark:border-gray-700" 
        :body-style="{ padding: 0 }"
      >
        <template #title>
          <div class="flex items-center justify-between">
            <a-space>
              <span class="font-bold text-[15px] dark:text-gray-100">{{ t('notifications') }}</span>
              <a-badge v-if="unreadCount > 0" :count="unreadCount" class="!bg-red-500" size="small" />
            </a-space>
            <a-button type="text" size="small" @click="markAllRead" :disabled="unreadCount === 0" class="!flex !items-center !justify-center">
              <template #icon><CheckOutlined /></template>
            </a-button>
          </div>
        </template>

        <div class="max-h-[450px] overflow-y-auto">
          <a-list item-layout="horizontal" :data-source="notifications" :split="false">
            <template #renderItem="{ item }">
              <a-list-item 
                @click="openItem(item)" 
                class="!px-4 !py-3 cursor-pointer transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/50"
                :class="{ 'bg-blue-50/30 dark:bg-blue-900/10': !item.read_at }"
              >
                <a-list-item-meta>
                  <template #avatar>
                    <a-badge :dot="!item.read_at" color="blue" :offset="[-2, 2]">
                      <a-avatar :size="40" :src="item.payload.avatar" class="border border-gray-100 dark:border-gray-700">
                        <template #icon><NotificationOutlined /></template>
                      </a-avatar>
                    </a-badge>
                  </template>
                  <template #title>
                    <div class="flex justify-between items-baseline gap-2">
                      <span class="text-sm dark:text-gray-200" :class="!item.read_at ? 'font-bold' : 'font-medium'">
                        {{ item.payload.title }}
                      </span>
                      <span class="text-[11px] text-gray-400 whitespace-nowrap">{{ timeAgo(item.time) }}</span>
                    </div>
                  </template>
                  <template #description>
                    <div class="flex flex-col gap-2">
                      <div class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed">
                        {{ item.payload.message }}
                      </div>
                      <a-space v-if="item.payload.actions?.length" @click.stop>
                        <Link 
                          v-for="(btn, i) in item.payload.actions" 
                          :key="i" 
                          :href="btn.url || '#'" 
                          @click="runAction(item, btn)"
                        >
                          <Btn size="small" 
                            :gradient="btn.type === 'primary' ? 'primary' : ''"
                            class="!text-[11px] !h-7 !rounded-lg !px-3"
                            :text="btn.label"
                          />
                        </Link>
                      </a-space>
                    </div>
                  </template>
                </a-list-item-meta>
              </a-list-item>
            </template>
            <template #emptyText>
              <div class="py-10">
                <a-empty :image="Empty.PRESENTED_IMAGE_SIMPLE" :description="t('notificationsempty')" class="dark:opacity-50" />
              </div>
            </template>
          </a-list>
        </div>

        <template #actions>
          <Btn type="link" block @click="goToAll" class="!font-bold" :text="t('view_all_history')" />
        </template>
      </a-card>
    </template>
  </a-dropdown>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed, h } from "vue";
import { router } from '@inertiajs/vue3'
import axios from "axios";
import { BellOutlined, NotificationOutlined, CheckOutlined } from "@ant-design/icons-vue";
import { message, notification, Empty } from "ant-design-vue";
import { usePage, Link } from "@inertiajs/vue3";
import { useI18n } from 'vue-i18n';
import { setFaviconBadge } from "@/utils/browser/favicon";
import Btn from '@/Pages/components/buttons/Btn.vue';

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

const timeAgo = (dateString) => dateString; 

const loadNotifications = async () => {
    if (!userId.value) return;
    try {
        const { data } = await axios.get("/notifications/data");
        const list = Array.isArray(data) ? data : (data.data || []); 
        notifications.value = list.map(n => ({ ...n, time: new Date(n.created_at).toLocaleString() }));
        unreadCount.value = notifications.value.filter(n => !n.read_at).length;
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

const notificationAudio = typeof Audio !== 'undefined' ? new Audio('/sounds/notification.mp3') : null;
const isAudioUnlocked = ref(false);

const unlockAudio = () => {
    if (notificationAudio && !isAudioUnlocked.value) {
        notificationAudio.play().then(() => {
            notificationAudio.pause();
            notificationAudio.currentTime = 0;
            isAudioUnlocked.value = true;
            // Remove all triggers once unlocked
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
                console.warn('❌ Audio playback blocked by phone policy. Tap the screen to enable sound.', err);
            });
    }
    
    // Vibrate the phone (if supported)
    if ('vibrate' in navigator) {
        navigator.vibrate([200, 100, 200]); // Vibrate for 200ms, pause 100ms, vibrate 200ms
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
            duration: 0, // Stay until clicked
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

// --- Web Push Subscription Logic ---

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
    if (!('serviceWorker' in navigator)) {
        console.warn('❌ PWA: Service Worker is not supported on this browser.');
        return;
    }
    if (!('PushManager' in window)) {
        console.warn('❌ PWA: Push Manager is not supported. (On iPhone, you MUST use "Add to Home Screen")');
        return;
    }

    try {
        const registration = await navigator.serviceWorker.ready;
        console.log('📦 PWA: Service Worker is ready for Push');
        
        // Check if subscription already exists
        const existingSubscription = await registration.pushManager.getSubscription();
        if (existingSubscription) {
            console.log('✅ PWA: Already subscribed to Push');
            return;
        }

        const { data } = await axios.get('/notifications/vapid-key');
        if (!data.publicKey) {
            console.error('❌ PWA: Could not retrieve VAPID Public Key from server');
            return;
        }
        
        console.log('🔑 PWA: Subscribing with Public Key...');
        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(data.publicKey)
        });

        await axios.post('/notifications/subscription', subscription);
        console.log('🚀 PWA: Successfully subscribed to Web Push!');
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
            showNativeNotification(e.payload);
            playNotificationSound();
        });
};

onMounted(() => {
    if (page.props.auth?.user) {
        loadNotifications();
        subscribeEcho();
        
        // Use a small delay to ensure UI is ready, then check permission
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






