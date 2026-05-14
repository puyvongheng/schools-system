<script setup>
import { reactive, watch, computed, ref, onMounted, onUnmounted } from 'vue'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'
dayjs.extend(relativeTime)
import { useI18n } from 'vue-i18n'
import { Head, router, useForm } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    BookOutlined,
    SaveOutlined,
    CheckCircleOutlined,
    CalendarOutlined,
    SolutionOutlined,
    DownloadOutlined,
    FileExcelOutlined,
    FileTextOutlined,
    FilePdfOutlined
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    students: Array,
    scoreTypes: Array,
    classes: Array,
    activeClass: Object,
    academicYears: Array,
    semesters: Array,
    filters: Object
})

const filters = reactive({
    curriculum_subject_id: props.filters.curriculum_subject_id ? Number(props.filters.curriculum_subject_id) : (props.classes[0]?.id || null),
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null
})

const form = useForm({
    curriculum_subject_id: filters.curriculum_subject_id,
    scores: {}
})

// Initialize form scores when students or activeClass changes
const initForm = () => {
    form.curriculum_subject_id = filters.curriculum_subject_id
    form.scores = {}
    props.students.forEach(student => {
        form.scores[student.id] = {}
        props.scoreTypes.forEach(type => {
            form.scores[student.id][type.id] = student.scores[type.id] || null
        })
    })
}

initForm()

watch(() => props.students, initForm, { deep: true })

