<template>
    <AuthenticatedLayout :header-title="t('user_details')">
        <PageHeader 
            :title="user.name" 
            :sub-title="user.email"
        >
            <template #extra>
            
            </template>
        </PageHeader>

        <a-row :gutter="[24, 24]">
            <!-- Left Column: Profile Card -->
            <a-col :span="24" :lg="8">
                <a-card :bordered="false" class="profile-card shadow-sm h-100">
                    <div class="text-center mb-4">
                        <a-avatar :size="120" class="mb-3 avatar-glow" :src="user.avatar">
                            {{ user.name?.charAt(0).toUpperCase() }}
                        </a-avatar>
                        <h2 class="mb-1 fw-bold">{{ user.name }}</h2>
                        <a-typography-text type="secondary" class="d-block mb-3">{{ user.email }}</a-typography-text>
                        
                        <a-space size="small">
                            <a-tag v-if="user.email_verified_at" color="success" class="rounded-pill px-3">
                                <template #icon><CheckCircleOutlined /></template>
                                {{ t('verified') || 'Verified' }}
                            </a-tag>
                            <a-tag v-else color="error" class="rounded-pill px-3">
                                <template #icon><CloseCircleOutlined /></template>
                                {{ t('unverified') || 'Unverified' }}
                            </a-tag>
                        </a-space>
                    </div>

                    <a-divider />

                    <a-descriptions :column="1" size="small" class="mb-4">
                        <a-descriptions-item :label="t('user_id')">
                            <span class="fw-bold">#{{ user.id }}</span>
                        </a-descriptions-item>
                        <a-descriptions-item :label="t('joined_date')">
                            {{ dayjs(user.created_at).format('DD MMM YYYY') }}
                        </a-descriptions-item>
                        <a-descriptions-item :label="t('verification_date')">
                            {{ user.email_verified_at ? dayjs(user.email_verified_at).format('DD MMM YYYY HH:mm') : '-' }}
                        </a-descriptions-item>
                    </a-descriptions>

                    <h6 class="text-muted mb-3 small fw-bold text-uppercase" style="letter-spacing: 0.5px;">{{ t('assigned_roles') }}</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <a-tag v-for="role in user.roles" :key="role.id" :color="role.color || 'orange'" class="rounded-pill px-3">
                            {{ role.display_name || role.name }}
                        </a-tag>
                    </div>
                </a-card>

                <!-- Telegram Info Card -->
                <a-card :bordered="false" class="mt-4 shadow-sm">
                    <template #title>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ t('telegram_connection') }}</span>
                            <a-tag v-if="user.telegram" color="processing" class="rounded-pill">Connected</a-tag>
                        </div>
                    </template>
                    <template v-if="user.telegram">
                        <div class="d-flex align-items-center gap-3">
                            <div class="telegram-icon-wrapper">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M22 2L11 13" stroke="#0088CC" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M22 2L15 22L11 13L2 9L22 2Z" stroke="#0088CC" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <div>
                                <div class="fw-bold">@{{ user.telegram.username || 'No Username' }}</div>
                                <div class="small text-muted">ID: {{ user.telegram.telegram_id }}</div>
                            </div>
                        </div>
                    </template>
                    <a-empty v-else :description="t('not_connected_to_telegram')" />
                </a-card>
            </a-col>

            <!-- Right Column: Activity & Details -->
            <a-col :span="24" :lg="16">
                <a-tabs type="card" class="detail-tabs">
                    <!-- 1. General Info -->
                    <a-tab-pane key="details" :tab="t('personal_information')">
                        <a-card :bordered="false" class="shadow-sm">
                            <a-descriptions bordered :column="1">
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('first_name') }}</span></template>
                                    {{ user.information?.first_name || '-' }}
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('last_name') }}</span></template>
                                    {{ user.information?.last_name || '-' }}
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('gender') }}</span></template>
                                    <a-tag :color="user.information?.gender === 'female' ? 'pink' : 'blue'" class="rounded-pill">
                                        {{ user.information?.gender?.toUpperCase() || '-' }}
                                    </a-tag>
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('date_of_birth') }}</span></template>
                                    {{ user.information?.dob ? dayjs(user.information.dob).format('DD MMM YYYY') : '-' }}
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('phone_number') }}</span></template>
                                    {{ user.information?.phone || '-' }}
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('profession') }}</span></template>
                                    {{ user.information?.profession || '-' }}
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('birth_place') }}</span></template>
                                    {{ user.information?.birth_address || '-' }}
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('current_address') }}</span></template>
                                    {{ user.information?.current_address || '-' }}
                                </a-descriptions-item>
                            </a-descriptions>
                        </a-card>
                    </a-tab-pane>

                    <!-- 2. Student Info (Conditional) -->
                    <a-tab-pane v-if="user.student" key="student" :tab="t('student_profile')">
                        <a-card :bordered="false" class="shadow-sm">
                            <template #title>
                                <a-space>
                                    <span class="fw-bold">{{ t('academic_details') }}</span>
                                    <a-tag color="blue">STUDENT</a-tag>
                                </a-space>
                            </template>
                            <a-descriptions bordered :column="1">
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('student_id') }}</span></template>
                                    <Link :href="`/students/${user.student.id}`" class="text-primary hover:underline fw-bold">
                                        {{ user.student.code }}
                                        <ArrowRightOutlined class="ms-1 text-[10px]" />
                                    </Link>
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('status') }}</span></template>
                                    <a-badge :status="user.student.status === 'active' ? 'processing' : 'default'" :text="user.student.status?.toUpperCase()" />
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('joined_date') }}</span></template>
                                    {{ dayjs(user.student.created_at).format('DD MMM YYYY') }}
                                </a-descriptions-item>
                            </a-descriptions>
                        </a-card>
                    </a-tab-pane>

                    <!-- 3. Teacher Info (Conditional) -->
                    <a-tab-pane v-if="user.teacher" key="teacher" :tab="t('teacher_profile')">
                        <a-card :bordered="false" class="shadow-sm">
                            <template #title>
                                <a-space>
                                    <span class="fw-bold">{{ t('professional_details') }}</span>
                                    <a-tag color="purple">TEACHER</a-tag>
                                </a-space>
                            </template>
                            <a-descriptions bordered :column="1">
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('teacher_id') }}</span></template>
                                    <Link :href="`/teachers/${user.teacher.id}`" class="text-primary hover:underline fw-bold">
                                        {{ user.teacher.code }}
                                        <ArrowRightOutlined class="ms-1 text-[10px]" />
                                    </Link>
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('position') }}</span></template>
                                    {{ user.teacher.position || '-' }}
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('hire_date') }}</span></template>
                                    {{ user.teacher.hire_date ? dayjs(user.teacher.hire_date).format('DD MMM YYYY') : '-' }}
                                </a-descriptions-item>
                            </a-descriptions>
                        </a-card>
                    </a-tab-pane>

                    <!-- 4. Account Activity -->
                    <a-tab-pane key="activity" :tab="t('account_activity')">
                        <Deferred :data="['activity_history']">
                            <template #fallback>
                                <div class="p-8 text-center">
                                    <div class="animate-pulse space-y-4">
                                        <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-1/4"></div>
                                        <div class="h-32 bg-gray-200 dark:bg-gray-700 rounded"></div>
                                    </div>
                                </div>
                            </template>
                            <a-card :bordered="false" class="shadow-sm">
                                <template #extra>
                                    <a-button type="link" size="small" @click="viewFullHistory">
                                        <template #icon><ArrowRightOutlined /></template>
                                        {{ t('view_all_history') }}
                                    </a-button>
                                </template>
                                <ActivityTimeline :activities="activity_history" :empty-text="t('no_activity_for_this_user')" />
                            </a-card>
                        </Deferred>
                    </a-tab-pane>

                    <!-- 5. Login History -->
                    <a-tab-pane key="login" :tab="t('login_history')">
                        <Deferred :data="['login_history']">
                            <template #fallback>
                                <div class="p-8 text-center">
                                    <div class="animate-pulse space-y-4">
                                        <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-1/4"></div>
                                        <div class="h-32 bg-gray-200 dark:bg-gray-700 rounded"></div>
                                    </div>
                                </div>
                            </template>
                            <a-card :bordered="false" class="shadow-sm">
                                <template #extra>
                                    <a-popconfirm
                                        v-if="login_history?.length"
                                        :title="t('msg_clear_all_login_history_confirm')"
                                        @confirm="clearAllLoginHistory"
                                        :ok-text="t('yes')"
                                        :cancel-text="t('no')"
                                        ok-type="danger"
                                    >
                                        <a-button type="link" danger size="small">
                                            <template #icon><DeleteOutlined /></template>
                                            {{ t('clear_all') }}
                                        </a-button>
                                    </a-popconfirm>
                                </template>
                                <a-table 
                                    :data-source="login_history" 
                                    :columns="loginColumns" 
                                    size="small" 
                                    :pagination="{ pageSize: 10 }"
                                >
                                    <template #bodyCell="{ column, text, record }">
                                        <template v-if="column.key === 'event'">
                                            <a-tag :color="text === 'login' ? 'blue' : 'orange'">
                                                {{ text?.toUpperCase() }}
                                            </a-tag>
                                        </template>
                                        <template v-if="column.key === 'user_agent'">
                                            <a-tooltip :title="text">
                                                <span class="text-truncate d-inline-block" style="max-width: 250px">
                                                    {{ text }}
                                                </span>
                                            </a-tooltip>
                                        </template>
                                        <template v-if="column.key === 'action'">
                                            <a-popconfirm
                                                :title="t('msg_delete_activity_confirm')"
                                                @confirm="deleteActivity(record.id)"
                                                :ok-text="t('delete')"
                                                :cancel-text="t('cancel')"
                                                ok-type="danger"
                                            >
                                                <a-button type="text" danger shape="circle" size="small">
                                                    <template #icon><DeleteOutlined /></template>
                                                </a-button>
                                            </a-popconfirm>
                                        </template>
                                    </template>
                                </a-table>
                            </a-card>
                        </Deferred>
                    </a-tab-pane>
                </a-tabs>
            </a-col>
        </a-row>
    </AuthenticatedLayout>
