<template>
    <div ref="wrapper" class="notification-wrapper">
        <a-dropdown :trigger="['click']"   placement="bottomRight" :open="open" @openChange="open = $event">

            <!-- Bell Icon -->
            <template #default>
                <a-badge :count="unreadCount">
                    <a-avatar shape="square">
                        <template #icon>
                            <BellOutlined />
                        </template>
                    </a-avatar>
                </a-badge>
            </template>

            <!-- Dropdown Panel -->
            <template #overlay>

                <a-card :title="$t('notifications')" :bordered="false" class="p-0 m-0" bodyStyle="{ padding: '0' }">

                    <template #extra>
                        <a @click="markAllRead">{{ $t('mark_all_read') }}</a>
                    </template>

                    <div class="noti-card fade-in">

                        <!-- LIST -->
                        <a-list v-if="notifications.length" class="noti-list smooth-scroll">

                            <a-list-item v-for="item in notifications" :key="item.id"
                                :class="[item.read_at ? 'item-read' : 'item-unread', 'noti-item']"
                                style="position: relative; border-radius: 20px; margin-bottom: 5px;"
                                @click="openItem(item)">

                                <a-list-item-meta>
                                    <!-- Avatar -->
                                    <template #avatar>
                                        <div class="fb-avatar-wrapper">
                                            <a-avatar :size="42" class="avatar-shadow"
                                                :src="item.payload.avatar || null">
                                                <template #icon>
                                                    <NotificationOutlined />
                                                </template>
                                            </a-avatar>

                                            <!-- Overlay icon -->
                                            <div class="fb-icon-overlay">
                                                <MessageOutlined />
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Title -->
                                    <template #title>
                                        <span class="noti-title">{{ item.payload.title }}</span>
                                    </template>


                                    <!-- Description -->
                                    <template #description>

                                        <!-- Short preview -->
                                        <div class="noti-message">
                                            {{ item.payload.message.substring(0, 120) }}...
                                        </div>

                                        <!-- COLLAPSE: Full message -->
                                        <!-- <a-collapse ghost accordion class="noti-collapse">
                                            <a-collapse-panel key="1" header="📨 View full message">
                                                <div class="full-message" v-html="item.payload.message"></div>
                                            </a-collapse-panel>
                                        </a-collapse> -->

                                        <!-- TIME -->
                                        <div class="noti-time">
                                            <ClockCircleOutlined />
                                            <span>{{ item.time }}</span>
                                        </div>

                                        <!-- ACTION BUTTONS -->
                                        <div v-if="item.payload.actions?.length">
                                            <a-space>
                                                <a-button v-for="(btn, i) in item.payload.actions" :key="i" size="small"
                                                    :type="btn.type ?? 'default'" :danger="btn.danger ?? false"
                                                    :ghost="btn.ghost ?? false" @click.stop="runAction(item, btn)">
                                                    {{ btn.label }}

                                        

                                                </a-button>
                                            </a-space>

                                     

                                    
                                        </div>

                                    </template>
                                </a-list-item-meta>

                                <!-- unread dot -->
                                <a-badge v-if="!item.read_at" status="processing" />

                            </a-list-item>

                            <!-- Footer -->
                            <div class="noti-footer mt-3">
                                <a-button block type="primary" ghost size="large" @click="goToAll" class="footer-btn">
                                    📄 View All Notifications
                                </a-button>
                            </div>

                        </a-list>

                        <!-- EMPTY -->
                        <a-empty v-else :description="$t('notificationsempty')" style="padding: 20px" />

                    </div>

                </a-card>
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
        ClockCircleOutlined,
        NotificationOutlined,
        MessageOutlined
    } from "@ant-design/icons-vue";

    import { message, notification } from "ant-design-vue";
    import { usePage } from "@inertiajs/vue3";

    import { updateTitle } from "@/utils/browser/title";
    import { setFaviconBadge } from "@/utils/browser/favicon";

    const notifications = ref([]);
    const unreadCount = ref(0);
    const open = ref(false);

    const page = usePage();
    const userId = page.props.auth?.user?.id ?? 1;

    /* ===================================================
       LOAD NOTIFICATIONS (Axios)
    =================================================== */
    const loadNotifications = async () => {
        try {
            const { data } = await axios.get("/api/notifications");

            notifications.value = data.map(n => ({
                ...n,
                time: new Date(n.created_at).toLocaleString(),
            }));

            unreadCount.value = notifications.value.filter(n => !n.read_at).length;
            updateTitle(unreadCount.value);
            setFaviconBadge(unreadCount.value);


        } catch (err) {
            console.error(err);
            message.error("❌ មិនអាចទាញការជូនដំណឹងបានទេ!");
        }
    };


    /* ===================================================
       MARK ALL READ
    =================================================== */
    const markAllRead = async () => {
        try {
            await axios.post("/api/notifications/mark-all-read");

            notifications.value = notifications.value.map(n => ({
                ...n,
                read_at: new Date(),
            }));

            unreadCount.value = 0;

            message.success("📨 ការជូនដំណឹងទាំងអស់ត្រូវបានអានរួច!");

        } catch (err) {
            console.error(err);
            message.error("❌ បានកើតបញ្ហា!");
        }
    };


    const goToAll = () => {
        router.get('/notifications')
    }

    /* ===================================================
       RUN ACTIONS (remove, mark_read, etc)
    =================================================== */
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

            case "mark_unread":
                await markOneUnread(item);
                break;
        }
    };

    /* Single read */
    const markOneRead = async (item) => {
        try {
            await axios.post(`/api/notifications/${item.id}/read`);
            item.read_at = new Date();
            unreadCount.value--;
        } catch (err) {
            message.error("❌ មិនអាចសម្គាល់ថាអានបាន!");
        }
    };

    /* Single unread */
    const markOneUnread = (item) => {
        item.read_at = null;
        unreadCount.value++;
    };


    /* ===================================================
       DELETE NOTIFICATION
    =================================================== */
    const deleteNotification = async (id) => {
        try {
            await axios.delete(`/api/notifications/${id}`);

            notifications.value = notifications.value.filter(x => x.id !== id);
            message.success("🗑 លុបការជូនដំណឹងរួចរាល់!");

        } catch (err) {
            console.error(err);
            message.error("❌ មិនអាចលុបបាន!");
        }
    };


    /* ===================================================
       CLICK OPEN NOTIFICATION
    =================================================== */
    const openItem = async (item) => {
        if (!item.read_at) {
            await markOneRead(item);
        }

        if (item.payload.url) window.location.href = item.payload.url;
    };


    /* ===================================================
       TOAST POPUP (Realtime)
    =================================================== */
    const showToast = (payload) => {
        notification.open({
            message: payload.title,
            description: payload.message,
            duration: 4,
            placement: "topRight",
        });
    };


    /* ===================================================
       REALTIME LISTENER (Echo)
    =================================================== */
    onMounted(() => {
        loadNotifications();

        window.Echo
            .private(`notification.user.${userId}`)
            .listen(".system.notification", (e) => {

                notifications.value.unshift({
                    id: crypto.randomUUID(),
                    payload: e.payload,
                    created_at: new Date(),
                    time: "Just now",
                    read_at: null,
                });

                unreadCount.value++;

                showToast(e.payload);
                updateTitle(unreadCount.value);
                setFaviconBadge(unreadCount.value);
            });
    });
</script>


<style scoped>
    .noti-card {
        width: 350px;
        max-height: 400px;
        overflow-y: auto;
    }

    /* Collapse style */
    .noti-collapse {
        margin-top: 6px;
    }

    .noti-collapse .ant-collapse-header {
        padding: 0 !important;
        font-size: 13px;
        color: #3f51b5;
    }

    .full-message {
        font-size: 13px;
        line-height: 1.5;
        color: #444;
    }

    /* Avatar overlay */
    .fb-avatar-wrapper {
        position: relative;
        display: inline-block;
    }

    .fb-icon-overlay {
        position: absolute;
        bottom: -2px;
        right: -2px;
        background: white;
        border-radius: 50%;
        padding: 2px;
        width: 20px;
        height: 20px;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Title + Message */
    .noti-title {
        font-weight: 600;
        font-size: 14px;
    }

    .noti-message {
        font-size: 13px;
        opacity: 0.85;
    }

    /* Time row */
    .noti-time {
        font-size: 12px;
        opacity: 0.7;
        margin-top: 4px;
        display: flex;
        gap: 4px;
        align-items: center;
    }

    /* Footer button */
    .footer-btn {
        border-radius: 10px;
    }

</style>
