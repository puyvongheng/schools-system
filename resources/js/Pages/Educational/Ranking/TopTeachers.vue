<template>
    <AuthenticatedLayout :header-title="t('top_teachers_leaderboard') || 'តារាងគ្រូបង្រៀនឆ្នើម'">
        <PageHeader 
            :title="t('distinguished_educators') || 'សាស្ត្រាចារ្យ និងគ្រូបង្រៀនឆ្នើម'" 
            :sub-title="t('celebrating_teaching_excellence') || 'អបអរសាទរចំពោះការខិតខំប្រឹងប្រែងក្នុងការផ្ទេរចំណេះដឹង'"
        >
            <template #title>
                <a-space size="middle">
                    <div class="header-icon secondary-gradient">
                        <StarOutlined />
                    </div>
                    <div>
                        <a-typography-title :level="2" class="m-0 font-bold">
                            {{ t('distinguished_educators') || 'សាស្ត្រាចារ្យឆ្នើម' }}
                        </a-typography-title>
                        <div class="text-xs text-muted">{{ t('updated_just_now') || 'ទើបតែធ្វើបច្ចុប្បន្នភាព' }}</div>
                    </div>
                </a-space>
            </template>
        </PageHeader>

            <!-- 🔍 Filter Section -->
                <a-row :gutter="[24, 24]" align="middle">
                    <a-col :xs="24" :md="10">
                        <div class="filter-item">
                            <label class="filter-label"><CalendarOutlined /> {{ t('academic_year') }}</label>
                            <a-select
                                v-model:value="filters.academic_year_id"
                                class="w-100"
                                size="large"
                                :placeholder="t('all_academic_years')"
                                allowClear
                                @change="handleYearChange"
                            >
                                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </div>
                    </a-col>
                    <a-col :xs="24" :md="10">
                        <div class="filter-item">
                            <label class="filter-label"><StarOutlined /> {{ t('semester') }}</label>
                            <a-select
                                v-model:value="filters.semester_id"
                                class="w-100"
                                size="large"
                                :placeholder="t('all_semesters')"
                                allowClear
                                @change="handleFilter"
                            >
                                <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </div>
                    </a-col>
                    <a-col :xs="24" :md="4" class="text-right">
                        <a-button type="primary" shape="circle" size="large" @click="handleFilter" class="shadow-sm">
                            <template #icon><SearchOutlined /></template>
                        </a-button>
                    </a-col>
                </a-row>

            <a-row :gutter="[32, 32]">
                <!-- Top Teaching Load Section -->
                <a-col :xs="24" :lg="12">
                    <div class="section-card shadow-sm">
                        <div class="section-header">
                            <ClockCircleOutlined class="icon" />
                            <div class="title-group">
                                <h3 class="section-title">{{ t('top_teaching_load') || 'គ្រូបង្រៀនសកម្មបំផុត (វេនច្រើន)' }}</h3>
                                <p class="section-desc">{{ t('teachers_with_most_sessions') || 'គ្រូដែលបានបង្រៀនច្រើនវេនជាងគេបំផុត' }}</p>
                            </div>
                        </div>

                        <div class="rank-list">
                            <div v-for="(teacher, index) in topTeaching" :key="teacher.id" class="rank-item" :class="'rank-' + (index + 1)">
                                <div class="rank-number">
                                    <span v-if="index > 2">{{ index + 1 }}</span>
                                    <TrophyOutlined v-else />
                                </div>
                                <div class="teacher-info">
                                    <a-avatar :size="48" :src="teacher.user_information?.avatar" class="avatar shadow-sm">
                                        {{ teacher.user_information?.first_name?.charAt(0) }}
                                    </a-avatar>
                                    <div class="details">
                                        <div class="name">{{ teacher.user_information?.full_name }}</div>
                                        <div class="code text-muted">{{ teacher.code }}</div>
                                    </div>
                                </div>
                                <div class="stats">
                                    <div class="percentage text-primary">{{ teacher.total_sessions }}</div>
                                    <div class="total-sessions text-muted text-xs">{{ formatDuration(teacher.total_minutes) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a-col>

                <!-- Top Evaluations Section -->
                <a-col :xs="24" :lg="12">
                    <div class="section-card shadow-sm">
                        <div class="section-header">
                            <LikeOutlined class="icon" />
                            <div class="title-group">
                                <h3 class="section-title">{{ t('top_student_evaluations') || 'គ្រូដែលពេញចិត្តបំផុត (Evaluation)' }}</h3>
                                <p class="section-desc">{{ t('teachers_with_highest_ratings') || 'គ្រូដែលទទួលបានការវាយតម្លៃខ្ពស់ពីសិស្ស' }}</p>
                            </div>
                        </div>

                        <div class="rank-list">
                            <div v-for="(teacher, index) in topEvaluations" :key="teacher.id" class="rank-item" :class="'rank-' + (index + 1)">
                                <div class="rank-number">
                                    <span v-if="index > 2">{{ index + 1 }}</span>
                                    <TrophyOutlined v-else />
                                </div>
                                <div class="teacher-info">
                                    <a-avatar :size="48" :src="teacher.user_information?.avatar" class="avatar shadow-sm">
                                        {{ teacher.user_information?.first_name?.charAt(0) }}
                                    </a-avatar>
                                    <div class="details">
                                        <div class="name">{{ teacher.user_information?.full_name }}</div>
                                        <div class="code text-muted">{{ teacher.code }}</div>
                                    </div>
                                </div>
                                <div class="stats">
                                    <div class="percentage text-success">{{ parseFloat(teacher.average_eval_score).toFixed(2) }}</div>
                                    <div class="total-sessions text-muted text-xs">{{ teacher.total_evaluations }} {{ t('evaluations') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a-col>
            </a-row>
    </AuthenticatedLayout>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { theme } from 'ant-design-vue';
import { 
    TrophyOutlined, 
    ClockCircleOutlined, 
    LikeOutlined,
    StarOutlined,
    SearchOutlined,
    CalendarOutlined
} from '@ant-design/icons-vue';

const { t } = useI18n();
const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    topTeaching: Array,
    topEvaluations: Array,
    academicYears: Array,
    semesters: Array,
    filters: Object
});

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
});