</template>

<script setup>
    import { useI18n } from 'vue-i18n';
    import { router, Link, Deferred } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import PageHeader from '@/Pages/components/PageHeader.vue';
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
    import { 
        RollbackOutlined, 
        CheckCircleOutlined, 
        CloseCircleOutlined,
        DeleteOutlined,
        ArrowRightOutlined
    } from '@ant-design/icons-vue';
    import dayjs from 'dayjs';

    const props = defineProps({
        user: Object,
        activity_history: Array,
        login_history: Array
    });

    const { t } = useI18n();

    const goBack = () => {
        router.visit(route('users.index'));
    };

    const getRoleColor = (name) => {
        const colors = { 'Admin': 'blue', 'Super-Admin': 'red', 'Manager': 'purple' };
        return colors[name] || 'orange';
    };

    const loginColumns = [
        { title: t('event'), dataIndex: 'event', key: 'event' },
        { title: t('ip_address'), dataIndex: 'ip', key: 'ip' },
        { title: t('device_browser'), dataIndex: 'user_agent', key: 'user_agent' },
        { title: t('date_time'), dataIndex: 'created_at', key: 'created_at' },
        { title: t('actions'), key: 'action', align: 'center', width: '80px' },
    ];

    const deleteActivity = (id) => {
        router.delete(route('activities.destroy', id), {
            onSuccess: () => message.success(t('msg_activity_deleted_successfully')),
            preserveScroll: true
        });
    };

    const clearAllLoginHistory = () => {
        router.delete(route('users.clearLoginHistory', props.user.id), {
            onSuccess: () => message.success(t('msg_login_history_cleared_successfully')),
            preserveScroll: true
        });
    };

    const viewFullHistory = () => {
        router.visit(route('system.activities.index'), {
            data: { email: props.user.email }
        });
    };
</script>

<style scoped>
    .profile-card {
        border-radius: 16px;
    }

    .avatar-glow {
        background: linear-gradient(135deg, #1890ff 0%, #00b96b 100%);
        box-shadow: 0 4px 15px rgba(24, 144, 255, 0.3);
        border: 4px solid white;
    }

    .info-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        font-size: 14px;
    }

    .detail-tabs :deep(.ant-tabs-nav) {
        margin-bottom: 0;
    }

    .detail-tabs :deep(.ant-tabs-content-holder) {
        border: 1px solid #f0f0f0;
        border-top: none;
        border-radius: 0 0 12px 12px;
    }

    .telegram-icon-wrapper {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
    }

    .transition-all {
        transition: all 0.3s ease;
    }
</style>






