<template>
    <AuthenticatedLayout :header-title="t('my_timetables')">
        <transition name="page-header" appear>
        <a-page-header
            class="responsive-header"
            :title="student.name"
            style="padding: 0 0 24px 0;"
        >
            <template #subTitle>
                {{ enrollment?.curriculum?.major_degree_level?.major?.name }} 
                ({{ enrollment?.curriculum?.year_level }} / {{ enrollment?.curriculum?.semester?.name }})
            </template>
            <template #tags>
                <a-tag :color="token.colorPrimary" style="font-weight: bold;">{{ student.code }}</a-tag>
            </template>
            <template #extra>
                <a-space wrap v-if="currentAY">
                    <div class="context-item">
                        <span class="label">{{ t('academic_year') }}:</span>
                        <a-tag color="blue" class="m-0">{{ currentAY.name }}</a-tag>
                    </div>
                    <div class="context-item" v-if="enrollment?.curriculum?.semester">
                        <span class="label">{{ t('semester') }}:</span>
                        <a-tag color="green" class="m-0">{{ enrollment?.curriculum?.semester?.name }}</a-tag>
                    </div>
                </a-space>
            </template>
        </a-page-header>
        </transition>

        <div class="p-4 sm:p-6 lg:p-8">
            <transition name="fade-up" appear>
            <!-- 📅 Timetable Grid -->
            <a-card :bordered="false" style="border-radius: 16px;" class="shadow-sm timetable-card" :style="{ background: token.colorBgContainer }">
                <template #title>
                    <span class="card-title" :style="{ color: token.colorTextHeading }">
                        <CalendarOutlined style="margin-right: 8px; color: #1890ff" />
                        {{ t('weekly_timetable') }}
                    </span>
                </template>
                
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
                                    <div v-if="row.days[day]" class="subject-card" :style="{ borderLeftColor: getRandomColor(row.days[day].subject) }">
                                        <div class="subject-name">{{ row.days[day].subject }}</div>
                                        <div class="details">
                                            <span class="teacher"><UserOutlined /> {{ row.days[day].teacher }}</span>
                                            <span class="room"><EnvironmentOutlined /> {{ row.days[day].room }}</span>
                                            <div class="text-xs mt-1 text-gray-400">
                                                {{ row.days[day].academic_year }} - {{ row.days[day].semester }}
                                            </div>
                                        </div>
                                    </div>
                                    <div v-else class="empty-slot">-</div>
                                </td>
                            </tr>
                        </transition-group>
                    </table>
                </div>

                <div v-else class="empty-state py-12">
                    <a-empty :description="message || t('no_timetable_found_for_your_current_enrollment')" />
                </div>
            </a-card>
            </transition>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';
import { 
    CalendarOutlined, 
    UserOutlined, 
    EnvironmentOutlined 
} from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    grouped: Object,
    timeSlots: Array,
    enrollment: Object,
    student: Object,
    currentAY: Object,
    message: String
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

.student-name {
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
    border-radius: 8px;
    border: 1px solid #f0f0f0;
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

.teacher, .room {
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