const filteredSemesters = computed(() => {
    if (!filters.academic_year_id) return props.semesters;
    return props.semesters.filter(s => Number(s.academic_year_id) === Number(filters.academic_year_id));
});

const handleYearChange = () => {
    filters.semester_id = null;
    handleFilter();
};

const handleFilter = () => {
    router.get(route('educational.ranking.teachers'), filters, {
        preserveState: true,
        preserveScroll: true
    });
};

const formatDuration = (minutes) => {
    if (!minutes) return '0h:0mn';
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return `${h}h:${m}mn`;
};
</script>

<style scoped>
.header-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
}

.secondary-gradient {
    background: linear-gradient(135deg, #722ed1, #b37feb);
    box-shadow: 0 4px 12px rgba(114, 46, 209, 0.4);
}

.filter-wrapper {
    background: v-bind('token.colorBgContainer');
    padding: 24px;
    border-radius: 16px;
    border: 1px solid v-bind('token.colorBorderSecondary');
}

.filter-label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: v-bind('token.colorTextDescription');
    font-size: 13px;
}

.section-card {
    background: v-bind('token.colorBgContainer');
    border-radius: 20px;
    padding: 32px;
    height: 100%;
}

.section-header {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 32px;
}

.section-header .icon {
    font-size: 32px;
    color: #722ed1;
    background: #f9f0ff;
    padding: 12px;
    border-radius: 12px;
}

.section-title {
    font-size: 20px;
    font-weight: 700;
    margin: 0;
    color: v-bind('token.colorTextHeading');
}

.section-desc {
    font-size: 13px;
    color: v-bind('token.colorTextDescription');
    margin: 4px 0 0;
}

.rank-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.rank-item {
    display: flex;
    align-items: center;
    padding: 16px;
    border-radius: 16px;
    background: v-bind('token.colorFillQuaternary');
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid transparent;
}

.rank-item:hover {
    transform: translateX(8px);
    background: v-bind('token.colorFillTertiary');
    border-color: #b37feb40;
}

.rank-number {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 18px;
    margin-right: 16px;
    border-radius: 10px;
    color: v-bind('token.colorTextDescription');
}

.teacher-info {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
}

.teacher-info .name {
    font-weight: 600;
    font-size: 15px;
    color: v-bind('token.colorTextHeading');
}

.stats {
    text-align: right;
}

.stats .percentage {
    font-size: 18px;
    font-weight: 800;
}

/* Podium Styles */
.rank-1 { background: linear-gradient(to right, #fff9e6, v-bind('token.colorFillQuaternary')); border-left: 4px solid #faad14; }
.rank-1 .rank-number { color: #faad14; background: #fff1b8; }
.rank-1 .name { color: #874d00; font-size: 17px; }

.rank-2 { background: linear-gradient(to right, #f0f5ff, v-bind('token.colorFillQuaternary')); border-left: 4px solid #1890ff; }
.rank-2 .rank-number { color: #1890ff; background: #e6f7ff; }

.rank-3 { background: linear-gradient(to right, #f6ffed, v-bind('token.colorFillQuaternary')); border-left: 4px solid #52c41a; }
.rank-3 .rank-number { color: #52c41a; background: #f6ffed; }

.text-muted { color: v-bind('token.colorTextDescription'); }
.text-xs { font-size: 12px; }
.font-bold { font-weight: 700; }
</style>






