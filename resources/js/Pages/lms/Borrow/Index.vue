<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    HistoryOutlined, 
    BookOutlined, 
    CalendarOutlined, 
    CheckCircleOutlined,
    ClockCircleOutlined,
    WarningOutlined,
    DollarCircleOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    borrows: Object
})

const borrowedCount = computed(() => props.borrows.data.filter(b => b.status === 'borrowed').length)
const lateCount = computed(() => props.borrows.data.filter(b => b.status === 'late').length)

const handleReturn = (id) => {
    router.post(route('lms.borrows.return', id), {}, {
        onSuccess: () => message.success(t('msg_return_success') || 'Book returned successfully')
    })
}

const getStatusColor = (status) => {
    switch (status) {
        case 'borrowed': return 'blue'
        case 'late': return 'red'
        case 'returned': return 'green'
        default: return 'gray'
    }
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('my_borrows')">
        <PageHeader :title="t('library_activity')" />

        <div class="container-fluid py-4">
            <div class="row g-4">
                <!-- STATS SIDEBAR -->
                <div class="col-12 col-lg-3">
                    <div class="vstack gap-4 sticky-top" style="top: 2rem;">
                        <span class="text-uppercase tracking-widest fw-black text-muted small px-1">{{ t('summary') }}</span>
                        
                        <a-card class="stats-sidebar-card border-0 shadow-sm rounded-4">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div class="icon-square bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                    <BookOutlined />
                                </div>
                                <span class="text-uppercase tracking-widest fw-bold text-muted" style="font-size: 10px;">{{ t('currently_borrowed') }}</span>
                            </div>
                            <div class="h2 fw-black text-dark mb-0">{{ borrowedCount }}</div>
                        </a-card>

                        <a-card class="stats-sidebar-card border-0 shadow-sm rounded-4">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div class="icon-square bg-danger bg-opacity-10 text-danger rounded-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                    <WarningOutlined />
                                </div>
                                <span class="text-uppercase tracking-widest fw-bold text-muted" style="font-size: 10px;">{{ t('late_books') }}</span>
                            </div>
                            <div class="h2 fw-black text-danger mb-0">{{ lateCount }}</div>
                        </a-card>
                    </div>
                </div>

                <!-- ACTIVITY LIST -->
                <div class="col-12 col-lg-9">
                    <span class="d-block text-uppercase tracking-widest fw-black text-muted small px-1 mb-4">{{ t('recent_loans_history') }}</span>
                    <a-card :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm border-0 rounded-4">
                        <a-list
                            item-layout="horizontal"
                            :data-source="borrows.data"
                            class="borrow-history-list"
                        >
                            <template #renderItem="{ item }">
                                <a-list-item class="p-4 transition-all hover-bg-light border-bottom">
                                    <template #actions>
                                        <div class="d-flex flex-column align-items-end gap-2" style="min-width: 120px;">
                                            <a-tag :color="getStatusColor(item.status)" class="m-0 border-0 fw-black text-uppercase small px-2 rounded-pill" style="font-size: 9px;">
                                                {{ t(item.status) || item.status }}
                                            </a-tag>
                                            <div v-if="item.status === 'borrowed'" class="small text-primary fw-bold d-flex align-items-center gap-1" style="font-size: 10px;">
                                                <CalendarOutlined style="font-size: 9px;" /> DUE: {{ item.due_date }}
                                            </div>
                                            <div v-else-if="item.status === 'late'" class="small text-danger fw-black d-flex align-items-center gap-1 text-uppercase animate-pulse" style="font-size: 10px;">
                                                <WarningOutlined style="font-size: 9px;" /> OVERDUE
                                            </div>
                                            <a-button 
                                                v-if="['borrowed', 'late'].includes(item.status)" 
                                                type="primary" 
                                                size="small"
                                                class="rounded-3 h-auto py-1 px-3 fw-bold small text-uppercase tracking-wider"
                                                @click="handleReturn(item.id)"
                                            >
                                                {{ t('return_book') }}
                                            </a-button>
                                        </div>
                                    </template>
                                    <a-list-item-meta>
                                        <template #avatar>
                                            <div class="position-relative">
                                                <a-image 
                                                    :width="64" 
                                                    :src="item.book_copy.book.cover_image ? '/storage/' + item.book_copy.book.cover_image : null" 
                                                    class="rounded-3 shadow-sm border"
                                                >
                                                    <template #fallback>
                                                        <div class="bg-light d-flex flex-column align-items-center justify-content-center text-muted border rounded-3" style="width: 64px; height: 90px;">
                                                            <BookOutlined class="fs-4" />
                                                        </div>
                                                    </template>
                                                </a-image>
                                            </div>
                                        </template>
                                        <template #title>
                                            <div class="fw-bold text-dark mb-1">{{ item.book_copy.book.title }}</div>
                                        </template>
                                        <template #description>
                                            <div class="vstack gap-1">
                                                <div class="small text-muted d-flex align-items-center gap-2">
                                                    <ClockCircleOutlined class="small" /> {{ t('borrowed_on') }}: {{ item.borrow_date }}
                                                </div>
                                                <div v-if="item.fine" class="small text-danger fw-bold d-flex align-items-center gap-2">
                                                    <DollarCircleOutlined class="small" /> {{ t('fine') }}: ${{ item.fine.amount }}
                                                </div>
                                                <div class="text-uppercase tracking-widest fw-black text-muted mt-1" style="font-size: 9px;">
                                                    BARCODE: <span class="bg-light px-2 py-0.5 border rounded text-secondary">{{ item.book_copy.barcode }}</span>
                                                </div>
                                            </div>
                                        </template>
                                    </a-list-item-meta>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-card>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 12px; }
.stats-card { border-radius: 16px; transition: all 0.3s ease; }
.stats-card:hover { transform: translateY(-4px); }
.icon-box { width: 32px; height: 32px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
:deep(.ant-list-item-meta-title) { margin-bottom: 0 !important; }
</style>






