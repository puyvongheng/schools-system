<template>
    <div class="profile-tabs-wrapper">
        <a-tabs v-model:activeKey="activeKey" type="card" class="modern-tabs">

            <!-- 🎭 1. ROLE TAB -->
            <a-tab-pane key="1">
                <template #tab>
                    <span>
                        <UserOutlined /> {{ t('tab.role') || 'Role' }}
                    </span>
                </template>

                <a-card :bordered="false" class="info-card">
                    <div class="role-container">
                        <div class="role-icon-wrapper">
                            <SafetyCertificateTwoTone two-tone-color="#52c41a" class="role-big-icon" />
                        </div>
                        <h3 class="role-title">{{ t('role.current_role') || 'Current Role' }}</h3>

                        <div class="role-tags mt-3">
                            <!-- Student -->
                            <a-tag color="blue" v-if="user?.student" class="role-tag">
                                <BookOutlined /> Student
                            </a-tag>

                            <!-- Teacher -->
                            <a-tag color="green" v-else-if="user?.teacher" class="role-tag">
                                <AppstoreOutlined /> Teacher
                            </a-tag>

                            <!-- Admin/Other Roles -->
                            <template v-if="user?.roles?.length">
                                <a-tag v-for="role in user.roles" :key="role.id" color="gold" class="role-tag">
                                    <LockOutlined /> {{ role.name }}
                                </a-tag>
                            </template>

                            <!-- Fallback -->
                            <a-tag color="default" v-if="!user?.student && !user?.teacher && !user?.roles?.length">
                                <QuestionCircleOutlined /> Guest User
                            </a-tag>
                        </div>
                    </div>
                </a-card>
            </a-tab-pane>

            <!-- 👨‍🏫 2. TEACHER INFO (Conditional) -->
            <a-tab-pane key="2" v-if="user?.teacher">
                <template #tab>
                    <span>
                        <SolutionOutlined /> Teacher Info
                    </span>
                </template>

                <a-card :bordered="false" class="info-card">
                    <a-descriptions title="Teacher Information" bordered :column="{ xs: 1, sm: 2 }">
                        <a-descriptions-item label="Teacher Code">
                            <a-tag color="purple">{{ user.teacher.code }}</a-tag>
                        </a-descriptions-item>
                        <a-descriptions-item label="Status">
                            <a-badge status="processing" text="Active" />
                        </a-descriptions-item>
                        <!-- Add more fields here safely -->
                        <a-descriptions-item label="Joined Date">
                            {{ formatDate(user.teacher.created_at) }}
                        </a-descriptions-item>
                    </a-descriptions>
                </a-card>
            </a-tab-pane>

            <!-- 🎓 3. STUDENT INFO (Conditional) -->
            <a-tab-pane key="3" v-if="user?.student">
                <template #tab>
                    <span>
                        <ReadOutlined /> Student Info
                    </span>
                </template>

                <a-card :bordered="false" class="info-card">
                    <a-descriptions title="Student Details" bordered :column="{ xs: 1, sm: 2 }">
                        <a-descriptions-item label="Student ID">
                            <a-typography-text copyable>{{ user.student.code }}</a-typography-text>
                        </a-descriptions-item>
                        <a-descriptions-item label="School">
                            {{ user.student.school?.name || 'N/A' }}
                        </a-descriptions-item>
                        <a-descriptions-item label="Major">
                            {{ user.student.major?.name || 'General' }}
                        </a-descriptions-item>
                    </a-descriptions>
                </a-card>
            </a-tab-pane>

            <!-- 💰 4. WALLET -->
            <a-tab-pane key="4">
                <template #tab>
                    <span>
                        <WalletOutlined /> {{ t('wallet') || 'Wallet' }}
                    </span>
                </template>
                <div class="wallet-wrapper">
                    <showMyWallet />
                </div>
            </a-tab-pane>

            <!-- ⚙️ 5. SETTINGS -->
            <a-tab-pane key="5">
                <template #tab>
                    <span>
                        <SettingOutlined /> {{ t('settings') || 'Settings' }}
                    </span>
                </template>

                <div class="settings-grid">
                    <!-- Update Password -->
                    <a-card title="Security" :bordered="false" class="setting-card">
                        <UpdatePasswordForm />
                    </a-card>

                    <!-- Update Info -->
                    <a-card title="Profile Information" :bordered="false" class="setting-card">
                        <UpdateProfileInformationForm />
                    </a-card>

                    <!-- Danger Zone -->
                    <a-card title="Danger Zone" :bordered="false" class="setting-card danger-zone">
                        <DeleteUserForm />
                    </a-card>
                </div>
            </a-tab-pane>

        </a-tabs>
    </div>
</template>

<script setup>
    import { ref, computed } from 'vue';
    import { usePage } from '@inertiajs/vue3';
    import { useI18n } from 'vue-i18n';
    import dayjs from 'dayjs';
    import { theme } from 'ant-design-vue';

    // Icons
    import {
        UserOutlined, AppstoreOutlined, LockOutlined, BookOutlined,
        SafetyCertificateTwoTone, QuestionCircleOutlined, SolutionOutlined,
        ReadOutlined, WalletOutlined, SettingOutlined
    } from '@ant-design/icons-vue';

    // Components
    import showMyWallet from '@/Pages/Wallet/showMyWallet.vue';
    import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
    import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
    import DeleteUserForm from './Partials/DeleteUserForm.vue';

    // Props
    defineProps({
        mustVerifyEmail: Boolean,
        status: String,
    });

    // Hooks
    const { t } = useI18n();
    const page = usePage();
    const { useToken } = theme;
    const { token } = useToken();

    // State
    const activeKey = ref('1');

    // Computed User Data (Safe Access)
    const user = computed(() => page.props.auth.user);

    // Helper
    const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY') : 'N/A';

</script>

<style scoped>

    /* 🎨 Layout & Spacing */
    .profile-tabs-wrapper {
        background: transparent;
        padding: 0;
    }

    /* 🃏 Card Styles */
    .info-card {
        border-radius: 8px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }

    /* 🎭 Role Tab Styling */
    .role-container {
        text-align: center;
        padding: 40px 20px;
    }

    .role-big-icon {
        font-size: 48px;
    }

    .role-title {
        margin-top: 16px;
        font-size: 18px;
        font-weight: 600;
        color: #555;
    }

    .role-tags {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .role-tag {
        font-size: 14px;
        padding: 6px 16px;
        border-radius: 20px;
    }

    /* ⚙️ Settings Grid Layout */
    .settings-grid {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    .setting-card {
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .danger-zone :deep(.ant-card-head) {
        border-bottom: 1px solid #ffccc7;
        background: #fff1f0;
        color: #cf1322;
    }

    /* 📱 Responsive Adjustments */
    @media (min-width: 768px) {
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            align-items: start;
        }

        /* Make Danger Zone span full width on desktop if needed, or keep grid */
        .danger-zone {
            grid-column: span 2;
        }
    }
</style>