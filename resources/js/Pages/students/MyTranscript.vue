<template>
    <AuthenticatedLayout :header-title="t('my_transcript') || 'My Transcript'">
        <div class="space-y-8 pb-12">
            <PageHeader :title="t('academic_operation_summary_kh') || 'សេចក្តីសង្ខេបនៃប្រតិបត្តិការសិក្សា (Academic Summary)'">
                <template #extra>
                    <Btn @click="downloadPdf"
                        gradient="success"
                        class="!px-6 !py-5 !rounded-xl !text-sm shadow-lg shadow-emerald-500/30"
                        :icon-name="FilePdfOutlined"
                        :text="t('download_pdf')"
                    />
                </template>
                <template #extra-content>
                    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6 mt-8">
                         <div v-for="info in [
                            { label: t('student_name'), value: student.name },
                            { label: t('student_id'), value: student.code, copyable: true },
                            { label: t('major'), value: student.major, color: 'primary' },
                            { label: t('degree'), value: student.degree, color: 'primary' },
                            { label: t('faculty'), value: student.faculty, color: 'primary' },
                            { label: t('enrollment_year'), value: student.year, color: 'primary' },
                            { label: t('generation'), value: student.generation, color: 'primary' }
                        ]" :key="info.label" class="space-y-1">
                             <a-typography-text type="secondary" class="!text-[10px] !block">{{ info.label }}</a-typography-text>
                            <div class="flex items-center gap-2">
                                <a-typography-text class="!text-xs" :class="[info.color === 'primary' ? '!text-primary' : '!text-slate-600 dark:!text-slate-400']" :style="info.color === 'primary' ? { color: token.colorPrimary } : {}">
                                    {{ info.value }}
                                </a-typography-text>
                                <a-typography-text v-if="info.copyable" copyable :content="info.value" class="!text-[10px]" />
                            </div>
                        </div>
                    </div>
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Academic History Timeline -->
                <div class="lg:col-span-8 space-y-8">
                    <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800">
                         <a-typography-text class="!text-base !text-slate-900 dark:!text-white !mb-10 !flex !items-center !gap-2">
                            <CalendarOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            {{ t('academic_history') }}
                        </a-typography-text>

                        <div class="space-y-12">
                            <div v-for="yearGroup in academic_history" :key="yearGroup.year" class="relative pl-8 border-l-2 border-slate-100 dark:border-slate-800 last:border-none">
                                <div class="absolute -left-2.5 top-0 w-5 h-5 rounded-full bg-primary border-4 border-white dark:border-slate-900 shadow-lg" :style="{ background: token.colorPrimary }"></div>
                                
                                 <div class="space-y-8">
                                    <a-typography-title :level="4" class="!text-lg !text-slate-900 dark:!text-white !m-0">{{ t('academic_year_label') }} {{ yearGroup.year }}</a-typography-title>
                                    
                                    <div v-for="semester in yearGroup.semesters" :key="semester.semester_name" 
                                        class="group bg-slate-50/50 dark:bg-white/[0.02] rounded-[2rem] border dark:border-slate-800 overflow-hidden hover:border-primary/30 transition-all">
                                         <div class="p-6 border-b dark:border-slate-800 flex flex-wrap items-center justify-between gap-4">
                                            <div class="flex items-center gap-3">
                                                <a-tag class="!px-3 !py-1 !rounded-lg !bg-primary/10 !text-primary !text-[10px] !border-none"
                                                    :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                                    {{ yearGroup.year }}
                                                </a-tag>
                                                <a-typography-text class="!text-sm !text-slate-900 dark:!text-white">{{ semester.semester_name }}</a-typography-text>
                                                
                                                <!-- Status Badge -->
                                                <a-tag v-if="semester.needs_evaluation || semester.no_evaluation_form" 
                                                    class="!px-2 !py-0.5 !rounded-md !text-[9px] !border-none !bg-amber-500/10 !text-amber-500 flex items-center gap-1">
                                                    <LockOutlined class="!text-[10px]" />
                                                    {{ t('locked') || 'Locked' }}
                                                </a-tag>
                                                <a-tag v-else 
                                                    class="!px-2 !py-0.5 !rounded-md !text-[9px] !border-none !bg-emerald-500/10 !text-emerald-500 flex items-center gap-1">
                                                    <CheckCircleOutlined class="!text-[10px]" />
                                                    {{ t('unlocked') || 'Unlocked' }}
                                                </a-tag>
                                            </div>
                                             <div class="flex items-center gap-6">
                                                <div class="flex flex-col items-end">
                                                    <a-typography-text class="!text-[9px] !text-slate-400 !block">GPA</a-typography-text>
                                                    <a-typography-text class="!text-base !text-emerald-500 !leading-tight !block">{{ semester.gpa }}</a-typography-text>
                                                </div>
                                                <div class="flex flex-col items-end">
                                                    <a-typography-text class="!text-[9px] !text-slate-400 !block">{{ t('credits') }}</a-typography-text>
                                                    <a-typography-text class="!text-base !text-primary !leading-tight !block" :style="{ color: token.colorPrimary }">{{ semester.credits }}</a-typography-text>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="p-6">
                                            <div v-if="semester.no_evaluation_form" class="p-10 rounded-[1.5rem] bg-slate-500/5 border-2 border-dashed border-slate-500/20 text-center space-y-6">
                                                  <div class="w-16 h-16 rounded-full bg-slate-500/10 text-slate-500 flex items-center justify-center text-2xl mx-auto">
                                                     <HourglassOutlined />
                                                 </div>
                                                 <div>
                                                     <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !m-0 !block">មិនទាន់មានការវាយតម្លៃ</a-typography-text>
                                                     <a-typography-text type="secondary" class="!text-xs !mt-2 !block">សាលាមិនទាន់បានដាក់ឱ្យវាយតម្លៃគ្រូបង្រៀនសម្រាប់ឆមាសនេះនៅឡើយទេ។ (No evaluation form available yet)</a-typography-text>
                                                 </div>
                                             </div>

                                             <div v-else-if="semester.needs_evaluation" class="p-10 rounded-[1.5rem] bg-amber-500/5 border border-dashed border-amber-500/20 text-center space-y-6">
                                                 <div class="w-16 h-16 rounded-full bg-amber-500/10 text-amber-500 flex items-center justify-center text-2xl mx-auto relative">
                                                    <ExclamationCircleOutlined />
                                                    <div class="absolute -top-1 -right-1 w-6 h-6 rounded-full bg-white dark:bg-slate-900 flex items-center justify-center shadow-sm">
                                                        <LockOutlined class="text-[10px]" />
                                                    </div>
                                                </div>
                                                <div class="max-w-xs mx-auto">
                                                    <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !m-0 !block !font-semibold">{{ t('evaluation_required') }}</a-typography-text>
                                                    <a-typography-text type="secondary" class="!text-xs !mt-2 !block">{{ t('evaluation_required_desc') || 'Please evaluate all your teachers to unlock your academic results for this semester.' }}</a-typography-text>
                                                </div>
                                                 <Btn @click="goToEvaluation(semester)"
                                                    gradient="primary"
                                                    class="!px-10 !py-5 !rounded-xl !text-xs shadow-lg shadow-primary/30"
                                                    :icon-name="CheckOutlined"
                                                    :text="t('go_to_evaluation')"
                                                />
                                            </div>

                                            <a-table 
                                                v-else
                                                :dataSource="semester.courses" 
                                                :columns="courseColumns"
                                                :pagination="false" 
                                                rowKey="subject" 
                                                size="small" 
                                                class="premium-table"
                                            >
                                                 <template #bodyCell="{ column, record }">
                                                     <template v-if="column.key === 'subject'">
                                                        <a-typography-text class="!text-xs !text-slate-700 dark:!text-slate-300">{{ record.subject }}</a-typography-text>
                                                    </template>
                                                     <template v-else-if="column.key === 'score'">
                                                        <a-typography-text class="!text-xs !text-slate-900 dark:!text-white">{{ record.score }}</a-typography-text>
                                                    </template>
                                                     <template v-else-if="column.key === 'grade'">
                                                        <a-tag class="!px-3 !py-1 !rounded-lg !text-[10px] !w-12 !text-center !inline-block !border-none"
                                                            :color="['A', 'A+'].includes(record.grade) ? 'success' : ['B', 'B+'].includes(record.grade) ? 'processing' : ['C', 'C+'].includes(record.grade) ? 'warning' : 'error'">
                                                            {{ record.grade }}
                                                        </a-tag>
                                                    </template>
                                                    <template v-else-if="column.key === 'action'">
                                                        <div class="flex justify-end">
                                                            <Btn @click="openModal(record)"
                                                                class="!w-8 !h-8 !p-0 !rounded-lg !flex !items-center !justify-center !bg-slate-100 dark:!bg-white/10 !text-slate-400 hover:!text-primary transition-all"
                                                                :icon-name="EyeOutlined"
                                                            />
                                                        </div>
                                                    </template>
                                                </template>
                                            </a-table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Annual Summary Sidebar -->
                <div class="lg:col-span-4 space-y-8">
                    <div class="sticky top-8 space-y-8">
                         <div class="flex items-center gap-3 px-4">
                            <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
                            <a-typography-text class="!text-xs !text-slate-400 !m-0">{{ t('annual_summary') }}</a-typography-text>
                        </div>

                        <div v-for="year in academic_history" :key="'summary-' + year.year" 
                            class="p-8 rounded-[2.5rem] bg-white dark:bg-antdark shadow-xl border dark:border-slate-800 space-y-6 group hover:translate-x-1 transition-all">
                             <div class="flex items-center justify-between">
                                <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !m-0">AY {{ year.year }}</a-typography-text>
                                <a-tag class="!px-3 !py-1 !rounded-lg !bg-slate-100 dark:!bg-white/10 !text-[9px] !text-slate-400 !border-none">
                                    {{ t('completed_semesters', { n: year.semester_count }) }}
                                </a-tag>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="p-5 rounded-3xl bg-emerald-500/5 border border-emerald-500/10 flex flex-col items-center justify-center gap-2">
                                    <a-typography-text class="!text-[9px] !text-emerald-500 !block">{{ t('annual_gpa') }}</a-typography-text>
                                    <a-typography-text class="!text-xl !text-emerald-500 !block">{{ year.annual_gpa }}</a-typography-text>
                                </div>
                                <div class="p-5 rounded-3xl bg-primary/5 border border-primary/10 flex flex-col items-center justify-center gap-2"
                                    :style="{ backgroundColor: token.colorPrimary + '08', borderColor: token.colorPrimary + '15' }">
                                    <a-typography-text class="!text-[9px] !text-primary !block" :style="{ color: token.colorPrimary }">{{ t('total_credits') }}</a-typography-text>
                                    <a-typography-text class="!text-xl !text-primary !block" :style="{ color: token.colorPrimary }">{{ year.total_credits }}</a-typography-text>
                                </div>
                            </div>

                            <div class="h-px bg-slate-100 dark:bg-slate-800"></div>
                            <div class="flex items-center justify-center gap-2 text-[9px] text-slate-400">
                                <CheckCircleOutlined class="text-emerald-500" /> Academic Progress Complete
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Score Breakdown Modal -->
            <a-modal v-model:open="isModalVisible" :title="null" :footer="null" width="650px" centered class="premium-modal">
                <div v-if="selectedCourse" class="py-6 space-y-8">
                    <div class="flex items-center gap-6 p-6 rounded-[2.5rem] bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                        <div class="w-16 h-16 rounded-2xl bg-primary/10 text-primary flex items-center justify-center text-2xl"
                            :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                            <BookOutlined />
                        </div>
                         <div class="flex-1 min-w-0">
                            <a-typography-title :level="4" class="!text-xl !text-slate-900 dark:!text-white !m-0 !leading-tight">{{ selectedCourse.subject }}</a-typography-title>
                            <a-typography-text type="secondary" class="!text-xs !mt-1 !block">Score Breakdown & Analysis</a-typography-text>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-antdark rounded-[2rem] border dark:border-slate-800 overflow-hidden">
                        <a-table :dataSource="selectedCourse.details" :columns="detailColumns" :pagination="false"
                            size="middle" class="premium-table">
                             <template #bodyCell="{ column, record }">
                                 <template v-if="column.key === 'type'">
                                    <a-typography-text type="secondary" class="!text-xs !block">{{ record.type }}</a-typography-text>
                                </template>
                                 <template v-else-if="column.key === 'score'">
                                    <a-typography-text class="!text-sm !text-emerald-500 !block">{{ record.score }}</a-typography-text>
                                </template>
                                 <template v-else-if="column.key === 'max'">
                                    <a-typography-text type="secondary" class="!text-[10px] !block">/ {{ record.max }}</a-typography-text>
                                </template>
                            </template>
                            <template #summary>
                                <a-table-summary-row class="bg-slate-50 dark:bg-white/5">
                                     <a-table-summary-cell :index="0" class="!py-6">
                                        <a-typography-text class="!text-xs !text-slate-900 dark:!text-white !block !px-4">{{ t('total_score') }}</a-typography-text>
                                    </a-table-summary-cell>
                                    <a-table-summary-cell :index="1" :align="'right'">
                                        <a-typography-text class="!text-2xl !text-primary !block !px-4" :style="{ color: token.colorPrimary }">
                                            {{ selectedCourse.score }}
                                        </a-typography-text>
                                    </a-table-summary-cell>
                                    <a-table-summary-cell :index="2" />
                                </a-table-summary-row>
                            </template>
                        </a-table>
                    </div>
                </div>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';
