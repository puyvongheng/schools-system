<template>
    <AuthenticatedLayout :header-title="t('library_portal')">
        <PageHeader :title="t('library_dashboard')" :sub-title="t('library_dashboard_desc')">
            <template #extra>
                <div class="d-flex align-items-center gap-2">
                    <a-button type="primary" @click="router.get(route('lms.books.create'))">
                        <template #icon><PlusOutlined /></template>
                        {{ t('add_new_book') }}
                    </a-button>
                    <a-button @click="router.get(route('lms.borrows.create'))">
                        <template #icon><BookOutlined /></template>
                        {{ t('issue_book') }}
                    </a-button>
                </div>
            </template>
        </PageHeader>

        <div class="container-fluid py-4">
            <!-- Stats Grid -->
            <DashboardStats :stats="kpiStats" :lg="6" :xl="6" class="mb-5" />

            <div class="row g-4">
                <!-- Recent Borrows -->
                <div class="col-12 col-xl-8">
                    <a-card :title="t('recent_borrows')" class="shadow-sm border-0 rounded-4">
                        <template #extra>
                            <a-button type="link" @click="router.get(route('lms.borrows.index'))">
                                {{ t('view_all') }}
                            </a-button>
                        </template>
                        <a-table 
                            :columns="borrowColumns" 
                            :data-source="recentBorrows" 
                            :pagination="false"
                            row-key="id"
                            size="middle"
                        >
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'student'">
                                    <div class="d-flex align-items-center">
                                        <AvatarTable 
                                            :avatar="record.user?.user_information?.avatar" 
                                            :first-name="record.user?.user_information?.full_name" 
                                            :size="32"
                                        />
                                        <div class="ms-2">
                                            <div class="fw-bold">{{ record.user?.user_information?.full_name }}</div>
                                            <div class="text-muted small">{{ record.user?.email }}</div>
                                        </div>
                                    </div>
                                </template>
                                <template v-if="column.key === 'book'">
                                    <div class="fw-semibold text-primary">{{ record.book_copy?.book?.title }}</div>
                                    <div class="text-muted small">Code: {{ record.book_copy?.copy_code }}</div>
                                </template>
                                <template v-if="column.key === 'status'">
                                    <a-tag :color="getStatusColor(record.status)">
                                        {{ record.status }}
                                    </a-tag>
                                </template>
                                <template v-if="column.key === 'due_date'">
                                    <span :class="{'text-danger fw-bold': isOverdue(record.due_date) && !record.return_date}">
                                        {{ formatDate(record.due_date) }}
                                    </span>
                                </template>
                            </template>
                        </a-table>
                    </a-card>
                </div>

                <!-- Popular Books / Quick Actions -->
                <div class="col-12 col-xl-4">
                    <div class="d-flex flex-column gap-4">
                        <!-- Category Distribution or Popular Books -->
                        <a-card :title="t('popular_books')" class="shadow-sm border-0 rounded-4">
                            <a-list item-layout="horizontal" :data-source="popularBooks">
                                <template #renderItem="{ item }">
                                    <a-list-item>
                                        <a-list-item-meta :description="item.author">
                                            <template #title>
                                                <span class="fw-bold">{{ item.title }}</span>
                                            </template>
                                            <template #avatar>
                                                <a-avatar shape="square" :size="48" :src="item.cover_image ? `/storage/${item.cover_image}` : null">
                                                    <template #icon><BookOutlined /></template>
                                                </a-avatar>
                                            </template>
                                        </a-list-item-meta>
                                        <div class="text-end">
                                            <a-tag color="blue">{{ item.copies_count }} Copies</a-tag>
                                        </div>
                                    </a-list-item>
                                </template>
                            </a-list>
                        </a-card>

                        <!-- Quick Links -->
                        <a-card :title="t('quick_management')" class="shadow-sm border-0 rounded-4">
                            <div class="row g-2">
                                <div class="col-6">
                                    <a-button block class="h-100 py-3" @click="router.get(route('lms.categories.index'))">
                                        <template #icon><TagsOutlined class="fs-4 d-block mb-1" /></template>
                                        {{ t('categories') }}
                                    </a-button>
                                </div>
                                <div class="col-6">
                                    <a-button block class="h-100 py-3" @click="router.get(route('lms.locations.index'))">
                                        <template #icon><EnvironmentOutlined class="fs-4 d-block mb-1" /></template>
                                        {{ t('locations') }}
                                    </a-button>
                                </div>
                            </div>
                        </a-card>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed, markRaw } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import { isDarkMode } from '@/theme/store/theme'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import {
    BookOutlined,
    PlusOutlined,
    HistoryOutlined,
    ClockCircleOutlined,
    WarningOutlined,
    TagsOutlined,
    EnvironmentOutlined,
    UserOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()

const props = defineProps({
    stats: { type: Object, required: true },
    recentBorrows: { type: Array, default: () => [] },
    popularBooks: { type: Array, default: () => [] }
})

const kpiStats = computed(() => [
    {
        title: t('total_books'),
        value: props.stats.totalBooks,
        icon: markRaw(BookOutlined),
        color: '#3b82f6',
        trend: 'Library',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e3a8a 0%, #111827 100%)' : 'linear-gradient(135deg, #eff6ff 0%, #ffffff 100%)'
    },
    {
        title: t('total_copies'),
        value: props.stats.totalCopies,
        icon: markRaw(PlusOutlined),
        color: '#10b981',
        trend: 'Stock',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%)'
    },
    {
        title: t('active_borrows'),
        value: props.stats.activeBorrows,
        icon: markRaw(HistoryOutlined),
        color: '#f59e0b',
        trend: 'On Hand',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fffbeb 0%, #ffffff 100%)'
    },
    {
        title: t('overdue_borrows'),
        value: props.stats.overdueBorrows,
        icon: markRaw(WarningOutlined),
        color: '#ef4444',
        trend: 'Action Required',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #450a0a 0%, #111827 100%)' : 'linear-gradient(135deg, #fef2f2 0%, #ffffff 100%)'
    }
])

const borrowColumns = [
    { title: t('student'), key: 'student' },
    { title: t('book'), key: 'book' },
    { title: t('due_date'), key: 'due_date' },
    { title: t('status'), key: 'status' },
]

const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY') : '-'

const isOverdue = (date) => dayjs(date).isBefore(dayjs(), 'day')

const getStatusColor = (status) => {
    switch(status?.toLowerCase()) {
        case 'borrowed': return 'orange'
        case 'returned': return 'green'
        case 'overdue': return 'red'
        default: return 'blue'
    }
}
</script>

<style scoped>
.container-fluid {
    min-height: calc(100vh - 120px);
}
</style>






