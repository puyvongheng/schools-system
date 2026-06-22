<script setup>
import { computed, ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { theme } from 'ant-design-vue'
import {
    CalendarOutlined,
    UserOutlined,
    RightOutlined,
    ClockCircleOutlined,
    EnvironmentOutlined,
    BookOutlined,
    FileTextOutlined,
    BellOutlined,
    FilePdfOutlined,
    ArrowRightOutlined
} from '@ant-design/icons-vue'
import WelcomeSection from './components/WelcomeSection.vue'
import ActionCard from '@/Pages/components/ActionCard.vue'
import dayjs from 'dayjs'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Object,
    options: Object,
    filters: Object
})

const selectedYear = ref(props.filters.academic_year_id)
const selectedSemester = ref(props.filters.semester_id)

const handleFilterChange = () => {
    router.get(route('dashboard.teachers'), {
        academic_year_id: selectedYear.value,
        semester_id: selectedSemester.value
    }, {
        preserveState: true,
        preserveScroll: true
    })
}

const teacher = computed(() => props.data.teacher)
const schedules = computed(() => props.data.schedules || [])
const announcements = computed(() => props.data.announcements || [])

const detailVisible = ref(false)
const selectedAnnouncement = ref(null)

const showDetail = (item) => {
    selectedAnnouncement.value = item
    detailVisible.value = true
}

const formatDate = (date) => {
    if (!date) return t('not_set')
    return dayjs(date).format('DD MMM YYYY')
}

const translateDay = (dayEn) => {
    const lowerDay = dayEn.toLowerCase();
    return t(lowerDay);
}

const todayStr = dayjs().format('ddd')

const getTimetablePdfUrl = (item) => {
    const params = new URLSearchParams({
        major_degree_level_id: item.major_degree_level_id,
        academic_years_id: item.academic_year_id,
        generation_id: item.generation_id,
        shift_id: item.shift_id,
        year_level: item.year_level,
        semester_id: item.semester_id
    })
    return `/timetables/pdf?${params.toString()}`
}

const hoveredIndex = ref(null)
</script>

