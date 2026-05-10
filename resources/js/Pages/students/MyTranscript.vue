<template>
    <AuthenticatedLayout :header-title="t('my_transcript') || 'My Transcript'">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader :title="t('academic_operation_summary_kh') || 'សេចក្តីសង្ខេបនៃប្រតិបត្តិការសិក្សា (Academic Summary)'">
                <template #extra>
                    <Btn @click="downloadPdf"
                        gradient="success"
                        class="!px-6 !py-5 !rounded-xl !font-black !text-sm shadow-lg shadow-emerald-500/30"
                        :icon-name="FilePdfOutlined"
                        :text="t('download_pdf')"
                    />
                </template>
                <template #extra-content>
                    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6 mt-8">
                        <div v-for="info in [
                            { label: t('student_name'), value: student.name, bold: true },
                            { label: t('student_id'), value: student.code, copyable: true },
                            { label: t('major'), value: student.major, color: 'primary' },
                            { label: t('degree'), value: student.degree, color: 'primary' },
                            { label: t('faculty'), value: student.faculty, color: 'primary' },
                            { label: t('enrollment_year'), value: student.year, color: 'primary' },
                            { label: t('generation'), value: student.generation, color: 'primary' }
                        ]" :key="info.label" class="space-y-1">
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest block">{{ info.label }}</span>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-black" :class="[info.bold ? 'text-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400', info.color === 'primary' ? 'text-primary' : '']" :style="info.color === 'primary' ? { color: token.colorPrimary } : {}">
                                    {{ info.value }}
                                </span>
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
                        <h3 class="text-base font-black text-slate-900 dark:text-white mb-10 flex items-center gap-2">
                            <CalendarOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            {{ t('academic_history') }}
                        </h3>

                        <div class="space-y-12">
                            <div v-for="yearGroup in academic_history" :key="yearGroup.year" class="relative pl-8 border-l-2 border-slate-100 dark:border-slate-800 last:border-none">
                                <div class="absolute -left-2.5 top-0 w-5 h-5 rounded-full bg-primary border-4 border-white dark:border-slate-900 shadow-lg" :style="{ background: token.colorPrimary }"></div>
                                
                                <div class="space-y-8">
                                    <h4 class="text-lg font-black text-slate-900 dark:text-white m-0">{{ t('academic_year_label') }} {{ yearGroup.year }}</h4>
                                    
                                    <div v-for="semester in yearGroup.semesters" :key="semester.semester_name" 
                                        class="group bg-slate-50/50 dark:bg-white/[0.02] rounded-[2rem] border dark:border-slate-800 overflow-hidden hover:border-primary/30 transition-all">
                                        <div class="p-6 border-b dark:border-slate-800 flex flex-wrap items-center justify-between gap-4">
                                            <div class="flex items-center gap-3">
                                                <span class="px-3 py-1 rounded-lg bg-primary/10 text-primary text-[10px] font-black uppercase tracking-widest"
                                                    :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                                    {{ yearGroup.year }}
                                                </span>
                                                <span class="text-sm font-black text-slate-900 dark:text-white">{{ semester.semester_name }}</span>
                                            </div>
                                            <div class="flex items-center gap-6">
                                                <div class="flex flex-col items-end">
                                                    <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">GPA</span>
                                                    <span class="text-base font-black text-emerald-500 leading-tight">{{ semester.gpa }}</span>
                                                </div>
                                                <div class="flex flex-col items-end">
                                                    <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ t('credits') }}</span>
                                                    <span class="text-base font-black text-primary leading-tight" :style="{ color: token.colorPrimary }">{{ semester.credits }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="p-6">
                                            <div v-if="semester.no_evaluation_form" class="p-10 rounded-[1.5rem] bg-slate-500/5 border-2 border-dashed border-slate-500/20 text-center space-y-6">
                                                 <div class="w-16 h-16 rounded-full bg-slate-500/10 text-slate-500 flex items-center justify-center text-2xl mx-auto">
                                                     <HourglassOutlined />
                                                 </div>
                                                 <div>
                                                     <h5 class="text-sm font-black text-slate-900 dark:text-white m-0">ចាមសិនមិនទានមានកាដាក់អោយវាយតម្លែទេ</h5>
                                                     <p class="text-xs font-bold text-slate-500 mt-2">Wait a moment, the school has not yet posted the evaluation form for this semester.</p>
                                                 </div>
                                             </div>

                                             <div v-else-if="semester.needs_evaluation" class="p-10 rounded-[1.5rem] bg-amber-500/5 border-2 border-dashed border-amber-500/20 text-center space-y-6">
                                                <div class="w-16 h-16 rounded-full bg-amber-500/10 text-amber-500 flex items-center justify-center text-2xl mx-auto">
                                                    <ExclamationCircleOutlined />
                                                </div>
                                                <div>
                                                    <h5 class="text-sm font-black text-slate-900 dark:text-white m-0">{{ t('evaluation_required') }}</h5>
                                                    <p class="text-xs font-bold text-slate-500 mt-2">{{ t('evaluation_required_desc') }}</p>
                                                </div>
                                                <Btn @click="goToEvaluation(semester)"
                                                    gradient="primary"
                                                    class="!px-8 !py-5 !rounded-xl !font-black !text-xs shadow-lg shadow-primary/30"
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
                                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ record.subject }}</span>
                                                    </template>
                                                    <template v-else-if="column.key === 'score'">
                                                        <span class="text-xs font-black text-slate-900 dark:text-white">{{ record.score }}</span>
                                                    </template>
                                                    <template v-if="column.key === 'grade'">
                                                        <span class="px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest w-12 text-center inline-block"
                                                            :class="{
                                                                'bg-emerald-500/10 text-emerald-500': ['A', 'A+'].includes(record.grade),
                                                                'bg-blue-500/10 text-blue-500': ['B', 'B+'].includes(record.grade),
                                                                'bg-amber-500/10 text-amber-500': ['C', 'C+'].includes(record.grade),
                                                                'bg-red-500/10 text-red-500': ['D', 'E'].includes(record.grade)
                                                            }">
                                                            {{ record.grade }}
                                                        </span>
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
                            <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] m-0">{{ t('annual_summary') }}</h3>
                        </div>

                        <div v-for="year in academic_history" :key="'summary-' + year.year" 
                            class="p-8 rounded-[2.5rem] bg-white dark:bg-antdark shadow-xl border dark:border-slate-800 space-y-6 group hover:translate-x-1 transition-all">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-black text-slate-900 dark:text-white m-0">AY {{ year.year }}</h4>
                                <span class="px-3 py-1 rounded-lg bg-slate-100 dark:bg-white/10 text-[9px] font-black uppercase text-slate-400">
                                    {{ t('completed_semesters', { n: year.semester_count }) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="p-5 rounded-3xl bg-emerald-500/5 border border-emerald-500/10 flex flex-col items-center justify-center gap-2">
                                    <span class="text-[9px] font-black text-emerald-500 uppercase tracking-widest">{{ t('annual_gpa') }}</span>
                                    <span class="text-xl font-black text-emerald-500">{{ year.annual_gpa }}</span>
                                </div>
                                <div class="p-5 rounded-3xl bg-primary/5 border border-primary/10 flex flex-col items-center justify-center gap-2"
                                    :style="{ backgroundColor: token.colorPrimary + '08', borderColor: token.colorPrimary + '15' }">
                                    <span class="text-[9px] font-black text-primary uppercase tracking-widest" :style="{ color: token.colorPrimary }">{{ t('total_credits') }}</span>
                                    <span class="text-xl font-black text-primary" :style="{ color: token.colorPrimary }">{{ year.total_credits }}</span>
                                </div>
                            </div>

                            <div class="h-px bg-slate-100 dark:bg-slate-800"></div>
                            <div class="flex items-center justify-center gap-2 text-[9px] font-black text-slate-400 uppercase tracking-widest">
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
                            <h4 class="text-xl font-black text-slate-900 dark:text-white m-0 leading-tight">{{ selectedCourse.subject }}</h4>
                            <p class="text-xs font-bold text-slate-500 mt-1 m-0">Score Breakdown & Analysis</p>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-antdark rounded-[2rem] border dark:border-slate-800 overflow-hidden">
                        <a-table :dataSource="selectedCourse.details" :columns="detailColumns" :pagination="false"
                            size="middle" class="premium-table">
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'type'">
                                    <span class="text-xs font-black text-slate-600 dark:text-slate-400 uppercase tracking-wider">{{ record.type }}</span>
                                </template>
                                <template v-if="column.key === 'score'">
                                    <span class="text-sm font-black text-emerald-500">{{ record.score }}</span>
                                </template>
                                <template v-if="column.key === 'max'">
                                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">/ {{ record.max }}</span>
                                </template>
                            </template>
                            <template #summary>
                                <a-table-summary-row class="bg-slate-50 dark:bg-white/5">
                                    <a-table-summary-cell :index="0" class="!py-6">
                                        <span class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-widest px-4">{{ t('total_score') }}</span>
                                    </a-table-summary-cell>
                                    <a-table-summary-cell :index="1" :align="'right'">
                                        <span class="text-2xl font-black text-primary px-4" :style="{ color: token.colorPrimary }">
                                            {{ selectedCourse.score }}
                                        </span>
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
    CheckCircleOutlined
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
    @apply !bg-slate-50 dark:!bg-slate-800/50 !text-slate-400 !font-black !text-[10px] !uppercase !tracking-widest !border-b dark:!border-slate-800;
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
:deep(.ant-modal-title) {
    @apply !text-xl !font-black dark:!text-white;
}
</style>






