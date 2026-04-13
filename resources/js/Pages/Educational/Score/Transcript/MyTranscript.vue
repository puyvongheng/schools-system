<template>
    <AuthenticatedLayout :header-title="t('my_transcript')">
        <div class="p-4 sm:p-6 lg:p-8">
            <a-card :bordered="true" style="margin-bottom: 24px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                <a-page-header class="responsive-page-header" :title="t('academic_operation_summary')">
                    <template #tags>
                        <a-tag color="blue">{{ t('active_student') }}</a-tag>
                    </template>
                    <template #extra>
                        <a-space wrap style="justify-content: flex-end;">
                            <a-button type="primary" style="background-color: #52c41a; border-color: #52c41a; border-radius: 6px;" @click="downloadPdf">
                                <template #icon><FilePdfOutlined /></template>
                                {{ t('download_pdf') }}
                            </a-button>
                        </a-space>
                    </template>

                    <a-descriptions size="small" :column="{ xs: 1, sm: 2, md: 3, lg: 3 }">
                        <a-descriptions-item :label="t('student_name')">
                            <strong style="color: #000;">{{ student.name }}</strong>
                        </a-descriptions-item>
                        <a-descriptions-item :label="t('student_id')">
                            <a-typography-text copyable>{{ student.code }}</a-typography-text>
                        </a-descriptions-item>
                        <a-descriptions-item :label="t('major')">
                            <span style="color: #1890ff; font-weight: 500;">{{ student.major }}</span>
                        </a-descriptions-item>

                        <a-descriptions-item :label="t('degree')">
                            <span style="color: #1890ff; font-weight: 500;">{{ student.degree }}</span>
                        </a-descriptions-item>
                        <a-descriptions-item :label="t('faculty')">
                            <span style="color: #1890ff; font-weight: 500;">{{ student.faculty }}</span>
                        </a-descriptions-item>

                        <a-descriptions-item :label="t('enrollment_year')">
                            <span style="color: #1890ff; font-weight: 500;">{{ student.year }}</span>
                        </a-descriptions-item>
                        <a-descriptions-item :label="t('generation')">
                            <span style="color: #1890ff; font-weight: 500;">{{ student.generation }}</span>
                        </a-descriptions-item>
                    </a-descriptions>
                </a-page-header>
            </a-card>

            <a-row :gutter="[24, 24]">
                <a-col :xs="24" :lg="16">
                    <a-card :bordered="false" style="border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                        <template #title>
                            <span style="font-size: 18px; font-weight: 600;">📅 {{ t('academic_history') }}</span>
                        </template>
                        <a-timeline mode="left" style="padding-top: 20px;">
                            <template v-for="yearGroup in academic_history" :key="yearGroup.year">
                                <a-timeline-item v-for="semester in yearGroup.semesters" :key="semester.semester_name" color="blue">
                                    <a-card size="small" :bordered="true" hoverable class="responsive-timeline-card" style="margin-bottom: 16px; border-radius: 8px;">
                                        <template #title>
                                            <a-space wrap align="center">
                                                <a-tag color="cyan" style="font-weight: 600;">{{ yearGroup.year }}</a-tag>
                                                <span class="font-bold text-gray-700">{{ semester.semester_name }}</span>
                                            </a-space>
                                        </template>

                                        <template #extra>
                                            <a-statistic :title="t('gpa')" :value="semester.gpa" class="gpa-statistic"
                                                :value-style="{ color: '#3f8600', fontSize: '18px', fontWeight: 'bold' }" />
                                        </template>

                                        <div style="margin-bottom: 12px;">
                                            <a-tag color="blue-inverse" style="border-radius: 4px;">{{ t('credits_earned') }}: {{ semester.credits }}</a-tag>
                                        </div>

                                        <a-table 
                                            :dataSource="semester.courses" 
                                            :columns="courseColumns"
                                            :pagination="false" 
                                            rowKey="subject" 
                                            size="small" 
                                            :scroll="{ x: 'max-content' }"
                                            class="course-table">
                                            <template #bodyCell="{ column, record }">
                                                <template v-if="column.key === 'grade'">
                                                    <a-tag :color="getGradeTagColor(record.grade)" style="min-width: 30px; text-align: center; font-weight: bold;">
                                                        {{ record.grade }}
                                                    </a-tag>
                                                </template>
                                                <template v-else-if="column.key === 'action'">
                                                    <a-button type="link" size="small" @click="openModal(record)">
                                                        <template #icon><EyeOutlined /></template>
                                                        {{ t('view') }}
                                                    </a-button>
                                                </template>
                                            </template>
                                        </a-table>
                                    </a-card>
                                </a-timeline-item>
                            </template>
                        </a-timeline>
                    </a-card>
                </a-col>

                <a-col :xs="24" :lg="8">
                    <div style="position: sticky; top: 24px;">
                        <a-typography-title :level="4" style="margin-top: 0; margin-bottom: 20px;">
                            📈 {{ t('annual_summary') }}
                        </a-typography-title>

                        <a-space direction="vertical" style="width: 100%;" size="middle">
                            <a-card v-for="year in academic_history" :key="'summary-' + year.year" hoverable
                                :bordered="false" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                                <template #title>
                                    <span style="color: #003a8c; font-weight: 600;">{{ t('academic_year_label') }} {{ year.year }}</span>
                                </template>

                                <a-row :gutter="16">
                                    <a-col :span="12">
                                        <a-statistic :title="t('annual_gpa')" :value="year.annual_gpa" :precision="2"
                                            :value-style="{ color: '#3f8600' }">
                                            <template #prefix>🎓</template>
                                        </a-statistic>
                                    </a-col>
                                    <a-col :span="12">
                                        <a-statistic :title="t('total_credits')" :value="year.total_credits"
                                            :value-style="{ color: '#1890ff' }">
                                        </a-statistic>
                                    </a-col>
                                </a-row>

                                <a-divider style="margin: 16px 0;" />
                                <a-typography-text type="secondary" style="font-size: 13px;">
                                    {{ t('completed_semesters', { n: year.semester_count }) }}
                                </a-typography-text>
                            </a-card>
                        </a-space>
                    </div>
                </a-col>
            </a-row>

            <a-modal v-model:open="isModalVisible" :footer="null" width="600px" centered>
                <template #title>
                    <a-space>
                        <BookOutlined /> <span style="font-weight: 600;">{{ selectedCourse?.subject }}</span>
                    </a-space>
                </template>

                <div v-if="selectedCourse">
                    <a-alert :message="t('score_breakdown')" type="info" show-icon style="margin-bottom: 20px; border-radius: 8px;" />
                    <a-table :dataSource="selectedCourse.details" :columns="detailColumns" :pagination="false"
                        size="middle" bordered :scroll="{ x: 'max-content' }" style="border-radius: 8px; overflow: hidden;">
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'score'">
                                <a-typography-text strong type="success">{{ record.score }}</a-typography-text>
                            </template>
                            <template v-if="column.key === 'max'">
                                <a-typography-text type="secondary">/ {{ record.max }}</a-typography-text>
                            </template>
                        </template>
                        <template #summary>
                            <a-table-summary fixed>
                                <a-table-summary-row>
                                    <a-table-summary-cell :index="0"><strong>{{ t('total_score') }}</strong></a-table-summary-cell>
                                    <a-table-summary-cell :index="1" :align="'right'">
                                        <a-typography-title :level="4" style="margin: 0; color: #1890ff;">
                                            {{ selectedCourse.score }}
                                        </a-typography-title>
                                    </a-table-summary-cell>
                                    <a-table-summary-cell :index="2" />
                                </a-table-summary-row>
                            </a-table-summary>
                        </template>
                    </a-table>
                </div>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { FilePdfOutlined, EyeOutlined, BookOutlined } from '@ant-design/icons-vue';
