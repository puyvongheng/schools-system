<script setup>
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    HistoryOutlined,
    UserOutlined,
    LoginOutlined,
    LogoutOutlined,
    HomeOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    logs: Array
})

const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY, HH:mm') : '-'

const columns = [
    { title: t('student'), key: 'student', fixed: 'left' },
    { title: t('location'), key: 'room' },
    { title: t('check_in'), key: 'check_in', align: 'center' },
    { title: t('check_out'), key: 'check_out', align: 'center' },
    { title: t('duration'), key: 'duration', align: 'right' },
]

const getDuration = (checkIn, checkOut) => {
    if (!checkOut) return '-'
    const diff = dayjs(checkOut).diff(dayjs(checkIn), 'day')
    return diff === 0 ? t('same_day') : `${diff} ${t('days')}`
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('dormitory_history') || 'Dormitory History'">
        <PageHeader :title="t('check_in_out_logs') || 'Check-in/Out Logs'" />

        <a-card size="small" :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm border-0 rounded-4">
            <a-table 
                :dataSource="logs" 
                :columns="columns" 
                :pagination="{ pageSize: 15 }"
                size="middle"
                bordered
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'student'">
                        <div class="flex items-center gap-3">
                            <a-avatar :src="record.student?.user_information?.avatar ? `/storage/${record.student.user_information.avatar}` : null" class="shadow-sm border">
                                <UserOutlined />
                            </a-avatar>
                            <div class="flex flex-col leading-tight">
                                <span class="font-bold text-gray-800">{{ record.student?.user_information?.full_name_kh }}</span>
                                <small class="text-[10px] text-gray-400 uppercase font-black">{{ record.student?.code }}</small>
                            </div>
                        </div>
                    </template>
                    
                    <template v-else-if="column.key === 'room'">
                        <div class="flex items-center gap-2">
                            <div class="p-1.5 bg-blue-50 text-blue-600 rounded">
                                <HomeOutlined class="text-xs" />
                            </div>
                            <div class="flex flex-col leading-tight">
                                <span class="text-[11px] font-black text-blue-600 uppercase">{{ record.bed?.room?.dormitory?.name }}</span>
                                <span class="font-bold text-gray-700">Room {{ record.bed?.room?.room_number }} <small class="text-gray-400">#{{ record.bed?.bed_number.split(' ').pop() }}</small></span>
                            </div>
                        </div>
                    </template>

                    <template v-else-if="column.key === 'check_in'">
                        <div class="flex items-center justify-center gap-2 text-green-600 font-bold bg-green-50/50 py-1 px-3 rounded-pill border border-green-100">
                            <LoginOutlined class="text-xs" />
                            <span class="text-xs">{{ formatDate(record.check_in) }}</span>
                        </div>
                    </template>

                    <template v-else-if="column.key === 'check_out'">
                        <div v-if="record.check_out" class="flex items-center justify-center gap-2 text-red-600 font-bold bg-red-50/50 py-1 px-3 rounded-pill border border-red-100">
                            <LogoutOutlined class="text-xs" />
                            <span class="text-xs">{{ formatDate(record.check_out) }}</span>
                        </div>
                        <a-tag v-else color="processing" class="m-0 border-none font-bold px-3">
                            {{ t('currently_staying') || 'Currently Staying' }}
                        </a-tag>
                    </template>

                    <template v-else-if="column.key === 'duration'">
                        <span class="font-bold text-gray-400">{{ getDuration(record.check_in, record.check_out) }}</span>
                    </template>
                </template>
            </a-table>
        </a-card>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 12px; }
.rounded-pill { border-radius: 50px; }
</style>
