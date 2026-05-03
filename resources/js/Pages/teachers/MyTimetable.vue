<template>
    <AuthenticatedLayout :header-title="t('my_timetable')">
        <transition name="page-header" appear>
        <PageHeader
            :title="t('weekly_timetable')"
        >
            <template #subTitle>
                <a-space size="small">
                    <span>{{ teacher.name }}</span>
                    <a-tag color="blue" style="font-weight: bold;">{{ teacher.code }}</a-tag>
                    <span class="text-gray-400">|</span>
                    <span>{{ t('teacher_timetable_subtitle') }}</span>
                </a-space>
            </template>
            <template #extra>
                <a-space wrap v-if="currentAY">
                    <div class="context-item">
                        <span class="label">{{ t('academic_year') }}:</span>
                        <a-tag color="blue" class="m-0">{{ currentAY.name }}</a-tag>
                    </div>
                    <div v-if="currentAY.last_semester" class="context-item">
                        <span class="label">{{ t('semester') }}:</span>
                        <a-tag color="green" class="m-0">{{ currentAY.last_semester.name }}</a-tag>
                    </div>
                </a-space>
            </template>
        </PageHeader>
        </transition>



                <transition name="fade-up" appear>
                <div v-if="Object.keys(grouped).length > 0" class="timetable-overflow">
                    <table class="timetable-grid">
                        <thead>
                            <tr>
                                <th class="time-col" :style="{ background: token.colorFillSecondary }">{{ t('time') }}</th>
                                <th v-for="day in daysOfWeek" :key="day" class="day-col" :style="{ background: token.colorFillSecondary }">
                                    {{ t(day.toLowerCase()) }}
                                </th>
                            </tr>
                        </thead>
                        <transition-group name="stagger-list" tag="tbody" appear>
                            <tr v-for="(row, timeKey, index) in grouped" :key="timeKey" :style="{ transitionDelay: `${index * 50}ms` }">
                                <td class="time-cell" :style="{ background: token.colorFillQuaternary }">{{ timeKey }}</td>
                                <td v-for="day in daysOfWeek" :key="day" class="slot-cell">
                                    <template v-if="row.days[day]">
                                        <div v-for="(item, idx) in row.days[day]" :key="idx" class="subject-card mb-2" :style="{ borderLeftColor: getRandomColor(item.class) }">
                                            <div class="subject-name">{{ item.subject }}</div>
                                            <div class="details">
                                                <div class="flex items-center gap-2 mb-1">
                                                    <span class="room"><EnvironmentOutlined /> {{ item.room }}</span>

                                                        <span class="room"> {{ item.shift }}</span> 
                                                  
                                                </div>
                                                <div class="class-info room"><BookOutlined /> {{ item.class }}</div>
                                                <div class="text-xs room ">
                                                    {{ item.academic_year }} - {{ item.semester }}
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <div v-else class="empty-slot">-</div>
                                </td>
                            </tr>
                        </transition-group>
                    </table>
                </div>

                <div v-else-if="Object.keys(grouped).length === 0" class="empty-state py-12">
                    <a-empty :description="t('no_schedule_found')" />
                </div>
                </transition>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';
import { 
    CalendarOutlined, 
    EnvironmentOutlined,
    BookOutlined,
    ClockCircleOutlined
} from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    grouped: Object,
    teacher: Object,
    currentAY: Object
});

const daysOfWeek = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const getRandomColor = (str) => {
    const colors = ['#1890ff', '#52c41a', '#faad14', '#f5222d', '#722ed1', '#eb2f96'];
    let hash = 0;
    for (let i = 0; i < str.length; i++) {
        hash = str.charCodeAt(i) + ((hash << 5) - hash);
    }
    return colors[Math.abs(hash) % colors.length];
};
</script>

<style scoped>
.info-card {
    border-radius: 16px;
    padding: 8px;
}

.code-badge {
    padding: 4px 12px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 1.1rem;
}

.teacher-name {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 600;
}

.curriculum-info {
    margin: 0;
    font-size: 0.9rem;
}

.context-item {
    display: flex;
    align-items: center;
    gap: 8px;
}

.context-item .label {
    font-weight: 600;
    font-size: 0.85rem;
    color: #595959;
}

.card-title {
    font-weight: 700;
    font-size: 1.1rem;
}

.timetable-overflow {
    overflow-x: auto;
}

.timetable-grid {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}

.timetable-grid th, .timetable-grid td {
    border: 1px solid #f0f0f0;
    padding: 12px;
    text-align: center;
}

.time-col {
    width: 120px;
    font-weight: 600;
}

.day-col {
    font-weight: 600;
}

.time-cell {
    font-weight: 500;
    font-size: 0.85rem;
}

.slot-cell {
    height: 120px;
    vertical-align: top;
    padding: 8px !important;
}

.subject-card {
    background: #fff;
    border-left: 4px solid #1890ff;
    padding: 8px;
    border-radius: 4px;
    text-align: left;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.subject-name {
    font-weight: 700;
    font-size: 0.9rem;
    color: #262626;
    margin-bottom: 4px;
    line-height: 1.2;
}

.details {
    display: flex;
    flex-direction: column;
}

.room, .class-info, .shift-info {
    font-size: 0.75rem;
    color: #8c8c8c;
    display: flex;
    align-items: center;
    gap: 4px;
}

.empty-slot {
    color: #d9d9d9;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
}

/* ══════════════════════════════════════════
   VUE ANIMATIONS
   ══════════════════════════════════════════ */

/* Page Header animation */
.page-header-enter-active {
    transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.page-header-enter-from {
    opacity: 0;
    transform: translateY(-20px);
}

/* Stagger List animation */
.stagger-list-enter-active {
    transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.stagger-list-enter-from {
    opacity: 0;
    transform: translateX(-30px);
}
.stagger-list-move {
    transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}

/* Fade Up animation */
.fade-up-enter-active {
    transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
}
.fade-up-enter-from {
    opacity: 0;
    transform: translateY(40px);
}
</style>
