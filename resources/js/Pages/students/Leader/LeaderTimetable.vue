<script setup>
import { reactive, watch, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    CalendarOutlined,
    ClockCircleOutlined,
    EnvironmentOutlined,
    UserOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    curriculum: Object,
    leadershipPositions: Array,
    grouped: Object,
    timeSlots: Array,
    filters: Object
})

const filters = reactive({
    curriculum_id: props.filters.curriculum_id ? Number(props.filters.curriculum_id) : props.curriculum.id
})

const academicYears = computed(() => {
    const years = props.leadershipPositions.map(p => p.curriculum.academic_year)
    return Array.from(new Map(years.map(y => [y.id, y])).values())
})

const availableSemesters = computed(() => {
    const currentYearId = props.leadershipPositions.find(p => p.curriculum_id === filters.curriculum_id)?.curriculum?.academic_year_id
    return props.leadershipPositions
        .filter(p => p.curriculum.academic_year_id === currentYearId)
        .map(p => ({
            id: p.curriculum.id,
            name: p.curriculum.semester.name
        }))
})

const handleFilter = () => {
    router.get(route('student.leader.timetables'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.curriculum_id, handleFilter)

const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']
</script>

<template>
    <Head :title="t('class_timetable') || 'កាលវិភាគសិក្សា'" />
    <AuthenticatedLayout :header-title="t('class_timetable') || 'កាលវិភាគសិក្សា'">
        <PageHeader 
            :title="t('class_timetable') || 'កាលវិភាគសិក្សា'" 
            :sub-title="curriculum.name"
        >
            <template #title>
                <a-space size="middle" align="center">
                    <div class="header-icon">
                        <CalendarOutlined />
                    </div>
                    <div>
                        <a-typography-title :level="2" class="m-0 font-bold text-heading" style="margin: 0;">
                            {{ t('class_timetable') || 'កាលវិភាគសិក្សា' }}
                        </a-typography-title>
                        <div class="text-xs text-muted">{{ curriculum.academic_year?.name }} - {{ curriculum.semester?.name }}</div>
                    </div>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px 40px;">
            <!-- Filters -->
            <a-row :gutter="[24, 24]" class="mb-4" style="margin-bottom: 24px;">
                <a-col :xs="24" :md="12">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('academic_year') || 'ឆ្នាំសិក្សា' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_academic_year') || 'ជ្រើសរើសឆ្នាំសិក្សា'"
                        >
                            <a-select-option v-for="year in academicYears" :key="year.id" :value="props.leadershipPositions.find(p => p.curriculum.academic_year_id === year.id)?.curriculum_id">
                                {{ year.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
                <a-col :xs="24" :md="12">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('semester') || 'ឆមាស' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_semester') || 'ជ្រើសរើសឆមាស'"
                        >
                            <a-select-option v-for="sem in availableSemesters" :key="sem.id" :value="sem.id">
                                {{ sem.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
            </a-row>
            <a-card :bordered="false" class="portal-table shadow-sm rounded-4 overflow-hidden" :body-style="{ padding: '0' }">
                <div class="table-responsive">
                    <table class="timetable-grid">
                        <thead>
                            <tr>
                                <th class="time-col"><ClockCircleOutlined /> {{ t('time') }}</th>
                                <th v-for="day in days" :key="day">{{ t(day.toLowerCase()) || day }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, timeKey) in grouped" :key="timeKey">
                                <td class="time-cell">
                                    <span class="time-badge">{{ timeKey }}</span>
                                </td>
                                <td v-for="day in days" :key="day" class="slot-cell">
                                    <div v-if="row.days[day]" class="slot-items">
                                        <div v-for="(item, idx) in row.days[day]" :key="idx" class="slot-item shadow-sm">
                                            <div class="subject-name">{{ item.subject }}</div>
                                            <div class="details">
                                                <span><UserOutlined /> {{ item.teacher }}</span>
                                                <span><EnvironmentOutlined /> {{ item.room }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div v-else class="empty-slot"></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.header-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, v-bind('token.colorPrimary'), v-bind('token.colorPrimaryActive'));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px v-bind('token.colorPrimary + "40"');
}

.portal-table {
    border-radius: 20px;
}

.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: v-bind('token.colorTextDescription');
}

.timetable-grid {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

.timetable-grid th {
    background: v-bind('token.colorFillAlter');
    padding: 16px;
    text-align: center;
    font-weight: 700;
    font-size: 13px;
    color: v-bind('token.colorTextHeading');
    border-bottom: 2px solid v-bind('token.colorBorderSecondary');
}

.time-col { width: 150px; }

.time-cell {
    background: v-bind('token.colorFillAlter');
    text-align: center;
    border-right: 1px solid v-bind('token.colorBorderSecondary');
    border-bottom: 1px solid v-bind('token.colorBorderSecondary');
}

.time-badge {
    background: white;
    padding: 6px 12px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 12px;
    color: v-bind('token.colorPrimary');
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.slot-cell {
    border-right: 1px solid v-bind('token.colorBorderSecondary');
    border-bottom: 1px solid v-bind('token.colorBorderSecondary');
    min-width: 150px;
    height: 100px;
    vertical-align: top;
    padding: 8px;
}

.slot-items {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.slot-item {
    background: v-bind('token.colorFillSecondary');
    padding: 10px;
    border-radius: 12px;
    border-left: 4px solid v-bind('token.colorPrimary');
}

.subject-name {
    font-weight: 700;
    font-size: 13px;
    margin-bottom: 4px;
    color: v-bind('token.colorTextHeading');
}

.details {
    display: flex;
    flex-direction: column;
    gap: 2px;
    font-size: 11px;
    color: v-bind('token.colorTextDescription');
}

.details span {
    display: flex;
    align-items: center;
    gap: 4px;
}

.empty-slot {
    height: 100%;
    width: 100%;
    background-image: radial-gradient(v-bind('token.colorBorderSecondary') 1px, transparent 1px);
    background-size: 10px 10px;
    opacity: 0.3;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }
</style>






