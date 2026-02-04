<template>
    <AuthenticatedLayout title="Notifications">

        <div class="page-wrapper custom-scrollbar">
            
            <!-- 🟢 HEADER SECTION -->
            <div class="page-header">
                <div class="header-content">
                    <div class="header-icon-3d">
                        <span class="bell-emoji">🔔</span>
                    </div>
                    <div>
                        <h2 class="page-title">Notifications Center</h2>
                        <p class="page-subtitle">Stay updated with latest activities</p>
                    </div>
                </div>
                
                <!-- Stats / Actions -->
                <div class="header-actions">
                     <div class="stat-pill">
                        <span>Total:</span>
                        <strong>{{ items.total }}</strong>
                     </div>
                </div>
            </div>

            <!-- 🔍 MODERN FILTER BAR -->
            <div class="glass-filter-bar">
                <a-row :gutter="[12, 12]" align="middle">
                    
                    <!-- Search -->
                    <a-col :xs="24" :md="6">
                        <a-input 
                            v-model:value="filters.search" 
                            placeholder="Search keywords..." 
                            class="modern-input"
                            allow-clear 
                            @change="filter"
                        >
                            <template #prefix><SearchOutlined class="text-gray-400" /></template>
                        </a-input>
                    </a-col>

                    <!-- Filters Group -->
                    <a-col :xs="12" :md="4">
                        <a-select v-model:value="filters.category" class="modern-select" :bordered="false" allow-clear placeholder="Category" @change="filter">
                            <template #suffixIcon><AppstoreOutlined /></template>
                            <a-select-option value="student_registration">Registration</a-select-option>
                            <a-select-option value="payment">Payment</a-select-option>
                            <a-select-option value="system">System</a-select-option>
                        </a-select>
                    </a-col>

                    <a-col :xs="12" :md="4">
                        <a-select v-model:value="filters.tag" class="modern-select" :bordered="false" allow-clear placeholder="Tag" @change="filter">
                             <template #suffixIcon><TagOutlined /></template>
                            <a-select-option value="student">Student</a-select-option>
                            <a-select-option value="admin">Admin</a-select-option>
                            <a-select-option value="urgent">Urgent</a-select-option>
                        </a-select>
                    </a-col>

                    <a-col :xs="12" :md="3">
                        <a-select v-model:value="filters.priority" class="modern-select" :bordered="false" allow-clear placeholder="Priority" @change="filter">
                             <template #suffixIcon><FlagOutlined /></template>
                            <a-select-option value="1">Normal</a-select-option>
                            <a-select-option value="2">High</a-select-option>
                        </a-select>
                    </a-col>

                     <a-col :xs="12" :md="3">
                        <a-select v-model:value="filters.status" class="modern-select" :bordered="false" allow-clear placeholder="Status" @change="filter">
                             <template #suffixIcon><CheckCircleOutlined /></template>
                            <a-select-option value="unread">Unread</a-select-option>
                            <a-select-option value="read">Read</a-select-option>
                        </a-select>
                    </a-col>

                    <a-col :xs="24" :md="4">
                        <a-date-picker v-model:value="filters.expires_before" class="modern-date" :bordered="false" @change="filter" placeholder="Date" style="width: 100%" />
                    </a-col>

                </a-row>
            </div>

            <!-- 📋 NOTIFICATION LIST -->
            <div class="notification-list-wrapper">
                <transition-group name="stagger-list" tag="div">
                    
                    <div 
                        v-for="item in items.data" 
                        :key="item.id" 
                        class="notif-card"
                        :class="{ 'is-unread': !item.is_read }"
                    >
                        <!-- 1. Avatar Column -->
                        <div class="card-avatar">
                            <div class="avatar-3d-box" :style="{ background: item.is_read ? '#f1f5f9' : '#eff6ff' }">
                                <a-avatar 
                                    :src="item.notification.avatar" 
                                    :size="40"
                                    class="real-avatar"
                                >
                                    <template #icon><BellOutlined /></template>
                                </a-avatar>
                                <!-- Unread Dot -->
                                <div v-if="!item.is_read" class="pulsing-dot"></div>
                            </div>
                        </div>

                        <!-- 2. Content Column -->
                        <div class="card-content" @click="openDetail(item.id)">
                            <div class="content-header">
                                <h4 class="card-title">{{ item.notification.title }}</h4>
                                <span class="time-stamp">
                                    <ClockCircleOutlined class="mr-1" />
                                    {{ timeAgo(item.created_at) }}
                                </span>
                            </div>
                            
                            <div class="card-body-text" v-html="item.notification.message"></div>
                            
                            <!-- Mini Tags row if needed -->
                            <div class="card-tags" v-if="item.payload?.category">
                                <span class="mini-tag">{{ item.payload.category }}</span>
                            </div>
                        </div>

                        <!-- 3. Actions Column -->
                        <div class="card-actions">
                            <a-tooltip title="View Details">
                                <button class="action-btn-circle view" @click="openDetail(item.id)">
                                    <EyeOutlined />
                                </button>
                            </a-tooltip>
                            <a-tooltip title="Delete">
                                <button class="action-btn-circle delete" @click="deleteItem(item.id)">
                                    <DeleteOutlined />
                                </button>
                            </a-tooltip>
                        </div>
                    </div>

                </transition-group>

                <!-- Empty State -->
                <a-empty v-if="items.data.length === 0" description="No notifications found" class="mt-10" />

                <!-- Pagination -->
                <div class="pagination-container mt-6">
                    <a-pagination 
                        :total="items.total" 
                        :pageSize="items.per_page" 
                        :current="items.current_page"
                        @change="pageChange" 
                        show-less-items
                    />
                </div>
            </div>

        </div>

        <!-- 🟦 MODAL DETAIL -->
        <a-modal 
            v-model:open="detailModal" 
            :footer="null" 
            centered
            wrapClassName="glass-modal-wrapper"
            width="550px"
        >
            <div class="modal-header-custom">
                <div class="icon-box-large">
                    <BellFilled />
                </div>
                <div class="modal-titles">
                    <h3>{{ selectedItem?.payload.title }}</h3>
                    <p>{{ selectedItem?.payload.subtitle }}</p>
                </div>
            </div>

            <div class="modal-body-custom custom-scrollbar">
                
                <!-- Main Message -->
                <div class="message-box" v-html="selectedItem?.payload.message"></div>

                <!-- Meta Info Grid -->
                <div class="meta-grid" v-if="selectedItem?.payload.meta">
                    <div v-for="(v, k) in selectedItem.payload.meta" :key="k" class="meta-item">
                        <span class="label">{{ k }}</span>
                        <span class="value">{{ v }}</span>
                    </div>
                </div>

                <!-- Tags -->
                <div class="tags-row" v-if="selectedItem?.payload.tags?.length">
                    <a-tag v-for="tag in selectedItem.payload.tags" :key="tag" color="purple" class="rounded-tag">
                        #{{ tag }}
                    </a-tag>
                </div>

                <div class="timestamp-row">
                    📅 {{ selectedItem?.time }}
                </div>
            </div>

            <div class="modal-footer-custom">
                <a-button type="primary" size="large" class="rounded-btn" v-if="selectedItem?.payload.url" @click="go(selectedItem.payload.url)">
                    Open Link <ArrowRightOutlined />
                </a-button>
                <a-button danger size="large" type="text" @click="deleteItem(selectedItem.id); detailModal=false">
                    Delete Notification
                </a-button>
            </div>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { router } from "@inertiajs/vue3";
    import { reactive, ref } from "vue";
    import { message } from "ant-design-vue";
    import { 
        SearchOutlined, AppstoreOutlined, TagOutlined, FlagOutlined, 
        CheckCircleOutlined, BellOutlined, ClockCircleOutlined,
        EyeOutlined, DeleteOutlined, BellFilled, ArrowRightOutlined
    } from '@ant-design/icons-vue';

    const props = defineProps({
        items: Object,
        filters: Object
    });

    const filters = reactive({ ...props.filters });

    const filter = () => {
        router.get("/notifications", filters, { preserveScroll: true });
    };

    const pageChange = (page) => {
        router.get("/notifications", { ...filters, page }, { preserveScroll: true });
    };

    // Helper: Go to URL
    const go = (url) => { window.location.href = url; };

    const timeAgo = (date) => {
        const seconds = Math.floor((new Date() - new Date(date)) / 1000);
        if (seconds < 60) return "Just now";
        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return `${minutes} mins ago`;
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return `${hours} hours ago`;
        const days = Math.floor(hours / 24);
        if (days === 1) return "Yesterday";
        return `${days} days ago`;
    };

    // Modal Logic
    const detailModal = ref(false);
    const selectedItem = ref(null);

    const openDetail = async (id) => {
        try {
            // Optimistic UI update if we have data, otherwise fetch
            // Here we fetch as per original logic
            const res = await fetch(`/notifications/${id}`); // Assumes standard Laravel/Inertia endpoint returns JSON if called via fetch, or create dedicated API
            // Note: If /notifications/{id} returns an Inertia page, this fetch might fail or return HTML. 
            // Better to use an API route like /api/notifications/{id}. 
            // Assuming your backend handles JSON response for this route:
            
            if (!res.ok) throw new Error("Failed to load");
            const data = await res.json();
            
            // Format time for display
            data.time = new Date(data.created_at).toLocaleString();
            
            selectedItem.value = data;
            detailModal.value = true;
            
            // Mark as read locally to update UI instantly
            const itemInList = props.items.data.find(i => i.id === id);
            if(itemInList) itemInList.is_read = true;

        } catch (e) {
            console.error(e);
            // Fallback for demo if API isn't ready
             message.loading({ content: 'Loading...', duration: 1 });
        }
    };

    const deleteItem = (id) => {
        router.delete(`/api/notifications/${id}`, {
            preserveScroll: true,
            onSuccess: () => message.success("Notification deleted"),
        });
    };
