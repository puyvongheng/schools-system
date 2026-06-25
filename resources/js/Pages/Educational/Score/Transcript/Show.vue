<template>
    <AuthenticatedLayout :header-title="t('student_transcript')">



        <PageHeader :title="t('academic_operation_summary')">
            <template #extra>
                <a-space>
                    <a-select
                        v-if="student.enrolled_majors && student.enrolled_majors.length > 1"
                        v-model:value="selectedMajor"
                        style="width: 250px;"
                        @change="handleMajorChange"
                        :placeholder="t('select_major') || 'ជ្រើសរើសជំនាញ'"
                    >
                        <a-select-option
                            v-for="major in student.enrolled_majors"
                            :key="major.id"
                            :value="major.id"
                        >
                            {{ major.name }} ({{ major.degree }})
                        </a-select-option>
                    </a-select>
                    <a-button type="primary" style="background-color: #52c41a; border-color: #52c41a;" @click="downloadPdf">
                        <template #icon><FilePdfOutlined /></template>
                        {{ t('pdf') }}
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <a-card :bordered="false" style="margin-bottom: 24px; border-radius: 8px;">
            <a-descriptions size="small" :column="{ xs: 1, sm: 2, md: 3, lg: 3 }">
                <a-descriptions-item :label="t('student_name')">
                    <strong>{{ student.name }}</strong>
                </a-descriptions-item>
                <a-descriptions-item :label="t('student_id')">
                    <a-typography-text copyable>{{ student.code }}</a-typography-text>
                </a-descriptions-item>
                <a-descriptions-item :label="t('major')">
                    <span style="color: #1890ff;">{{ student.major }}</span>
                </a-descriptions-item>

                <a-descriptions-item :label="t('degree')">
                    <span style="color: #1890ff;">{{ student.degree }}</span>
                </a-descriptions-item>
                <a-descriptions-item :label="t('faculty')">
                    <span style="color: #1890ff;">{{ student.faculty }}</span>
                </a-descriptions-item>

                <a-descriptions-item :label="t('enrollment_year')">
                    <span style="color: #1890ff;">{{ student.year }}</span>
                </a-descriptions-item>
                <a-descriptions-item :label="t('generation')">
                    <span style="color: #1890ff;">{{ student.generation }}</span>
                </a-descriptions-item>
            </a-descriptions>
        </a-card>


                <a-row :gutter="24">
                    <a-col :xs="24" :lg="16">
                        <a-card :title="'📅 ' + t('academic_history')" :bordered="false"
                            style="border-radius: 8px;">
                            <a-timeline mode="left" style="padding-top: 20px;">
                                <template v-for="yearGroup in academic_history" :key="yearGroup.year">
                                    <a-timeline-item v-for="semester in yearGroup.semesters"
                                        :key="semester.semester_name" color="blue">

                                        <a-card size="small" :bordered="true" hoverable class="responsive-timeline-card" style="margin-bottom: 10px;">
                                            <template #title>
                                                <a-space wrap align="center">
                                                    <a-tag color="cyan" style="margin-bottom: 4px;">{{ yearGroup.year }}</a-tag>
                                                   {{ semester.semester_name }}
                                                </a-space>
                                            </template>

                                            <template #extra>
                                                <a-statistic :title="t('gpa')" :value="semester.gpa" class="gpa-statistic"
                                                    :value-style="{ color: '#3f8600', fontSize: '16px', fontWeight: 'bold' }"
                                                    suffix="" />
                                            </template>

                                            <div style="margin-bottom: 16px;">
                                                <a-tag>{{ t('credits_earned') }} {{ semester.credits }}</a-tag>
                                            </div>

                                            <a-table :dataSource="semester.courses" :columns="courseColumns"
                                                :pagination="false" rowKey="subject" size="small" :bordered="false"
                                                :scroll="{ x: 'max-content' }">

                                                <template #bodyCell="{ column, record }">
                                                    <template v-if="column.key === 'subject'">
                                                        <div style="font-weight: bold; font-size: 12px; line-height: 1.4;">
                                                            {{ record.subject }}
                                                            <div v-if="record.teacher_name" style="font-size: 10px; color: #8c8c8c; font-weight: normal; margin-top: 2px;">
                                                                {{ t('teacher') || 'គ្រូបង្រៀន' }}: {{ record.teacher_name }}
                                                            </div>
                                                            <div v-if="record.last_input_date" style="font-size: 9px; color: #8c8c8c; font-weight: normal; margin-top: 2px;">
                                                                {{ t('last_score_input') || 'បញ្ចូលពិន្ទុចុងក្រោយ' }}: {{ record.last_input_date }}
                                                            </div>
                                                        </div>
                                                    </template>

                                                    <template v-else-if="column.key === 'grade'">
                                                        <a-tag :color="getGradeTagColor(record.grade)">
                                                            {{ record.grade }}
                                                        </a-tag>
                                                    </template>

                                                    <template v-else-if="column.key === 'action'">
                                                        <a-button type="link" size="small" @click="openModal(record)">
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
                        <a-space direction="vertical" style="width: 100%;" size="middle">

                            <a-typography-title :level="4" style="margin-top: 0;">
                                📈 {{ t('annual_summary') }}
                            </a-typography-title>

                            <a-card v-for="year in academic_history" :key="'summary-' + year.year" hoverable
                                :bordered="false" style="border-radius: 8px;">

                                <template #title>
                                    <span style="color: #003a8c;">{{ t('academic_year_label') }} {{ year.year }}</span>
                                </template>

                                <a-row :gutter="16">
                                    <a-col :span="12">
                                        <a-statistic :title="t('annual_gpa')" :value="year.annual_gpa" :precision="2"
                                            :value-style="{ color: '#3f8600' }">
                                            <template #prefix>
                                                <span>🎓</span>
                                            </template>
                                        </a-statistic>
                                    </a-col>
                                    <a-col :span="12">
                                        <a-statistic :title="t('total_credits')" :value="year.total_credits"
                                            :value-style="{ color: '#1890ff' }">
                                        </a-statistic>
                                    </a-col>
                                </a-row>

                                <a-divider style="margin: 12px 0;" />

                                <a-typography-text type="secondary">
                                    <small>{{ t('completed_semesters', { n: year.semester_count }) }}</small>
                                </a-typography-text>
                            </a-card>
                        </a-space>
                    </a-col>
                </a-row>


            <a-modal v-model:open="isModalVisible" :footer="null" width="600px" centered>
                <template #title>
                    <a-space>
                        📘 <span>{{ selectedCourse?.subject }}</span>
                    </a-space>
                </template>

                <div v-if="selectedCourse">
                    <a-alert :message="t('score_breakdown')" type="info" show-icon style="margin-bottom: 16px;" />

                    <a-table :dataSource="selectedCourse.details" :columns="detailColumns" :pagination="false"
                        size="middle" bordered :scroll="{ x: 'max-content' }">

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

    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import PageHeader from '@/Pages/components/PageHeader.vue';
    import { ref, computed } from 'vue';
    import { useI18n } from 'vue-i18n'
    const { t } = useI18n()
    import { RollbackOutlined, FilePdfOutlined } from '@ant-design/icons-vue';
    import { Link, router } from '@inertiajs/vue3';

    const props = defineProps({
        student: Object,
        academic_history: Array
    });

    const selectedMajor = ref(props.student.selected_major_id);

    const handleMajorChange = (value) => {
        router.get(route('educational.transcript.show', props.student.id), { major_id: value }, { preserveState: true });
    };

    const downloadPdf = () => {
        window.open(route('educational.transcript.show.pdf', { id: props.student.id, major_id: props.student.selected_major_id }), '_blank');
    };

    // --- Table Columns Definition ---
    const courseColumns = computed(() => [
        { title: t('subject'), dataIndex: 'subject', key: 'subject' },
        { title: t('score'), dataIndex: 'score', key: 'score', align: 'center', width: 80 },
        { title: t('grade'), dataIndex: 'grade', key: 'grade', align: 'center', width: 80 },
        { title: t('detail'), key: 'action', align: 'right', width: 80 }
    ]);

    const detailColumns = computed(() => [
        { title: t('type'), dataIndex: 'type', key: 'type' },
        { title: t('score'), dataIndex: 'score', key: 'score', align: 'right' },
        { title: t('max'), dataIndex: 'max', key: 'max', align: 'right' },
    ]);

    // --- Modal Logic ---
    const isModalVisible = ref(false);
    const selectedCourse = ref(null);

    const openModal = (course) => {
        selectedCourse.value = course;
        isModalVisible.value = true;
    };

    // --- Helper for Ant Design Tag Colors ---
    const getGradeTagColor = (grade) => {
        if (['A', 'A+'].includes(grade)) return 'success';
        if (['B', 'B+'].includes(grade)) return 'processing'; // Blue
        if (['C', 'C+'].includes(grade)) return 'warning';    // Orange
        if (['D', 'E'].includes(grade)) return 'error';       // Red
        return 'default';
    };
</script>

<style scoped>


    /* Timeline card header wrapping */
    :deep(.responsive-timeline-card .ant-card-head-wrapper) {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    :deep(.responsive-timeline-card .ant-card-head-title) {
        padding: 12px 0 0 0;
        white-space: normal;
    }
    :deep(.responsive-timeline-card .ant-card-extra) {
        padding: 0 0 12px 0;
        width: 100%;
        text-align: left;
    }
    :deep(.gpa-statistic .ant-statistic-title) {
        margin-bottom: 0;
    }
    :deep(.gpa-statistic .ant-statistic-content) {
        line-height: 1.2;
    }

    /* Ensure tables don't jump too much on mobile */
    :deep(.ant-table-wrapper) {
        max-width: 100%;
        overflow-x: auto;
    }
</style>





