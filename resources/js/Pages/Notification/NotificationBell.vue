<template>
  <div ref="wrapper" class="notification-wrapper">
    <!-- 
      1. TRIGGER AREA 
      Removed standard Avatar, replaced with a Custom 3D Button
    -->
    <a-dropdown 
      :trigger="['click']" 
      placement="bottomRight" 
      :open="open" 
      @openChange="open = $event"
      overlayClassName="modern-dropdown-overlay"
    >
      <!-- The 3D Bell Trigger -->
      <div class="trigger-container">
        <div class="bell-3d-btn" :class="{ 'has-unread': unreadCount > 0 }">
           <a-badge :count="unreadCount" :offset="[-5, 5]">
             <div class="bell-icon-wrapper">
               <BellOutlined class="bell-icon" :class="{ 'ringing': unreadCount > 0 }" />
             </div>
           </a-badge>
        </div>
      </div>

      <!-- 2. DROPDOWN PANEL -->
      <template #overlay>
        <div class="glass-dropdown-panel">
          
          <!-- Header -->
          <div class="panel-header">
            <h3 class="panel-title">
              Notifications
              <span v-if="unreadCount > 0" class="counter-badge">{{ unreadCount }} New</span>
            </h3>
            <a-tooltip title="Mark all as read">
              <button class="action-icon-btn" @click="markAllRead">
                <i class="check-double-icon">✓✓</i>
              </button>
            </a-tooltip>
          </div>

          <!-- Body / List -->
          <div class="panel-body custom-scrollbar">
            
            <transition-group name="list-anim" tag="div">
              <div 
                v-for="item in notifications" 
                :key="item.id"
                class="modern-noti-item"
                :class="{ 'unread': !item.read_at }"
                @click="openItem(item)"
              >
                
                <!-- Avatar Section -->
                <div class="item-avatar-col">
                  <div class="avatar-3d-wrapper">
                     <a-avatar 
                        :size="40" 
                        :src="item.payload.avatar || null" 
                        class="main-avatar"
                        :style="{ backgroundColor: item.payload.avatar ? 'transparent' : '#eff6ff', color: '#3b82f6' }"
                     >
                        <template #icon><NotificationOutlined /></template>
                     </a-avatar>
                     <!-- Type Indicator Icon (Overlay) -->
                     <div class="type-badge">
                        <MessageOutlined />
                     </div>
                  </div>
                </div>

                <!-- Content Section -->
                <div class="item-content-col">
                  <div class="content-top">
                    <span class="item-title">{{ item.payload.title }}</span>
                    <span class="time-text">{{ timeAgo(item.time) }}</span>
                  </div>
                  
                  <p class="item-message">
                    {{ item.payload.message.substring(0, 100) }}{{ item.payload.message.length > 100 ? '...' : '' }}
                  </p>

                  <!-- Action Buttons -->
                  <div v-if="item.payload.actions?.length" class="action-row">
                    <button 
                      v-for="(btn, i) in item.payload.actions" 
                      :key="i"
                      class="modern-action-btn"
                      :class="btn.type === 'primary' ? 'btn-primary' : 'btn-default'"
                      @click.stop="runAction(item, btn)"
                    >
                      {{ btn.label }}
                    </button>
                  </div>
                </div>

                <!-- Unread Dot Indicator -->
                <div v-if="!item.read_at" class="unread-indicator"></div>
              
              </div>
            </transition-group>

            <!-- Empty State -->
            <div v-if="notifications.length === 0" class="empty-state">
              <div class="empty-icon">📭</div>
              <p>No new notifications</p>
            </div>

          </div>

          <!-- Footer -->
          <div class="panel-footer">
             <button class="view-all-btn" @click="goToAll">
                View All History
             </button>
          </div>

        </div>
      </template>
    </a-dropdown>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { router } from '@inertiajs/vue3'
import axios from "axios";
import {
    BellOutlined,
    NotificationOutlined,
    MessageOutlined,
} from "@ant-design/icons-vue";
import { message, notification } from "ant-design-vue";
import { usePage } from "@inertiajs/vue3";

// Logic imports
import { updateTitle } from "@/utils/browser/title";
import { setFaviconBadge } from "@/utils/browser/favicon";

// State
const notifications = ref([]);
const unreadCount = ref(0);
const open = ref(false);
const page = usePage();
const userId = page.props.auth?.user?.id ?? 1;