</script>

<style scoped>
/* --- 1. LAYOUT & HEADER --- */
.page-wrapper {
    padding: 24px;
    max-width: 1200px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.header-content {
    display: flex;
    align-items: center;
    gap: 16px;
}

.header-icon-3d {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #ffffff, #e2e8f0);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    box-shadow: 5px 5px 15px rgba(0,0,0,0.05), -5px -5px 15px rgba(255,255,255,0.8);
}

.page-title {
    font-size: 20px;
    font-weight: 700;
    margin: 0;
    color: #1e293b;
}

.page-subtitle {
    margin: 0;
    color: #64748b;
    font-size: 13px;
}

.stat-pill {
    background: white;
    padding: 6px 16px;
    border-radius: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.03);
    font-size: 13px;
    color: #64748b;
    display: flex;
    gap: 6px;
}

/* --- 2. GLASS FILTER BAR --- */
.glass-filter-bar {
    background: rgba(255, 255, 255, 0.215);
    backdrop-filter: blur(12px);
    border-radius: 16px;
    padding: 16px;
    border: 1px solid rgba(255, 255, 255, 0.254);
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    margin-bottom: 24px;
}

/* Modern Inputs Override */
.modern-input {
    border-radius: 10px;
    border: 1px solid transparent;
    padding: 6px 11px;
    transition: all 0.2s;
}
.modern-input:hover, .modern-input:focus {
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

:deep(.modern-select .ant-select-selector),
:deep(.modern-date .ant-picker) {
    border-radius: 10px !important;
    border: 1px solid transparent !important;
    height: 38px;
    display: flex;
    align-items: center;
}


/* --- 3. NOTIFICATION CARDS --- */
.notif-card {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    background: rgba(255, 255, 255, 0.6);
    border: 1px solid rgba(96, 96, 96, 0.5);
    padding: 16px;
    border-radius: 16px;
    margin-bottom: 12px;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    cursor: pointer;
    position: relative;
}

.notif-card:hover {
    transform: translateY(-3px) scale(1.005);
    background: rgba(255, 255, 255, 0.9);
    box-shadow: 0 10px 25px rgba(0,0,0,0.04);
    z-index: 10;
}

/* Unread State */
.notif-card.is-unread {
    background: rgba(239, 246, 255, 0.7); /* Light Blue Tint */
    border-left: 4px solid #3b82f6;
}

/* Avatar Box */
.card-avatar {
    flex-shrink: 0;
}

.avatar-3d-box {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    box-shadow: inset 0 0 10px rgba(0,0,0,0.02);
}

.real-avatar {
    background: transparent;
    color: #64748b;
    font-size: 20px;
}
.is-unread .real-avatar {
    color: #3b82f6;
}

.pulsing-dot {
    position: absolute;
    top: -2px;
    right: -2px;
    width: 12px;
    height: 12px;
    background: #3b82f6;
    border: 2px solid white;
    border-radius: 50%;
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7); }
    70% { box-shadow: 0 0 0 6px rgba(59, 130, 246, 0); }
    100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
}

