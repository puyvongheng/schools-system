<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    theme, 
    Card as aCard, 
    TypographyTitle as aTypographyTitle, 
    TypographyText as aTypographyText, 
    Row as aRow, 
    Col as aCol, 
    Avatar as aAvatar, 
    Button as aButton, 
    Tag as aTag,
    Space as aSpace,
    Statistic as aStatistic,
    Divider as aDivider,
    Empty as aEmpty,
    PageHeader as aPageHeader,
    Tooltip as aTooltip
} from 'ant-design-vue'
import { 
    UserOutlined, 
    BookOutlined, 
    DashboardOutlined,
    CheckCircleOutlined,
    ClockCircleOutlined,
    DollarCircleOutlined,
    RightOutlined,
    TeamOutlined,
    SolutionOutlined,
    ArrowRightOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    user: Object,
    children: Array,
    notifications: { type: Array, default: () => [] }
})

// Optional: Format currency if needed
const formatCurrency = (val) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val)
}
</script>

<template>
    <Head :title="t('parent_dashboard')" />

    <AuthenticatedLayout>
        <!-- Standard Responsive Header -->
        <a-page-header 
            class="responsive-header" 
            style="padding: 0 0 24px 0;"
        >
            <template #title>
                <span class="font-moul">{{ t('parent_dashboard') }}</span>
            </template>
            <template #subTitle>
                {{ t('welcome_parent_desc', { name: user?.name }) }}
            </template>
            <template #extra>
                <a-space>
                    <a-tag color="blue" class="premium-tag">
                        <template #icon><TeamOutlined /></template>
                        {{ children?.length || 0 }} {{ t('children_connected') }}
                    </a-tag>
                </a-space>
            </template>
        </a-page-header>

        <div class="dashboard-container">
            <!-- Hero Welcome Section -->
            <a-card :bordered="false" class="welcome-hero-card mb-8">
                <div class="hero-gradient"></div>
                <div class="hero-content">
                    <div class="flex items-center gap-6">
                        <div class="relative">
                            <a-avatar :size="80" class="hero-avatar shadow-lg">
                                <template #icon><UserOutlined /></template>
                            </a-avatar>
                            <div class="status-indicator"></div>
                        </div>
                        <div>
                            <h1 class="text-white text-3xl font-bold mb-1">{{ t('hello') }}, {{ user?.name }}!</h1>
                            <p class="text-white/80 text-lg mb-0">{{ t('manage_your_children_academic_journey') }}</p>
                        </div>
                    </div>
                </div>
            </a-card>

            <div class="section-header mb-6">
                <h3 class="font-moul flex items-center gap-2 text-xl color-primary">
                    <SolutionOutlined /> {{ t('my_children_list') }}
                </h3>
            </div>

            <!-- Children Grid -->
            <a-row :gutter="[24, 24]">
                <a-col v-if="!children || children.length === 0" :span="24">
                    <a-card :bordered="false" class="glass-card empty-card text-center py-12">
                        <a-empty :description="t('no_children_linked_desc')">
                            <template #image>
                                <TeamOutlined style="font-size: 64px; opacity: 0.1;" />
                            </template>
                        </a-empty>
                    </a-card>
                </a-col>
                
                <a-col v-for="child in children" :key="child.id" :xs="24" :md="12" :xl="8">
                    <a-card :bordered="false" class="child-card glass-card h-full">
                        <div class="card-header-flex">
                            <div class="flex items-center gap-4">
                                <a-avatar 
                                    :size="64" 
                                    :src="child.avatar ? `/storage/${child.avatar}` : null"
                                    class="child-avatar"
                                >
                                    <template #icon><UserOutlined /></template>
                                </a-avatar>
                                <div>
                                    <h4 class="child-name mb-0">{{ child.name }}</h4>
                                    <div class="child-code">{{ child.code }}</div>
                                </div>
                            </div>
                            <a-tag :color="child.status === 'active' ? 'success' : 'default'" class="status-tag-mini">
                                {{ child.status === 'active' ? t('active') : child.status }}
                            </a-tag>
                        </div>

                        <a-divider style="margin: 16px 0;" />

                        <div class="child-quick-stats mb-6">
                            <a-row :gutter="12">
                                <a-col :span="8">
                                    <div class="mini-stat-box attendance">
                                        <div class="stat-icon"><ClockCircleOutlined /></div>
                                        <div class="stat-value">{{ child.attendance_percentage ?? '0' }}%</div>
                                        <div class="stat-label">{{ t('attendance') }}</div>
                                    </div>
                                </a-col>
                                <a-col :span="8">
                                    <div class="mini-stat-box score">
                                        <div class="stat-icon"><BookOutlined /></div>
                                        <div class="stat-value">{{ child.average_score ?? '0.00' }}</div>
                                        <div class="stat-label">{{ t('gpa') }}</div>
                                    </div>
                                </a-col>
                                <a-col :span="8">
                                    <div class="mini-stat-box payment" :class="{ 'warning': child.unpaid_balance > 0 }">
                                        <div class="stat-icon"><DollarCircleOutlined /></div>
                                        <div class="stat-value">{{ child.unpaid_balance > 0 ? child.unpaid_balance : t('paid') }}</div>
                                        <div class="stat-label">{{ t('tuition') }}</div>
                                    </div>
                                </a-col>
                            </a-row>
                        </div>

                        <div class="child-info-list space-y-3 mb-6">
                            <div class="info-row">
                                <span class="label">{{ t('major') }}:</span>
                                <span class="value">{{ child.major || '----------' }}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">{{ t('semester') }}:</span>
                                <span class="value">{{ child.semester_name || '----------' }}</span>
                            </div>
                            <div class="info-row">
                                <span class="label">{{ t('academic_year') }}:</span>
                                <span class="value">{{ child.academic_year || '----------' }}</span>
                            </div>
                        </div>

                        <div class="card-footer">
                            <a-button type="primary" block shape="round" class="view-btn flex items-center justify-center gap-2">
                                {{ t('view_details') }} <ArrowRightOutlined />
                            </a-button>
                        </div>
                    </a-card>
                </a-col>
            </a-row>

            <!-- Notifications / Announcements Section (Optional) -->
            <div v-if="notifications?.length > 0" class="mt-12">
                <div class="section-header mb-6">
                    <h3 class="font-moul flex items-center gap-2 text-xl color-primary">
                        <ClockCircleOutlined /> {{ t('latest_announcements') }}
                    </h3>
                </div>
                <a-card :bordered="false" class="glass-card">
                    <div class="space-y-4">
                        <div v-for="notif in notifications" :key="notif.id" class="notif-item p-4 rounded-xl hover:bg-gray-50 transition-colors flex items-center justify-between cursor-pointer">
                            <div class="flex items-center gap-4">
                                <div class="notif-icon-circle" :class="notif.type">
                                    <CheckCircleOutlined v-if="notif.type === 'success'" />
                                    <ClockCircleOutlined v-else />
                                </div>
                                <div>
                                    <div class="font-bold text-gray-800">{{ notif.title }}</div>
                                    <div class="text-sm text-gray-500">{{ notif.date }}</div>
                                </div>
                            </div>
                            <RightOutlined class="text-gray-300" />
                        </div>
                    </div>
                </a-card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.dashboard-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 20px 40px;
}

