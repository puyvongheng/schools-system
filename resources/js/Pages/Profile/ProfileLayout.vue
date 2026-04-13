<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { 
    UserOutlined, 
    LockOutlined, 
    SendOutlined, 
    SettingOutlined,
    SolutionOutlined
} from '@ant-design/icons-vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();
const page = usePage();
const currentUrl = computed(() => page.url);

const menuItems = [
    {
        key: '/profile',
        label: t('profile_information') || 'ព័ត៌មានប្រូហ្វាយ',
        icon: SolutionOutlined,
        route: 'profile.edit'
    },
    {
        key: '/profile/security',
        label: 'សុវត្ថិភាព (Security)',
        icon: LockOutlined,
        route: 'profile.security'
    },
    {
        key: '/profile/telegram',
        label: 'Telegram ID',
        icon: SendOutlined,
        route: 'profile.telegram'
    }
];

const selectedKeys = computed(() => [currentUrl.value]);
</script>

<template>
    <AuthenticatedLayout :headerTitle="t('settings') || 'ការកំណត់'">
        <Head title="Profile Settings" />

        <div class="profile-settings-wrapper">
            <a-row :gutter="[24, 24]">
                <!-- 📱 Sidebar Menu -->
                <a-col :xs="24" :md="6">
                    <a-card :bordered="false" class="settings-sidebar-card">
                        <div class="sidebar-header">
                            <SettingOutlined class="header-icon" />
                            <h3>{{ t('settings') || 'ការកំណត់' }}</h3>
                        </div>
                        <a-menu
                            v-model:selectedKeys="selectedKeys"
                            mode="vertical"
                            class="settings-menu"
                            :style="{ background: 'transparent' }"
                        >
                            <a-menu-item v-for="item in menuItems" :key="item.key">
                                <Link :href="route(item.route)">
                                    <component :is="item.icon" />
                                    <span>{{ item.label }}</span>
                                </Link>
                            </a-menu-item>
                        </a-menu>
                    </a-card>
                </a-col>

                <!-- 📄 Content Area -->
                <a-col :xs="24" :md="18">
                    <div class="settings-content">
                        <slot />
                    </div>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.profile-settings-wrapper {
    padding: 12px;
    max-width: 1400px;
    margin: 0 auto;
}

.settings-sidebar-card {
    border-radius: 20px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    background: v-bind('token.colorBgContainer');
    height: 100%;
}

.sidebar-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    border-bottom: 1px solid v-bind('token.colorBorderSecondary');
    margin-bottom: 8px;
}

.sidebar-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: v-bind('token.colorTextHeading');
}

.header-icon {
    font-size: 20px;
    color: v-bind('token.colorPrimary');
}

.settings-menu {
    border-inline-end: none !important;
}

:deep(.ant-menu-item) {
    height: 48px !important;
    line-height: 48px !important;
    border-radius: 12px !important;
    margin-bottom: 4px !important;
    font-weight: 600;
}

:deep(.ant-menu-item-selected) {
    background-color: v-bind('token.colorPrimaryBg') !important;
    color: v-bind('token.colorPrimary') !important;
}

.settings-content {
    animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 768px) {
    .profile-settings-wrapper {
        padding: 8px;
    }
}
</style>