<template>
            <PageHeader :title="$t('dashboard')" >
                <template #extra>
                      
                            <a-select 
                                 v-model:value="selectedYear" 
                                placeholder="Academic Year"
                                class="min-w-[160px] "
                                @change="() => { selectedSemester = null; handleFilterChange(); }"
                            >
                                <a-select-option v-for="y in options.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                       

                      <a-select 
                                 v-model:value="selectedSemester" 
                                placeholder="Semester"
                                class="min-w-[130px]"
                                @change="handleFilterChange"
                            >
                                <a-select-option v-for="s in options.semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-8 space-y-8">
                    <WelcomeSection :teacher="teacher" />
                    
                    <!-- Management Evaluation Banner -->
                    <div v-if="$props.data.isManagement && $props.data.managementEvaluationForm" class="bg-gradient-to-r from-blue-500 to-indigo-600 rounded-[2rem] p-6 shadow-xl text-white">
                        <div class="flex items-center justify-between gap-4 flex-wrap">
                            <div>
                                <h3 class="text-xl font-bold mb-1">{{ $t('management_evaluation') || 'ការវាយតម្លៃដោយថ្នាក់ដឹកនាំ' }}</h3>
                                <p class="text-blue-100 text-sm m-0">
                                    {{ $t('management_eval_desc') || 'សូមចូលរួមវាយតម្លៃសាស្ត្រាចារ្យក្នុងមហាវិទ្យាល័យរបស់អ្នក' }}
                                </p>
                            </div>
                            <div>
                                <Link :href="`/evaluation/f/${$props.data.managementEvaluationForm.slug}`">
                                    <a-button type="primary" size="large" class="!bg-white !text-indigo-600 hover:!bg-indigo-50 border-0 font-bold px-8 shadow-md">
                                        {{ $props.data.needsEvaluation ? 'វាយតម្លៃឥឡូវនេះ' : 'មើលលទ្ធផល' }}
                                    </a-button>
                                </Link>
                            </div>
                        </div>
                    </div>


                    <!-- Teaching Schedule -->
                    <div class="bg-white hidden dark:bg-antdark rounded-[2.8rem] shadow-2xl border-0 dark:border dark:border-slate-800 overflow-hidden transition-all duration-500 hover:shadow-primary/5">
                        <div class="p-8 md:p-10 border-b dark:border-slate-800 flex flex-wrap items-center justify-between gap-6 bg-slate-50/30 dark:bg-white/2">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-primary/10 text-primary shadow-inner"
                                    :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                    <CalendarOutlined class="text-xl" />
                                </div>
                                <div>
                                    <h3 class="!text-xl font-black !text-slate-900 dark:!text-white !m-0 tracking-tight">
                                        {{ $t('teaching_schedule') }}
                                    </h3>
                                    <p class="m-0 text-slate-400 text-xs font-medium">Your assigned classes and teaching slots</p>
                                </div>
                            </div>
                             <div class="flex items-center gap-4">
                                <a-tag color="success" class="!px-4 !py-1 !rounded-xl !border-none font-black text-[10px] shadow-sm uppercase tracking-wider">
                                    {{ $t('current_day') }}: {{ translateDay(todayStr) }}
                                </a-tag>
                                <Btn 
                                     routeName="teachers.myTimetable"
                                    gradient="primary"
                                    class="!px-6 !py-2.5 !rounded-2xl !text-[11px] shadow-xl shadow-primary/20 hover:scale-105 transition-transform"
                                    :icon-name="CalendarOutlined"
                                    :text="$t('my_timetable')"
                                />
                            </div>
                        </div>

                        <div class="p-8 md:p-10">
                            <div v-if="schedules.length === 0" class="py-24 text-center">
                                <a-empty :description="$t('no_teaching_schedule')" />
                            </div>
                            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div v-for="(item, index) in schedules" :key="index" 
                                    class="group relative bg-white dark:bg-antdark rounded-[2.5rem] p-8 border-2 transition-all duration-500 overflow-hidden"
                                    :class="item.time_slot?.session_day === todayStr 
                                        ? 'border-primary/20 bg-primary/2 shadow-2xl shadow-primary/10' 
                                        : 'border-slate-100 dark:border-white/5 bg-slate-50 dark:bg-white/2 hover:border-slate-200'"
                                    @mouseenter="hoveredIndex = index"
                                    @mouseleave="hoveredIndex = null">
                                    
                                    <div class="flex items-start justify-between mb-6">
                                        <div class="space-y-1">
                                            <a-tag :color="item.time_slot?.session_day === todayStr ? 'success' : 'processing'" class="m-0 rounded-lg !px-3 !py-0.5 !border-none font-black text-[9px] uppercase tracking-widest mb-3">
                                                {{ translateDay(item.time_slot?.session_day) }}
                                            </a-tag>
                                            <h4 class="text-base font-black text-slate-900 dark:text-white leading-tight m-0">{{ item.subject?.name }}</h4>
                                        </div>
                                        <div class="w-12 h-12 rounded-2xl bg-white dark:bg-slate-800 flex items-center justify-center shadow-sm group-hover:shadow-md transition-all">
                                            <BookOutlined class="text-xl text-slate-400 group-hover:text-primary transition-colors" />
                                        </div>
                                    </div>

                                    <div class="space-y-4 pt-6 border-t border-slate-200/50 dark:border-white/5">
                                        <div class="grid grid-cols-2 gap-4">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-7 h-7 rounded-lg bg-indigo-500/10 text-indigo-500 flex items-center justify-center text-xs shadow-inner">
                                                    <ClockCircleOutlined />
                                                </div>
                                                <span class="text-[11px] font-bold text-slate-500">{{ item.time_slot?.session_time_start }} - {{ item.time_slot?.session_time_end }}</span>
                                            </div>
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xs shadow-inner">
                                                    <EnvironmentOutlined />
                                                </div>
                                                <span class="text-[11px] font-bold text-slate-500">{{ item.room?.name || 'N/A' }}</span>
                                            </div>
                                        </div>
                                        
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-500 flex items-center justify-center text-xs shadow-inner">
                                                <UserOutlined />
                                            </div>
                                            <span class="text-[11px] font-bold text-slate-400 truncate">{{ item.major_degree_level?.major?.name }}</span>
                                            <a-tag v-if="item.semester" class="m-0 !px-2 !py-0 !rounded-md !bg-slate-200/50 dark:!bg-white/10 !text-[9px] !text-slate-500 !border-none font-black uppercase ml-auto">
                                                {{ item.semester.name }}
                                            </a-tag>
                                        </div>
                                    </div>

                                    <!-- Modern Quick Actions Overlay -->
                                    <div class="absolute inset-0 bg-slate-900/90 backdrop-blur-md flex flex-col items-center justify-center gap-4 p-8 rounded-[2.5rem] opacity-0 translate-y-8 group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-500 z-20">
                                        <div class="grid grid-cols-2 gap-3 w-full">
                                             <Btn 
                                                routeName="teachers.students.score"
                                                gradient="primary"
                                                class="!w-full !py-6 !rounded-2xl !text-[10px] shadow-2xl shadow-blue-500/40 font-black uppercase tracking-widest"
                                                :icon-name="FileTextOutlined"
                                                :text="$t('input_scores_action') || 'Scores'"
                                            />

                                             <Btn 
                                                routeName="teachers.students"
                                                gradient="warning"
                                                class="!w-full !py-6 !rounded-2xl !text-[10px] shadow-2xl shadow-amber-500/40 font-black uppercase tracking-widest"
                                                :icon-name="UserOutlined"
                                                :text="$t('student_list') || 'Students'"
                                            />
                                             <Btn 
                                                :href="getTimetablePdfUrl(item)"
                                                gradient="danger"
                                                class="!w-full !py-6 !rounded-2xl !text-[10px] shadow-2xl shadow-red-500/40 font-black uppercase tracking-widest"
                                                :icon-name="FilePdfOutlined"
                                                text="PDF REPORT"
                                            />
                                        </div>
                                        <a-button type="link" class="!text-white/40 !text-[9px] !font-bold !uppercase !tracking-widest hover:!text-white transition-colors">
                                            Close Overlay
                                        </a-button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>



                </div>

                <!-- Sidebar Column -->
                <div class="lg:col-span-4 space-y-8">





                              <!-- Performance Evaluation Analytics -->
              

  <a-typography-title :level="4" style="margin:0">
                                    {{ $t('performance_evaluation') }}
                                </a-typography-title>

                        <!-- <template #extra>
                            <div style="text-align:right">
                                <div class="text-uppercase text-secondary">
                                    Selected Period Avg
                                </div>

                                <a-typography-title :level="3" style="margin:0;color:#1677ff">
                                    {{ props.data.evaluationStats?.current_avg || 0 }}/5
                                </a-typography-title>
                            </div>
                        </template> -->

                        <a-empty v-if="!props.data.evaluationStats?.history?.length"
                            description="No evaluation history available yet." />

                        <a-row v-else :gutter="[16, 16]">
                            <a-col v-for="(hist, index) in props.data.evaluationStats.history" :key="index" :xs="24"
                             >
                              
                                <a-card hoverable size="small">
                                    <div class="flex justify-between">
                                        <div>
                                            <a-typography-text type="secondary">
                                                {{ hist.academic_year }}
                                            </a-typography-text>

                                            <br>

                                            <a-typography-text strong>
                                                Semester {{ hist.semester }}
                                            </a-typography-text>
                                        </div>

                                        <a-statistic :value="hist.avg_score" :precision="2" />
                                    </div>

                                    <a-progress :percent="(hist.avg_score / 5) * 100" :show-info="false"
                                        status="active" />

                                    <div style="
                        display:flex;
                        justify-content:space-between;
                        align-items:center;
                    ">
                                        <a-typography-text type="secondary">
                                            {{ hist.responses }} Responses
                                        </a-typography-text>

                                        <Link :href="route(
                                            'dashboard.teachers.evaluation',
                                            {
                                                academic_year_id:
                                                    hist.academic_year_id,
                                                semester_id:
                                                    hist.semester_id
                                            }
                                        )">
                                            <a-button type="link">
                                                {{ $t('view_details') }}
                                            </a-button>
                                        </Link>
                                    </div>
                                </a-card>
                            </a-col>
                        </a-row>






                    <!-- Quick Links -->
                    <!-- <div class="space-y-4">

                        <ActionCard 
                            :title="$t('input_scores_action') || 'បញ្ចូលពិន្ទុ'"
                            :description="$t('student_grading_subtitle') || 'Grading & Scores'"
                            icon="FileTextOutlined"
                            href="/teacher-portal/students/score"
                        />
                        <ActionCard 
                            :title="$t('my_students') || 'សិស្សរបស់ខ្ញុំ'"
                            :description="$t('view_your_student_list') || 'Student Directory'"
                            icon="UserOutlined"
                            href="/teacher-portal/students"
                        />
                    </div> -->

               
                </div>
            </div>

            <!-- Announcement Modal -->
        
</template>