.font-moul {
    font-family: 'Moul', 'Khmer OS Muol Light', serif;
}

.color-primary {
    color: v-bind('token.colorPrimary');
}

/* Hero Card Styles */
.welcome-hero-card {
    border-radius: 24px;
    overflow: hidden;
    position: relative;
    background: #1e3a8a;
}

.hero-gradient {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, v-bind('token.colorPrimary') 0%, #1e3a8a 100%);
    opacity: 0.9;
}

.hero-content {
    position: relative;
    z-index: 1;
    padding: 40px 30px;
}

.hero-avatar {
    border: 4px solid rgba(255, 255, 255, 0.2);
}

.status-indicator {
    position: absolute;
    bottom: 5px;
    right: 5px;
    width: 18px;
    height: 18px;
    background: #52c41a;
    border: 3px solid #1e3a8a;
    border-radius: 50%;
}

/* Glass Card & Child Card */
.glass-card {
    background: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(0, 0, 0, 0.05);
    border-radius: 24px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
    transition: all 0.3s ease;
}

.child-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
}

.card-header-flex {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.child-name {
    font-size: 1.25rem;
    font-weight: 800;
    color: #1e293b;
    line-height: 1.2;
}

.child-code {
    font-size: 0.85rem;
    color: #94a3b8;
    font-weight: 600;
    margin-top: 2px;
}

.status-tag-mini {
    border-radius: 20px;
    font-weight: 700;
    text-transform: uppercase;
    font-size: 10px;
    padding: 2px 10px;
}

/* Mini Statistics Boxes */
.mini-stat-box {
    padding: 12px 8px;
    border-radius: 16px;
    text-align: center;
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    height: 100%;
}

.mini-stat-box .stat-icon {
    font-size: 18px;
    margin-bottom: 4px;
}

.mini-stat-box .stat-value {
    font-size: 14px;
    font-weight: 800;
    color: #0f172a;
}

.mini-stat-box .stat-label {
    font-size: 10px;
    color: #94a3b8;
    font-weight: 600;
    text-transform: uppercase;
}

.mini-stat-box.attendance .stat-icon { color: #52c41a; }
.mini-stat-box.score .stat-icon { color: #faad14; }
.mini-stat-box.payment .stat-icon { color: #1890ff; }
.mini-stat-box.payment.warning { border-color: #ffe58f; background: #fffbe6; }
.mini-stat-box.payment.warning .stat-icon { color: #faad14; }
.mini-stat-box.payment.warning .stat-value { color: #d48806; }

/* Info Rows */
.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
}

.info-row .label {
    color: #94a3b8;
    font-weight: 500;
}

.info-row .value {
    font-weight: 700;
    color: #334155;
}

.view-btn {
    height: 48px;
    font-weight: 700;
    box-shadow: 0 4px 15px rgba(24, 144, 255, 0.2);
}

/* Notification Items */
.notif-icon-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.notif-icon-circle.success { background: #f6ffed; color: #52c41a; }
.notif-icon-circle.info { background: #e6f7ff; color: #1890ff; }

/* Premium Tag */
.premium-tag {
    padding: 4px 12px;
    border-radius: 30px;
    font-weight: 700;
}

/* Responsive Styles */
@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
  
  .hero-content {
      padding: 30px 20px;
      text-align: center;
  }
  .hero-content .flex {
      flex-direction: column;
  }
}
</style>