/* Content */
.card-content {
    flex: 1;
}

.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
}

.card-title {
    font-size: 15px;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.is-unread .card-title {
    font-weight: 700;
    color: #0f172a;
}

.time-stamp {
    font-size: 11px;
    color: #94a3b8;
    background: rgba(0,0,0,0.03);
    padding: 2px 8px;
    border-radius: 10px;
}

.card-body-text {
    font-size: 13px;
    color: #64748b;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.mini-tag {
    font-size: 10px;
    color: #8b5cf6;
    background: #f3e8ff;
    padding: 1px 6px;
    border-radius: 4px;
    margin-top: 6px;
    display: inline-block;
}

/* Actions */
.card-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
    opacity: 0; /* Hidden by default */
    transform: translateX(10px);
    transition: all 0.3s ease;
}

.notif-card:hover .card-actions {
    opacity: 1;
    transform: translateX(0);
}

.action-btn-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
}

.action-btn-circle.view {
    background: #e0f2fe;
    color: #0ea5e9;
}
.action-btn-circle.view:hover { background: #0ea5e9; color: white; }

.action-btn-circle.delete {
    background: #fee2e2;
    color: #ef4444;
}
.action-btn-circle.delete:hover { background: #ef4444; color: white; }

/* Mobile: Always show actions */
@media (max-width: 600px) {
    .card-actions { opacity: 1; transform: none; flex-direction: row;}
    .notif-card { flex-direction: column; }
    .card-actions { width: 100%; justify-content: flex-end; margin-top: 10px; }
}

/* --- 4. MODAL CUSTOM STYLES --- */
.modal-header-custom {
    text-align: center;
    margin-bottom: 20px;
}

.icon-box-large {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
    font-size: 28px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    box-shadow: 0 10px 20px rgba(37, 99, 235, 0.3);
}

.modal-titles h3 { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
.modal-titles p { color: #64748b; margin: 0; }

.modal-body-custom {
    background: #f8fafc;
    border-radius: 12px;
    padding: 20px;
    max-height: 300px;
    overflow-y: auto;
}

.message-box {
    font-size: 14px;
    color: #334155;
    line-height: 1.6;
    margin-bottom: 16px;
}

.meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-bottom: 16px;
    background: white;
    padding: 10px;
    border-radius: 8px;
}
.meta-item { display: flex; flex-direction: column; }
.meta-item .label { font-size: 10px; color: #94a3b8; text-transform: uppercase; }
.meta-item .value { font-size: 12px; font-weight: 600; color: #1e293b; }

.tags-row { display: flex; gap: 8px; margin-bottom: 12px; }
.rounded-tag { border-radius: 12px; border: none; padding: 2px 10px; }

.timestamp-row { font-size: 12px; color: #94a3b8; text-align: right; }

.modal-footer-custom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 24px;
}

.rounded-btn { border-radius: 12px; }

/* Transitions */
.stagger-list-enter-active,
.stagger-list-leave-active {
  transition: all 0.4s ease;
}
.stagger-list-enter-from,
.stagger-list-leave-to {
  opacity: 0;
  transform: translateY(20px);
}
</style>