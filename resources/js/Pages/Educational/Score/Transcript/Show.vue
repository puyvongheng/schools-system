<template>
    <AuthenticatedLayout :header-title="$t('ព្រឹត្តិបត្រពិន្ទុនិស្សិត (Student Transcript)')">

                <a-card :bordered="true" style="margin-bottom: 24px; border-radius: 8px;">
                    <a-page-header title="សង្ខេបប្រតិបត្តិការសិក្សា" sub-title="សង្ខេបប្រតិបត្តិការសិក្សា"
                    >


                        <template #tags>
                            <a-tag color="blue">Active Student</a-tag>
                        </template>
                        <template #extra>
                            <Link :href="route('educational.transcript.index')">
                                <a-button type="default">
                                    <template #icon><RollbackOutlined /></template>
                                    ត្រឡប់ក្រោយ (Back)
                                </a-button>
                            </Link>

                            <a-button type="primary" style="background-color: #52c41a; border-color: #52c41a; margin-left: 8px;" @click="downloadPdf">
                                <template #icon><FilePdfOutlined /></template>
                                ទាញយកឯកសារ (Download PDF)
                            </a-button>
                        </template>

                        <a-descriptions size="small" :column="3">
                            <a-descriptions-item label="ឈ្មោះនិស្សិត">
                                <strong>{{ student.name }}</strong>
                            </a-descriptions-item>
                            <a-descriptions-item label="លេខសម្គាល់និស្សិត">
                                <a-typography-text copyable>{{ student.code }}</a-typography-text>
                            </a-descriptions-item>
                            <a-descriptions-item label="ជំនាញ">
                                <span style="color: #1890ff;">{{ student.major }}</span>
                            </a-descriptions-item>

                            <a-descriptions-item label="បរិញ្ញាបត្រ">
                                <span style="color: #1890ff;">{{ student.degree }}</span>
                            </a-descriptions-item>
                            <a-descriptions-item label="មហាវិទ្យាល័យ">
                                <span style="color: #1890ff;">{{ student.faculty }}</span>
                            </a-descriptions-item>

                            <a-descriptions-item label="ឆ្នាំចូលរៀន">
                                <span style="color: #1890ff;">{{ student.year }}</span>
                            </a-descriptions-item>
                            <a-descriptions-item label="ជំនាន់">
                                <span style="color: #1890ff;">{{ student.generation }}</span>
                            </a-descriptions-item>
                        </a-descriptions>
                    </a-page-header>
                </a-card>


                <a-row :gutter="24">
                    <a-col :xs="24" :lg="16">
                        <a-card title="📅 ប្រវត្តិការសិក្សា " :bordered="false"
                            style="border-radius: 8px;">
                            <a-timeline mode="left" style="padding-top: 20px;">
                                <template v-for="yearGroup in academic_history" :key="yearGroup.year">
                                    <a-timeline-item v-for="semester in yearGroup.semesters"
                                        :key="semester.semester_name" color="blue">

                                        <a-card size="small" :bordered="true" hoverable style="margin-bottom: 10px;">
                                            <template #title>
                                                <a-space align="center">
                                                    <a-tag color="cyan">{{ yearGroup.year }}</a-tag>
                                                    <span>{{ semester.semester_name }}</span>
                                                </a-space>
                                            </template>

                                            <template #extra>
                                                <a-statistic title="GPA" :value="semester.gpa"
                                                    :value-style="{ color: '#3f8600', fontSize: '16px', fontWeight: 'bold' }"
                                                    suffix="" />
                                            </template>

                                            <div style="margin-bottom: 16px;">
                                                <a-tag>Credits Earned: {{ semester.credits }}</a-tag>
                                            </div>

                                            <a-table :dataSource="semester.courses" :columns="courseColumns"
                                                :pagination="false" rowKey="subject" size="small" :bordered="false">

                                                <template #bodyCell="{ column, record }">
                                                    <template v-if="column.key === 'grade'">
                                                        <a-tag :color="getGradeTagColor(record.grade)">
                                                            {{ record.grade }}
                                                        </a-tag>
                                                    </template>

                                                    <template v-else-if="column.key === 'action'">
                                                        <a-button type="link" size="small" @click="openModal(record)">
                                                            View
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
                                📈 សរុបប្រចាំឆ្នាំ
                            </a-typography-title>

                            <a-card v-for="year in academic_history" :key="'summary-' + year.year" hoverable
                                :bordered="false" style="border-radius: 8px;">

                                <template #title>
                                    <span style="color: #003a8c;">Academic Year: {{ year.year }}</span>
                                </template>

                                <a-row :gutter="16">
                                    <a-col :span="12">
                                        <a-statistic title="Annual GPA" :value="year.annual_gpa" :precision="2"
                                            :value-style="{ color: '#3f8600' }">
                                            <template #prefix>
                                                <span>🎓</span>
                                            </template>
                                        </a-statistic>
                                    </a-col>
                                    <a-col :span="12">
                                        <a-statistic title="Total Credits" :value="year.total_credits"
                                            :value-style="{ color: '#1890ff' }">
                                        </a-statistic>
                                    </a-col>
                                </a-row>

                                <a-divider style="margin: 12px 0;" />

                                <a-typography-text type="secondary">
                                    <small>Completed {{ year.semester_count }} Semesters</small>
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
                    <a-alert message="Score Breakdown" type="info" show-icon style="margin-bottom: 16px;" />

                    <a-table :dataSource="selectedCourse.details" :columns="detailColumns" :pagination="false"
                        size="middle" bordered>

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
                                    <a-table-summary-cell :index="0"><strong>Total Score</strong></a-table-summary-cell>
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
    import { ref } from 'vue';
    import { RollbackOutlined, FilePdfOutlined } from '@ant-design/icons-vue';
    import { Link, router } from '@inertiajs/vue3';

    const props = defineProps({
        student: Object,
        academic_history: Array
    });

    const downloadPdf = () => {
        window.open(route('educational.transcript.show.pdf', props.student.id), '_blank');
    };

    // --- Table Columns Definition ---
    const courseColumns = [
        { title: 'Subject', dataIndex: 'subject', key: 'subject' },
        { title: 'Score', dataIndex: 'score', key: 'score', align: 'center', width: 80 },
        { title: 'Grade', dataIndex: 'grade', key: 'grade', align: 'center', width: 80 },
        { title: 'Detail', key: 'action', align: 'right', width: 80 }
    ];

    const detailColumns = [
        { title: 'Type', dataIndex: 'type', key: 'type' },
        { title: 'Score', dataIndex: 'score', key: 'score', align: 'right' },
        { title: 'Max', dataIndex: 'max', key: 'max', align: 'right' },
    ];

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