import { 
    FilePdfOutlined, 
    EyeOutlined, 
    BookOutlined,
    CalendarOutlined,
    ExclamationCircleOutlined,
    HourglassOutlined,
    CheckCircleOutlined,
    LockOutlined,
    CheckOutlined
} from '@ant-design/icons-vue';
import { router } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import Btn from '@/Pages/components/buttons/Btn.vue';

const { useToken } = theme;
const { token } = useToken();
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
    { title: t('detail'), key: 'action', align: 'right', width: 80 }
]);

const detailColumns = computed(() => [
    { title: t('type'), dataIndex: 'type', key: 'type' },
    { title: t('score'), dataIndex: 'score', key: 'score', align: 'right', width: 100 },
    { title: t('max'), dataIndex: 'max', key: 'max', align: 'right', width: 80 },
]);

const isModalVisible = ref(false);
const selectedCourse = ref(null);

const openModal = (course) => {
    selectedCourse.value = course;
    isModalVisible.value = true;
};

const goToEvaluation = (semester) => {
    localStorage.setItem('evaluation_context', JSON.stringify({
        academic_year_id: semester.academic_year_id,
        semester_id: semester.semester_id,
        major_degree_level_id: semester.major_degree_level_id,
        study_shift_id: semester.study_shift_id,
        year_level: semester.year_level
    }));
    router.visit(route('evaluation.custom', { slug: semester.evaluation_slug }));
};
</script>

<style scoped>
 :deep(.ant-table-thead > tr > th) {
    @apply !bg-slate-50 dark:!bg-slate-800/50 !text-slate-400 !text-[10px] !border-b dark:!border-slate-800;
}
:deep(.ant-table-row) {
    @apply hover:!bg-slate-50/50 dark:hover:!bg-white/5;
}
:deep(.ant-table-cell) {
    @apply dark:!text-slate-300 dark:!border-slate-800 !py-4;
}

:deep(.ant-modal-content) {
    @apply !rounded-[3rem] !p-8 dark:!bg-antdark;
}
:deep(.ant-modal-header) {
    @apply !p-0 !mb-4 dark:!bg-antdark dark:!border-slate-800;
}
</style>