const handleFilter = () => {
    router.get(route('teachers.students.score'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.curriculum_subject_id, handleFilter)
watch(() => [filters.academic_year_id, filters.semester_id], () => {
    filters.curriculum_subject_id = null
    handleFilter()
})

const calculateTotal = (studentId) => {
    const studentScores = form.scores[studentId]
    if (!studentScores) return 0
    return Object.values(studentScores).reduce((acc, val) => acc + (Number(val) || 0), 0).toFixed(2)
}

const columns = computed(() => {
    const cols = [
        { title: '', key: 'avatar', width: 60, align: 'center', fixed: 'left' },
        { title: t('name') || 'Name', key: 'full_name', minWidth: 180, fixed: 'left' },
        { title: t('id_code') || 'ID', key: 'code', width: 100, align: 'center' },
    ]
    
    props.scoreTypes.forEach(type => {
        cols.push({ 
            title: `${type.name} (${type.max_score})`, 
            key: `type_${type.id}`, 
            dataIndex: ['scores', type.id], 
            width: 120, 
            align: 'center' 
        })
    })
    
    cols.push({ title: t('total') || 'Total', key: 'total', width: 100, align: 'center', fixed: 'right' })
    
    return cols
})

const submit = () => {
    form.post(route('teachers.students.score.store'), {
        preserveScroll: true,
        onSuccess: () => {
            message.success(t('scores_updated') || 'Scores updated successfully')
        }
    })
}

const handleExport = (format) => {
    window.open(route('teachers.students.score.export', { ...filters, format }), '_blank')
}

const activeUserIds = ref(new Set());
const currentTime = ref(Date.now());

onMounted(() => {
    if (window.Echo) {
        window.Echo.join('presence.online')
            .here((users) => {
                users.forEach(u => activeUserIds.value.add(u.id));
            })
            .joining((user) => {
                activeUserIds.value.add(user.id);
            })
            .leaving((user) => {
                activeUserIds.value.delete(user.id);
            });
    }

    const timer = setInterval(() => {
        currentTime.value = Date.now();
    }, 60000);

    onUnmounted(() => {
        clearInterval(timer);
        if (window.Echo) {
            window.Echo.leave('presence.online');
        }
    });
});
</script>

<template>
    <Head :title="t('student_scores') || 'Student Scores'" />
    <AuthenticatedLayout :header-title="t('student_scores') || 'Student Scores'">
        <div class="space-y-8 pb-12">
            <PageHeader 
                :title="t('score_management_kh') || 'ការគ្រប់គ្រងពិន្ទុ (Score Management)'" 
                :sub-title="activeClass ? `${activeClass.curriculum?.major_degree_level?.major?.name} - ${activeClass.subject?.name}` : ''"
            >
                <template #title>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center text-2xl shadow-lg shadow-primary/30"
                            :style="{ background: `linear-gradient(135deg, ${token.colorPrimary}, ${token.colorPrimaryActive})` }">
                            <BookOutlined />
                        </div>
                        <a-typography-text class="!text-xl !text-slate-900 dark:!text-white">{{ t('student_scores') }}</a-typography-text>
                    </div>
                </template>
                <template #extra>
                    <a-space>
                        <a-dropdown v-if="activeClass">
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
                        <Btn v-if="activeClass" @click="submit" :disabled="form.processing"
                            gradient="success"
                            class="!px-8 !py-5 !rounded-xl !text-sm shadow-lg shadow-emerald-500/30 disabled:opacity-50"
                            :icon-name="!form.processing ? SaveOutlined : null"
                            :text="t('save_scores') || 'Save Scores'"
                        />
                    </a-space>
                </template>
            </PageHeader>

            <!-- Advanced Filters -->
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-6 shadow-xl border dark:border-slate-800">
                <div class="flex flex-wrap gap-6 items-center">
                    <div class="flex items-center gap-2 px-4 py-2 rounded-xl bg-primary/5 text-primary"
                        :style="{ backgroundColor: token.colorPrimary + '10', color: token.colorPrimary }">
                        <CalendarOutlined class="text-xs" />
                        <a-typography-text class="!text-[10px] !text-primary">{{ t('academic_year') }}</a-typography-text>
                    </div>
                    
                    <a-select
                        v-model:value="filters.academic_year_id"
                        class="min-w-[200px] text-xs"
                        :placeholder="t('all_academic_years')"
                        allowClear
                        :bordered="false"
                    >
                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                    </a-select>

                    <div class="h-6 w-px bg-slate-100 dark:bg-slate-800 hidden lg:block"></div>

                    <div class="flex items-center gap-2 px-4 py-2 rounded-xl bg-primary/5 text-primary"
                        :style="{ backgroundColor: token.colorPrimary + '10', color: token.colorPrimary }">
                        <SolutionOutlined class="text-xs" />
                        <a-typography-text class="!text-[10px] !text-primary">{{ t('semester') }}</a-typography-text>
                    </div>

                    <a-select
                        v-model:value="filters.semester_id"
                        class="min-w-[180px] text-xs"
                        :placeholder="t('all_semesters')"
                        allowClear
                        :bordered="false"
                    >
                        <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                    </a-select>
                </div>
            </div>

            <!-- Class Selection Grid -->
            <div class="space-y-4">
                <div class="flex items-center gap-3 px-4">
                    <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
                    <a-typography-text class="!text-xs !text-slate-400 !m-0">{{ t('select_class_kh') || 'ជ្រើសរើសថ្នាក់បង្រៀន' }}</a-typography-text>
                </div>
                
                <div v-if="classes.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div v-for="c in classes" :key="c.id" 
                        @click="filters.curriculum_subject_id = c.id"
                        class="group relative bg-white dark:bg-antdark rounded-[2rem] border-2 transition-all cursor-pointer overflow-hidden hover:shadow-2xl hover:-translate-y-1"
                        :class="filters.curriculum_subject_id === c.id ? 'border-primary shadow-xl ring-4 ring-primary/5' : 'border-slate-100 dark:border-slate-800'"
                        :style="filters.curriculum_subject_id === c.id ? { borderColor: token.colorPrimary } : {}">
                        
                        <div class="h-1 w-full bg-slate-100 dark:bg-slate-800 group-hover:bg-primary transition-colors"
                            :class="{ 'bg-primary': filters.curriculum_subject_id === c.id }"
                            :style="filters.curriculum_subject_id === c.id ? { background: token.colorPrimary } : {}"></div>
                        
                        <div class="p-6 space-y-4">
                            <div class="flex justify-between items-start">
                                <a-typography-text class="!text-[9px] !text-slate-400 !pe-2 !truncate !max-w-[150px] !block">{{ c.curriculum?.major_degree_level?.major?.name }}</a-typography-text>
                                <a-tag class="!px-2 !py-0.5 !rounded !bg-slate-100 dark:!bg-white/10 !text-[9px] !text-primary !border-none" :style="{ color: token.colorPrimary }">Y{{ c.curriculum?.year_level }}</a-tag>
                            </div>
                            
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !line-clamp-2 !m-0 group-hover:text-primary transition-colors !h-[2.8em] !block"
                                :style="filters.curriculum_subject_id === c.id ? { color: token.colorPrimary } : {}">
                                {{ c.subject?.name }}
                            </a-typography-text>
                            
                            <div class="pt-4 border-t dark:border-slate-800 flex justify-between items-center">
                                <div class="flex flex-col">
                                    <a-typography-text class="!text-[8px] !text-slate-400 !block">Semester</a-typography-text>
                                    <a-typography-text class="!text-[10px] !text-slate-600 dark:!text-slate-400 !block">{{ c.curriculum?.semester?.name }}</a-typography-text>
                                </div>
                                <div class="flex flex-col items-end">
                                    <a-typography-text class="!text-[8px] !text-slate-400 !block">Shift</a-typography-text>
                                    <a-typography-text class="!text-[10px] !text-slate-600 dark:!text-slate-400 !block">{{ c.curriculum?.study_shift?.name }}</a-typography-text>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="p-20 bg-white dark:bg-antdark rounded-[2.5rem] border dark:border-slate-800 flex flex-col items-center justify-center space-y-4">
                    <BookOutlined class="text-4xl text-slate-200" />
                    <a-typography-text class="!text-xs !text-slate-400 !m-0">{{ t('no_classes_found') }}</a-typography-text>
                </div>
            </div>

            <!-- Active Class Info -->
            <div v-if="activeClass" class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 relative overflow-hidden">
                <div class="absolute left-0 top-0 bottom-0 w-1.5" :style="{ background: token.colorPrimary }"></div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-8">
                    <div v-for="info in [
                        { label: t('academic_year'), value: activeClass.curriculum?.academic_year?.name, color: 'primary' },
                        { label: t('semester'), value: activeClass.curriculum?.semester?.name },
                        { label: t('generation'), value: activeClass.curriculum?.generation?.name },
                        { label: t('major'), value: activeClass.curriculum?.major_degree_level?.major?.name },
                        { label: t('study_shift'), value: activeClass.curriculum?.study_shift?.name, tag: true },
                        { label: 'Year Level', value: `Year ${activeClass.curriculum?.year_level}` }
                    ]" :key="info.label" class="space-y-1">
                        <a-typography-text class="!text-[9px] !text-slate-400 !block">{{ info.label }}</a-typography-text>
                        <div v-if="info.tag" class="px-3 py-1 rounded-lg bg-blue-500/10 text-blue-500 text-[10px] w-fit">
                            {{ info.value }}
                        </div>
                        <a-typography-text v-else class="!text-xs !text-slate-900 dark:!text-white !block" :class="{ 'text-primary': info.color === 'primary' }" :style="info.color === 'primary' ? { color: token.colorPrimary } : {}">
                            {{ info.value }}
                        </a-typography-text>
                    </div>
                </div>
            </div>

            <!-- Score Entry Table -->
                <div v-if="!activeClass" class="p-20 flex flex-col items-center justify-center space-y-4">
                    <div class="w-20 h-20 rounded-[1.5rem] bg-slate-50 dark:bg-white/5 flex items-center justify-center text-3xl text-slate-200">
                        <BookOutlined />
                    </div>
                    <a-typography-text class="!text-xs !text-slate-400 !m-0">{{ t('no_class_selected') }}</a-typography-text>
                </div>
                <div v-else>
                    <a-table 
                        :columns="columns" 
                        :data-source="students" 
                        :pagination="false"
                        :scroll="{ x: 800 }"
                    >
                        <template #bodyCell="{ column, record }">
                            <!-- Avatar Column -->
                            <template v-if="column.key === 'avatar'">
                                <AvatarTable 
                                    :avatar="record.avatar" 
                                    :name="record.full_name"
                                    :is-online="activeUserIds.has(record.user_id)"
                                    :last-seen-at="record.last_seen_at"
                                    :size="40"
                                    shape="circle"
                                />
                            </template>

                            <!-- Name Column -->
                            <template v-if="column.key === 'full_name'">
                                <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ record.full_name }}</a-typography-text>
                            </template>

                            <!-- Code Column -->
                            <template v-if="column.key === 'code'">
                                <a-typography-text class="!text-[10px] !text-slate-400 !block">{{ record.code }}</a-typography-text>
                            </template>

                            <template v-for="type in scoreTypes" :key="type.id">
                                <template v-if="column.key === `type_${type.id}`">
                                    <div class="flex justify-center">
                                        <a-input-number
                                            v-model:value="form.scores[record.id][type.id]"
                                            :max="type.max_score"
                                            :min="0"
                                            :placeholder="type.max_score.toString()"
                                            class="!w-24 !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !text-center !py-1"
                                        />
                                    </div>
                                </template>
                            </template>

                            <template v-if="column.key === 'total'">
                                <div class="flex justify-center">
                                    <a-typography-text class="!text-base !text-primary" :style="{ color: token.colorPrimary }">
                                        {{ calculateTotal(record.id) }}
                                    </a-typography-text>
                                </div>
                            </template>
                        </template>
                    </a-table>
                    
                    <div class="p-8 border-t dark:border-slate-800 flex justify-end bg-slate-50/50 dark:bg-white/5">
                          <Btn @click="submit" :disabled="form.processing"
                            gradient="primary"
                            class="!px-10 !py-6 !rounded-2xl !text-sm shadow-xl shadow-primary/30 disabled:opacity-50"
                            :icon-name="CheckCircleOutlined"
                            :text="t('update_all_scores_kh') || 'ធ្វើបច្ចុប្បន្នភាពពិន្ទុទាំងអស់ (Update All Scores)'"
                        />
                    </div>
                </div>
        </div>
    </AuthenticatedLayout>
</template>