// Helper: Simple Time Formatter
const timeAgo = (dateString) => {
    // You can replace this with momentjs or dayjs if you have it
    // This is just a visual placeholder helper based on your original string
    return dateString; 
};

/* ================= ACTIONS & LOGIC (Kept from your code) ================= */

const loadNotifications = async () => {
    try {
        const { data } = await axios.get("/api/notifications");
        // Ensure data is array
        const list = Array.isArray(data) ? data : (data.data || []); 
        
        notifications.value = list.map(n => ({
            ...n,
            time: new Date(n.created_at).toLocaleString(), // formatting
        }));

        unreadCount.value = notifications.value.filter(n => !n.read_at).length;
        updateTitle(unreadCount.value);
        setFaviconBadge(unreadCount.value);
    } catch (err) {
        console.error(err);
        // message.error("Could not load notifications"); 
    }
};

const markAllRead = async () => {
    try {
        await axios.post("/api/notifications/mark-all-read");
        notifications.value = notifications.value.map(n => ({ ...n, read_at: new Date() }));
        unreadCount.value = 0;
        message.success("All marked as read");
    } catch (err) { console.error(err); }
};

const goToAll = () => router.get('/notifications');

const runAction = async (item, btn) => {
    switch (btn.action) {
        case "open_url":
            if (item.payload.url) window.location.href = item.payload.url;
            break;
        case "remove":
            await deleteNotification(item.id);
            break;
        case "mark_read":
            await markOneRead(item);
            break;
    }
};

const markOneRead = async (item) => {
    try {
        if(item.read_at) return;
        await axios.post(`/api/notifications/${item.id}/read`);
        item.read_at = new Date();
        unreadCount.value = Math.max(0, unreadCount.value - 1);
    } catch (err) {}
};

const deleteNotification = async (id) => {
    try {
        await axios.delete(`/api/notifications/${id}`);
        notifications.value = notifications.value.filter(x => x.id !== id);
        message.success("Deleted");
    } catch (err) { message.error("Failed to delete"); }
};

const openItem = async (item) => {
    if (!item.read_at) await markOneRead(item);
    if (item.payload.url) window.location.href = item.payload.url;
};

const showToast = (payload) => {
    notification.open({
        message: payload.title,
        description: payload.message,
        duration: 4,
        placement: "topRight",
        class: "modern-toast" // You can style this globally
    });
};

/* ================= ECHO LISTENER ================= */
onMounted(() => {
    loadNotifications();
    if(window.Echo) {
        window.Echo.private(`notification.user.${userId}`)
            .listen(".system.notification", (e) => {
                notifications.value.unshift({
                    id: crypto.randomUUID(),
                    payload: e.payload,
                    created_at: new Date(),
                    time: new Date().toLocaleString(),
                    read_at: null,
                });
                unreadCount.value++;
                showToast(e.payload);
                updateTitle(unreadCount.value);
                setFaviconBadge(unreadCount.value);
            });
    }
});
</script>

<style scoped>