import { router } from '@inertiajs/vue3';
import dayjs from 'dayjs';

const { t } = useI18n();

const props = defineProps({
    student: Object,
    academic_history: Array
});

const downloadPdf = () => {
    window.open(route('educational.transcript.show.pdf', props.student.id), '_blank');
};

const courseColumns = computed(() => [
    { title: t('subject'), dataIndex: 'subject', key: 'subject' },
    { title: t('score'), dataIndex: 'score', key: 'score', align: 'center', width: 80 },
    { title: t('grade'), dataIndex: 'grade', key: 'grade', align: 'center', width: 80 },
    { title: t('detail'), key: 'action', align: 'right', width: 100 }
]);

const detailColumns = computed(() => [
    { title: t('type'), dataIndex: 'type', key: 'type' },
    { title: t('score'), dataIndex: 'score', key: 'score', align: 'right' },
    { title: t('max'), dataIndex: 'max', key: 'max', align: 'right' },
]);

const isModalVisible = ref(false);
const selectedCourse = ref(null);

const openModal = (course) => {
    selectedCourse.value = course;
    isModalVisible.value = true;
};

const getGradeTagColor = (grade) => {
    if (['A', 'A+'].includes(grade)) return 'success';
    if (['B', 'B+'].includes(grade)) return 'processing';
    if (['C', 'C+'].includes(grade)) return 'warning';
    if (['D', 'E'].includes(grade)) return 'error';
    return 'default';
};
</script>

<style scoped>
.course-table :deep(.ant-table-thead > tr > th) {
    background-color: #fafafa;
    font-weight: 600;
}

@media (max-width: 576px) {
    :deep(.ant-page-header-heading) {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    :deep(.ant-page-header-heading-extra) {
        margin: 0;
        width: 100%;
        display: flex;
        justify-content: flex-start;
    }
    :deep(.responsive-timeline-card .ant-card-head-wrapper) {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    :deep(.responsive-timeline-card .ant-card-extra) {
        width: 100%;
        text-align: left;
        padding-bottom: 8px;
    }
}
</style>
