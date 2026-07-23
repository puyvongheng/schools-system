<template>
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
                        <AvatarTable 
                            :avatar="user.avatar" 
                            :name="user.name" 
                            :size="120"
                            shape="circle"
                            :badge-offset="[-10, 105]"
                            :last-seen-at="user.last_seen_at"
                            class="mb-3 mx-auto"
                        />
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
                            {{ dayjs(user.created_at).format('DD/MM/YYYY') }}
                        </a-descriptions-item>
                        <a-descriptions-item :label="t('verification_date')">
                            {{ user.email_verified_at ? dayjs(user.email_verified_at).format('DD/MM/YYYY HH:mm') : '-' }}
                        </a-descriptions-item>
                    </a-descriptions>

                    <h6 class="text-muted mb-3 small fw-bold text-uppercase" style="letter-spacing: 0.5px;">{{ t('assigned_roles') }}</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <a-tag v-for="role in user.roles" :key="role.id" :color="role.color || 'orange'" class="rounded-pill px-3">
                            {{ role.display_name || role.name }}
                        </a-tag>
                    </div>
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
                                        {{ user.information?.gender ? t(user.information.gender) : '-' }}
                                    </a-tag>
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('dob') }}</span></template>
                                    {{ user.information?.dob ? dayjs(user.information.dob).format('DD/MM/YYYY') : '-' }}
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('phone') }}</span></template>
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
                                    <a-tag color="blue">{{ t('student') || 'និស្សិត' }}</a-tag>
                                </a-space>
                            </template>
                            <a-descriptions bordered :column="1">
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('student_id_label') }}</span></template>
                                    <Link :href="`/students/${user.student.id}`" class="text-primary hover:underline fw-bold">
                                        {{ user.student.code }}
                                        <ArrowRightOutlined class="ms-1 text-[10px]" />
                                    </Link>
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('status') }}</span></template>
                                    <a-badge :status="user.student.status === 'active' ? 'processing' : 'default'" :text="user.student.status === 'active' ? (t('active') || 'សកម្ម') : (t('inactive') || 'អសកម្ម')" />
                                </a-descriptions-item>
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('joined_date') }}</span></template>
                                    {{ dayjs(user.student.created_at).format('DD/MM/YYYY') }}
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
                                    <a-tag color="purple">{{ t('teacher') || 'សាស្រ្តាចារ្យ' }}</a-tag>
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
                                    {{ user.teacher.hire_date ? dayjs(user.teacher.hire_date).format('DD/MM/YYYY') : '-' }}
                                </a-descriptions-item>
                            </a-descriptions>
                        </a-card>
                    </a-tab-pane>

                    <!-- 4. Account Activity (គេកែគាត់) -->
                    <a-tab-pane key="activity" :tab="t('account_activity') || 'សកម្មភាពលើគណនី (គេកែគាត់)'">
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
                                <ActivityTimeline :activities="activity_history" :empty-text="t('no_activity_for_this_user') || 'មិនទាន់មានប្រវត្តិសកម្មភាពលើគណនីនេះឡើយ。'" />
                            </a-card>
                        </Deferred>
                    </a-tab-pane>

                    <!-- 5. User Activity Log (គាត់កែគេ) -->
                    <a-tab-pane key="activity_log" :tab="t('activity_log') || 'ប្រវត្តិកែប្រែ (គាត់កែគេ)'">
                        <Deferred :data="['user_activity_log']">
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
                                <ActivityTimeline :activities="user_activity_log" :empty-text="t('no_activity_by_this_user') || 'មិនទាន់មានប្រវត្តិសកម្មភាពកែប្រែដោយអ្នកប្រើប្រាស់នេះឡើយ。'" />
                            </a-card>
                        </Deferred>
                    </a-tab-pane>
                </a-tabs>
            </a-col>
        </a-row>
</template>

<script setup>
    import { useI18n } from 'vue-i18n';
    import { router, Link, Deferred } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import PageHeader from '@/Pages/components/PageHeader.vue';
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
    import AvatarTable from '@/Pages/components/AvatarTable.vue';
    import { 
        RollbackOutlined, 
        CheckCircleOutlined, 
        CloseCircleOutlined,
        ArrowRightOutlined
    } from '@ant-design/icons-vue';
    import dayjs from 'dayjs';

    const props = defineProps({
        user: Object,
        activity_history: Array,
        user_activity_log: Array
    });

    const { t } = useI18n();

    const goBack = () => {
        router.visit(route('users.index'));
    };

    const getRoleColor = (name) => {
        const colors = { 'Admin': 'blue', 'Super-Admin': 'red', 'Manager': 'purple' };
        return colors[name] || 'orange';
    };

    const deleteActivity = (id) => {
        router.delete(route('activities.destroy', id), {
            onSuccess: () => message.success(t('msg_activity_deleted_successfully')),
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