.bell-3d-btn {

    border-radius: 50%;
    padding: 5px;

    /* Soft 3D Gradient */
    background: linear-gradient(145deg, #ffffff, #e6e6e6);

    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
}

.dark-mode .bell-3d-btn {
     background: linear-gradient(145deg, #1e1e1e, #2a2a2a);
}

.bell-3d-btn:hover {
    transform: translateY(-2px);

}

.bell-3d-btn:active {
    transform: translateY(2px);
    box-shadow: inset 2px 2px 5px #d1d1d1, inset -2px -2px 5px #ffffff;
}

.bell-icon {
    font-size: 20px;
    color: #64748b;
    transition: color 0.3s;
}

/* Active State (Unread) */
.bell-3d-btn.has-unread .bell-icon {
    color: #6366f1; /* Indigo */
}

.ringing {
    animation: ring-bell 2s ease-in-out infinite;
    transform-origin: top center;
}

@keyframes ring-bell {
    0% { transform: rotate(0); }
    10% { transform: rotate(15deg); }
    20% { transform: rotate(-15deg); }
    30% { transform: rotate(10deg); }
    40% { transform: rotate(-10deg); }
    50% { transform: rotate(0); }
    100% { transform: rotate(0); }
}

/* --- 2. GLASS DROPDOWN PANEL --- */
/* Note: We use ::v-deep or global styles to target the overlay if scoped styles fail for a-dropdown overlay. 
   Here we structure it inside the slot so it sits within the container provided by AntD */

.glass-dropdown-panel {
    width: 380px;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 24px;
    box-shadow: 
        0 20px 40px rgba(0,0,0,0.1), 
        0 0 0 1px rgba(255,255,255,0.5) inset;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    margin-top: 10px; /* Offset from trigger */
}

/* Header */
.panel-header {
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    background: rgba(255,255,255,0.4);
}

.panel-title {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 8px;
}

.counter-badge {
    background: #ef4444;
    color: white;
    font-size: 10px;
    padding: 2px 8px;
    border-radius: 20px;
    font-weight: 600;
    box-shadow: 0 2px 5px rgba(239, 68, 68, 0.4);
}

.action-icon-btn {
    border: none;
    background: transparent;
    cursor: pointer;
    color: #64748b;
    font-size: 14px;
    transition: color 0.2s;
}
.action-icon-btn:hover { color: #6366f1; }

/* Body */
.panel-body {
    max-height: 400px;
    overflow-y: auto;
    padding: 10px;
}

/* --- 3. MODERN NOTIFICATION ITEM --- */
.modern-noti-item {
    display: flex;
    gap: 12px;
    padding: 12px;
    margin-bottom: 8px;
    border-radius: 16px;
    background: transparent;
    transition: all 0.2s cubic-bezier(0.25, 0.8, 0.25, 1);
    position: relative;
    cursor: pointer;
    border: 1px solid transparent;
}

.modern-noti-item:hover {
    background: rgba(255, 255, 255, 0.6);
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    transform: scale(1.01);
}

/* Unread State */
.modern-noti-item.unread {
    background: rgba(238, 242, 255, 0.7); /* Very light blue */
}
.modern-noti-item.unread:hover {
    background: rgba(238, 242, 255, 0.95);
}

/* Avatar Column */
.item-avatar-col {
    flex-shrink: 0;
    padding-top: 4px;
}

.avatar-3d-wrapper {
    position: relative;
    width: 40px;
    height: 40px;
}

.main-avatar {
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 2px solid white;
}

.type-badge {
    position: absolute;
    bottom: -4px;
    right: -4px;
    width: 18px;
    height: 18px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 9px;
    border: 2px solid white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

/* Content Column */
.item-content-col {
    flex: 1;
    min-width: 0; /* Text truncation fix */
}

.content-top {
    display: flex;
    justify-content: space-between;
    margin-bottom: 4px;
    align-items: baseline;
}

.item-title {
    font-weight: 700;
    font-size: 13px;
    color: #334155;
}

.time-text {
    font-size: 10px;
    color: #94a3b8;
    white-space: nowrap;
    margin-left: 8px;
}

.item-message {
    font-size: 12px;
    color: #64748b;
    margin: 0;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Actions Row */
.action-row {
    margin-top: 8px;
    display: flex;
    gap: 6px;
}

.modern-action-btn {
    border: none;
    border-radius: 6px;
    padding: 4px 10px;
    font-size: 11px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-default {
    background: #f1f5f9;
    color: #475569;
}
.btn-default:hover { background: #e2e8f0; }

.btn-primary {
    background: #e0e7ff;
    color: #4338ca;
}
.btn-primary:hover { background: #c7d2fe; }

/* Unread Indicator Dot */
.unread-indicator {
    width: 8px;
    height: 8px;
    background: #6366f1;
    border-radius: 50%;
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    box-shadow: 0 0 8px rgba(99, 102, 241, 0.6);
}

/* --- 4. FOOTER & EMPTY STATE --- */
.panel-footer {
    padding: 12px;
    background: rgba(255,255,255,0.4);
    border-top: 1px solid rgba(0,0,0,0.05);
}

.view-all-btn {
    width: 100%;
    padding: 10px;
    border-radius: 12px;
    border: none;
    background: #1e293b;
    color: white;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
}

.view-all-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(30, 41, 59, 0.3);
}

.empty-state {
    padding: 40px 0;
    text-align: center;
    color: #94a3b8;
}
.empty-icon { font-size: 32px; margin-bottom: 8px; }

/* --- 5. ANIMATIONS & UTILS --- */
.list-anim-enter-active,
.list-anim-leave-active {
  transition: all 0.4s ease;
}
.list-anim-enter-from,
.list-anim-leave-to {
  opacity: 0;
  transform: translateY(10px);
}

/* Custom Scrollbar */
.custom-scrollbar::-webkit-scrollbar {
    width: 5px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(0, 0, 0, 0.1);
    border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: rgba(99, 102, 241, 0.5);
}
</style>