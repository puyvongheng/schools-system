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
    <AuthenticatedLayout :header-title="t('my_borrows') || 'My Borrows'">
        <PageHeader :title="t('library_activity') || 'Library Activity'" />

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            <!-- STATS SIDEBAR -->
            <div class="lg:col-span-1 space-y-6">
                <div class="text-[10px] text-gray-400 font-black uppercase tracking-widest px-1">{{ t('summary') || 'Summary' }}</div>
                
                <a-card class="stats-card border-0 shadow-sm" :body-style="{ padding: '20px' }">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="icon-box bg-blue-50 text-blue-600">
                            <BookOutlined />
                        </div>
                        <span class="text-xs text-gray-400 font-bold uppercase">{{ t('currently_borrowed') || 'Borrowed' }}</span>
                    </div>
                    <div class="text-3xl font-black text-gray-800">{{ borrowedCount }}</div>
                </a-card>

                <a-card class="stats-card border-0 shadow-sm" :body-style="{ padding: '20px' }">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="icon-box bg-red-50 text-red-600">
                            <WarningOutlined />
                        </div>
                        <span class="text-xs text-gray-400 font-bold uppercase">{{ t('late_books') || 'Overdue' }}</span>
                    </div>
                    <div class="text-3xl font-black text-red-600">{{ lateCount }}</div>
                </a-card>
            </div>

            <!-- ACTIVITY LIST -->
            <div class="lg:col-span-3">
                <div class="text-[10px] text-gray-400 font-black uppercase tracking-widest px-1 mb-6">{{ t('recent_loans_history') || 'Recent Loans & History' }}</div>
                <a-card :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm border-0 rounded-4">
                    <a-list
                        item-layout="horizontal"
                        :data-source="borrows.data"
                        class="borrow-list"
                    >
                        <template #renderItem="{ item }">
                            <a-list-item class="p-4 transition-all hover:bg-gray-50/50 border-b border-gray-100 last:border-0">
                                <template #actions>
                                    <div class="flex flex-col items-end gap-2">
                                        <a-tag :color="getStatusColor(item.status)" class="m-0 border-none font-black text-[10px] px-2 leading-tight uppercase">
                                            {{ t(item.status) || item.status }}
                                        </a-tag>
                                        <div v-if="item.status === 'borrowed'" class="text-[10px] text-blue-600 font-bold flex items-center gap-1">
                                            <CalendarOutlined class="text-[9px]" /> DUE: {{ item.due_date }}
                                        </div>
                                        <div v-else-if="item.status === 'late'" class="text-[10px] text-red-600 font-black animate-pulse flex items-center gap-1 uppercase">
                                            <WarningOutlined class="text-[9px]" /> OVERDUE
                                        </div>
                                        <a-button 
                                            v-if="['borrowed', 'late'].includes(item.status)" 
                                            type="primary" 
                                            size="small"
                                            class="rounded-4 h-8 px-4"
                                            @click="handleReturn(item.id)"
                                        >
                                            {{ t('return_book') || 'Return Book' }}
                                        </a-button>
                                    </div>
                                </template>
                                <a-list-item-meta>
                                    <template #avatar>
                                        <div class="relative group">
                                            <a-image 
                                                :width="64" 
                                                :src="item.book_copy.book.cover_image ? '/storage/' + item.book_copy.book.cover_image : null" 
                                                class="rounded-4 shadow-sm border border-gray-100"
                                            >
                                                <template #fallback>
                                                    <div class="w-[64px] h-[90px] bg-gray-50 flex flex-col items-center justify-center text-gray-300 border border-gray-100 rounded-4">
                                                        <BookOutlined style="font-size: 20px" />
                                                    </div>
                                                </template>
                                            </a-image>
                                        </div>
                                    </template>
                                    <template #title>
                                        <div class="font-bold text-gray-800 text-sm mb-1">{{ item.book_copy.book.title }}</div>
                                    </template>
                                    <template #description>
                                        <div class="flex flex-col gap-1">
                                            <div class="text-[11px] text-gray-500 flex items-center gap-1">
                                                <ClockCircleOutlined class="text-[10px]" /> {{ t('borrowed_on') || 'Borrowed on' }}: {{ item.borrow_date }}
                                            </div>
                                            <div v-if="item.fine" class="text-[11px] text-red-500 font-bold flex items-center gap-1">
                                                <DollarCircleOutlined class="text-[10px]" /> {{ t('fine') || 'Fine' }}: ${{ item.fine.amount }}
                                            </div>
                                            <div class="text-[10px] text-gray-400 font-medium uppercase mt-1">
                                                BARCODE: <span class="bg-gray-100 px-1 rounded text-gray-500">{{ item.book_copy.barcode }}</span>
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
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 12px; }
.stats-card { border-radius: 16px; transition: all 0.3s ease; }
.stats-card:hover { transform: translateY(-4px); }
.icon-box { width: 32px; height: 32px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
:deep(.ant-list-item-meta-title) { margin-bottom: 0 !important; }
</style>
