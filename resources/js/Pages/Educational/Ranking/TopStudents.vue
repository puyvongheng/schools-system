<template>
    <AuthenticatedLayout :header-title="t('top_students_leaderboard') || 'តារាងសិស្សឆ្នើម'">
        <PageHeader 
            :title="t('top_students') || 'សិស្សឆ្នើមប្រចាំសាលា'" 
            :sub-title="t('celebrating_academic_excellence') || 'អបអរសាទរចំពោះការខិតខំប្រឹងប្រែងរបស់សិស្សានុសិស្ស'"
        >
            <template #title>
                <a-space size="middle">
                    <div class="header-icon primary-gradient">
                        <TrophyOutlined />
                    </div>
                    <div>
                        <a-typography-title :level="2" class="m-0 font-bold">
                            {{ t('top_students') || 'សិស្សឆ្នើមប្រចាំសាលា' }}
                        </a-typography-title>
                        <div class="text-xs text-muted">{{ t('updated_just_now') || 'ទើបតែធ្វើបច្ចុប្បន្នភាព' }}</div>
                    </div>
                </a-space>
            </template>
            <template #extra>
                <a-dropdown>
                    <template #overlay>
                        <a-menu>
                            <a-menu-item key="xlsx" @click="handleExport('xlsx')">
                                <FileExcelOutlined /> ទាញយកជា Excel (.xlsx)
                            </a-menu-item>
                            <a-menu-item key="csv" @click="handleExport('csv')">
                                <FileTextOutlined /> ទាញយកជា CSV (.csv)
                            </a-menu-item>
                            <a-menu-item key="pdf" @click="handleExport('pdf')">
                                <FilePdfOutlined /> ទាញយកជា PDF (.pdf)
                            </a-menu-item>
                        </a-menu>
                    </template>
                    <Btn :icon-name="DownloadOutlined" text="នាំចេញ (Export)" />
                </a-dropdown>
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
                            <label class="filter-label"><ReadOutlined /> {{ t('semester') }}</label>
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
                <!-- Top Attendance Section -->
                <a-col :xs="24" :lg="12">
                    <div class="section-card shadow-sm">
                        <div class="section-header">
                            <CalendarOutlined class="icon" />
                            <div class="title-group">
                                <h3 class="section-title">{{ t('top_attendance') || 'កំពូលសិស្សឧស្សាហ៍ (វត្តមានខ្ពស់)' }}</h3>
                                <p class="section-desc">{{ t('students_who_never_miss_class') || 'សិស្សដែលមករៀនទៀងទាត់ និងមិនដែលខាន' }}</p>
                            </div>
                        </div>

                        <div class="rank-list">
                            <div v-for="(student, index) in topAttendance" :key="student.id" class="rank-item" :class="'rank-' + (index + 1)">
                                <div class="rank-number">
                                    <span v-if="index > 2">{{ index + 1 }}</span>
                                    <TrophyOutlined v-else />
                                </div>
                                <div class="student-info">
                                    <a-avatar :size="48" :src="student.user_information?.avatar" class="avatar shadow-sm">
                                        {{ student.user_information?.first_name?.charAt(0) }}
                                    </a-avatar>
                                    <div class="details">
                                        <div class="name">{{ student.user_information?.full_name }}</div>
                                        <div class="code text-muted">{{ student.code }}</div>
                                    </div>
                                </div>
                                <div class="stats">
                                    <div class="percentage text-primary">{{ parseFloat(student.attendance_rate).toFixed(1) }}%</div>
                                    <div class="total-sessions text-muted text-xs">{{ student.present_count }}/{{ student.total_sessions }} {{ t('sessions') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a-col>

                <!-- Top Scores Section -->
                <a-col :xs="24" :lg="12">
                    <div class="section-card shadow-sm">
                        <div class="section-header">
                            <ReadOutlined class="icon" />
                            <div class="title-group">
                                <h3 class="section-title">{{ t('top_academic_performers') || 'កំពូលសិស្សពូកែ (ពិន្ទុខ្ពស់)' }}</h3>
                                <p class="section-desc">{{ t('students_with_highest_average_marks') || 'សិស្សដែលមានមធ្យមភាគពិន្ទុខ្ពស់ជាងគេ' }}</p>
                            </div>
                        </div>

                        <div class="rank-list">
                            <div v-for="(student, index) in topScores" :key="student.id" class="rank-item" :class="'rank-' + (index + 1)">
                                <div class="rank-number">
                                    <span v-if="index > 2">{{ index + 1 }}</span>
                                    <TrophyOutlined v-else />
                                </div>
                                <div class="student-info">
                                    <a-avatar :size="48" :src="student.user_information?.avatar" class="avatar shadow-sm">
                                        {{ student.user_information?.first_name?.charAt(0) }}
                                    </a-avatar>
                                    <div class="details">
                                        <div class="name">{{ student.user_information?.full_name }}</div>
                                        <div class="code text-muted">{{ student.code }}</div>
                                    </div>
                                </div>
                                <div class="stats">
                                    <div class="percentage text-success">{{ parseFloat(student.average_score).toFixed(2) }}</div>
                                    <div class="total-sessions text-muted text-xs">{{ t('average_score') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a-col>
            </a-row>

            <!-- 🎓 Top Students by Curriculum Section -->
            <div class="section-card shadow-sm mt-8">
                <div class="section-header">
                    <div class="header-icon primary-gradient" style="width: 40px; height: 40px; border-radius: 10px; font-size: 20px;">
                        <TrophyOutlined />
                    </div>
                    <div class="title-group">
                        <h3 class="section-title">{{ t('top_students_by_curriculum') || 'កំពូលសិស្សតាមជំនាញ (Major/Degree)' }}</h3>
                        <p class="section-desc">{{ t('best_performing_students_per_major') || 'សិស្សដែលមានពិន្ទុខ្ពស់បំផុតប្រចាំជំនាញនីមួយៗ' }}</p>
                    </div>
                </div>

                <a-row :gutter="[20, 20]">
                    <a-col v-for="student in topByCurriculum" :key="student.curriculum_id" :xs="24" :sm="12" :md="8" :lg="6">
                        <div class="curriculum-rank-card">
                            <div class="curriculum-tag">{{ student.degree_name }}</div>
                            <div class="major-name">{{ student.major_name }}</div>
                            <div class="curriculum-name-sub text-xs text-muted mb-3">{{ student.curriculum_display_name }}</div>
                            
                            <div class="student-mini-info">
                                <a-avatar :size="40" :src="student.user_information?.avatar" class="shadow-sm">
                                    {{ student.user_information?.first_name?.charAt(0) }}
                                </a-avatar>
                                <div class="details">
                                    <div class="name">{{ student.user_information?.full_name }}</div>
                                    <div class="score-badge">
                                        <StarFilled class="text-warning" /> 
                                        <span class="font-bold ml-1">{{ parseFloat(student.average_score).toFixed(2) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a-col>
                </a-row>
            </div>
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
    CalendarOutlined, 
    ReadOutlined,
    UserOutlined,
    SearchOutlined,
    StarFilled,
    ProjectOutlined,
    DownloadOutlined,
    FileExcelOutlined,
    FileTextOutlined,
    FilePdfOutlined
} from '@ant-design/icons-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';

const { t } = useI18n();
const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    topAttendance: Array,
    topScores: Array,
    topByCurriculum: Array,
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
    router.get(route('educational.ranking.students'), filters, {
        preserveState: true,
        preserveScroll: true
    });
};

const handleExport = (format) => {
    window.open(route('educational.ranking.students.export', { ...filters, format }), '_blank');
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

.primary-gradient {
    background: linear-gradient(135deg, v-bind('token.colorPrimary'), v-bind('token.colorPrimaryActive'));
    box-shadow: 0 4px 12px v-bind('token.colorPrimary + "40"');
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
    color: v-bind('token.colorPrimary');
    background: v-bind('token.colorPrimaryBg');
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
    border-color: v-bind('token.colorPrimary + "40"');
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

.student-info {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
}

.student-info .name {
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

.mt-8 { margin-top: 32px; }
.ml-1 { margin-left: 4px; }
.mb-3 { margin-bottom: 12px; }

.curriculum-rank-card {
    background: v-bind('token.colorFillQuaternary');
    padding: 20px;
    border-radius: 18px;
    border: 1px solid v-bind('token.colorBorderSecondary');
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.curriculum-rank-card:hover {
    transform: translateY(-5px);
    background: v-bind('token.colorBgContainer');
    border-color: v-bind('token.colorPrimary + "80"');
    box-shadow: 0 10px 20px v-bind('token.colorPrimary + "15"');
}

.curriculum-tag {
    display: inline-block;
    padding: 2px 10px;
    background: v-bind('token.colorPrimaryBg');
    color: v-bind('token.colorPrimary');
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 8px;
    text-transform: uppercase;
}

.major-name {
    font-weight: 700;
    font-size: 15px;
    color: v-bind('token.colorTextHeading');
    margin-bottom: 2px;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.student-mini-info {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-top: 16px;
    border-top: 1px dashed v-bind('token.colorBorder');
}

.student-mini-info .name {
    font-weight: 600;
    font-size: 14px;
    color: v-bind('token.colorText');
}

.score-badge {
    display: flex;
    align-items: center;
    font-size: 13px;
    color: #faad14;
}

.text-warning { color: #faad14; }
</style>






