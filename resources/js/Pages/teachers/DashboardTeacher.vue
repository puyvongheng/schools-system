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
    <AuthenticatedLayout :header-title="$t('teacher_portal')">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader :title="$t('dashboard')" :sub-title="$t('teacher_dashboard_desc')">
                <template #extra>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <CalendarOutlined class="text-slate-400" />
                            <a-select 
                                v-model:value="selectedYear" 
                                placeholder="Academic Year"
                                class="min-w-[160px] !font-bold text-xs"
                                @change="() => { selectedSemester = null; handleFilterChange(); }"
                                :bordered="false"
                            >
                                <a-select-option v-for="y in options.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <FileTextOutlined class="text-slate-400" />
                            <a-select 
                                v-model:value="selectedSemester" 
                                placeholder="Semester"
                                class="min-w-[130px] !font-bold text-xs"
                                @change="handleFilterChange"
                                :bordered="false"
                            >
                                <a-select-option v-for="s in options.semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                    </div>
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Main Column -->
                <div class="lg:col-span-8 space-y-8">
                    <WelcomeSection :teacher="teacher" />

                    <!-- Teaching Schedule -->
                    <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                        <div class="p-8 border-b dark:border-slate-800 flex flex-wrap items-center justify-between gap-4 bg-slate-50/50 dark:bg-white/5">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-primary/10 text-primary"
                                    :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                    <CalendarOutlined />
                                </div>
                                <h3 class="text-base font-black text-slate-900 dark:text-white m-0">{{ $t('teaching_schedule') }}</h3>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px] font-black uppercase tracking-widest">
                                    {{ $t('current_day') }} {{ translateDay(todayStr) }}
                                </span>
                                <Btn 
                                    routeName="teachers.myTimetable"
                                    gradient="primary"
                                    class="!px-4 !py-1.5 !rounded-full !text-[10px] !font-black !uppercase !tracking-widest shadow-lg shadow-primary/30"
                                    :icon-name="CalendarOutlined"
                                    :text="$t('my_timetable')"
                                />
                            </div>
                        </div>

                        <div class="p-8">
                            <div v-if="schedules.length === 0" class="py-20 text-center opacity-30">
                                <a-empty :description="$t('no_teaching_schedule')" />
                            </div>
                            <div v-else class="grid grid-cols-1 gap-6">
                                <div v-for="(item, index) in schedules" :key="index" 
                                    class="group relative bg-white dark:bg-antdark rounded-3xl p-6 border dark:border-slate-800 transition-all duration-500 hover:translate-x-1"
                                    :class="item.time_slot?.session_day === todayStr ? 'border-l-4' : ''"
                                    :style="item.time_slot?.session_day === todayStr ? { borderLeftColor: token.colorPrimary } : {}"
                                    @mouseenter="hoveredIndex = index"
                                    @mouseleave="hoveredIndex = null">
                                    
                                    <div class="flex items-center justify-between mb-4">
                                        <h4 class="text-base font-black text-slate-900 dark:text-white m-0">{{ item.subject?.name }}</h4>
                                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-widest"
                                            :class="item.time_slot?.session_day === todayStr ? 'bg-emerald-500/10 text-emerald-500' : 'bg-blue-500/10 text-blue-500'">
                                            {{ translateDay(item.time_slot?.session_day) }}
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="flex items-center gap-6">
                                            <div class="flex items-center gap-2 text-[10px] font-bold text-slate-500 dark:text-slate-400">
                                                <ClockCircleOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                                {{ item.time_slot?.session_time_start }} - {{ item.time_slot?.session_time_end }}
                                            </div>
                                            <div class="flex items-center gap-2 text-[10px] font-bold text-slate-500 dark:text-slate-400">
                                                <EnvironmentOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                                {{ item.room?.name || 'N/A' }}
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-4">
                                            <div class="flex items-center gap-2 text-[10px] font-bold text-slate-500 dark:text-slate-400">
                                                <BookOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                                <span class="truncate">{{ item.major_degree_level?.major?.name }}</span>
                                            </div>
                                            <span v-if="item.semester" class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-white/5 text-[9px] font-black uppercase text-slate-500">
                                                {{ item.semester.name }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Quick Actions Overlay -->
                                    <div class="absolute inset-0 bg-antdark/80 backdrop-blur-sm flex items-center justify-center gap-3 p-4 rounded-3xl opacity-0 translate-y-2 group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-300 z-10">
                                        <Btn 
                                            routeName="teachers.students.score"
                                            gradient="primary"
                                            class="!px-4 !py-5 !rounded-xl !text-[10px] !font-black !uppercase !tracking-widest shadow-lg shadow-blue-500/30"
                                            :icon-name="FileTextOutlined"
                                            :text="$t('input_scores_action')"
                                        />
                                        <Btn 
                                            routeName="teachers.students.attendance"
                                            gradient="success"
                                            class="!px-4 !py-5 !rounded-xl !text-[10px] !font-black !uppercase !tracking-widest shadow-lg shadow-emerald-500/30"
                                            :icon-name="CalendarOutlined"
                                            :text="$t('attendance')"
                                        />
                                        <Btn 
                                            routeName="teachers.students"
                                            gradient="warning"
                                            class="!px-4 !py-5 !rounded-xl !text-[10px] !font-black !uppercase !tracking-widest shadow-lg shadow-amber-500/30"
                                            :icon-name="UserOutlined"
                                            :text="$t('student_list')"
                                        />
                                        <Btn 
                                            :href="getTimetablePdfUrl(item)"
                                            gradient="danger"
                                            class="!px-4 !py-5 !rounded-xl !text-[10px] !font-black !uppercase !tracking-widest shadow-lg shadow-red-500/30"
                                            :icon-name="FilePdfOutlined"
                                            text="PDF"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar Column -->
                <div class="lg:col-span-4 space-y-8">
                    <!-- Quick Links -->
                    <div class="space-y-4">
                        <ActionCard 
                            :title="$t('attendance') || 'វត្តមាន'"
                            :description="$t('manage_student_attendance_subtitle') || 'គ្រប់គ្រងវត្តមានសិស្ស'"
                            icon="CalendarOutlined"
                            bg-class="bg-blue-500"
                            href="/teacher-portal/students/attendance"
                            class="!rounded-[2rem] shadow-xl"
                        />
                        <ActionCard 
                            :title="$t('input_scores_action') || 'បញ្ចូលពិន្ទុ'"
                            :description="$t('student_grading_subtitle') || 'ការផ្ដល់ពិន្ទុជូនសិស្ស'"
                            icon="FileTextOutlined"
                            bg-class="bg-emerald-500"
                            href="/teacher-portal/students/score"
                            class="!rounded-[2rem] shadow-xl"
                        />
                        <ActionCard 
                            :title="$t('my_students') || 'សិស្សរបស់ខ្ញុំ'"
                            :description="$t('view_your_student_list') || 'មើលបញ្ជីឈ្មោះសិស្សរបស់អ្នក'"
                            icon="UserOutlined"
                            bg-class="bg-amber-500"
                            href="/teacher-portal/students"
                            class="!rounded-[2rem] shadow-xl"
                        />
                    </div>

                    <!-- Announcements -->
                    <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 space-y-8">
                        <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest m-0 flex items-center gap-2">
                            <BellOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            {{ $t('notifications') }}
                        </h3>
                        
                        <div v-if="announcements.length === 0" class="py-10 text-center opacity-30">
                            <a-empty />
                        </div>
                        <div v-else class="space-y-4">
                            <div v-for="item in announcements" :key="item.id" 
                                class="p-5 rounded-3xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 group cursor-pointer hover:border-primary/30 transition-all"
                                @click="showDetail(item)">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full" :class="item.type === 'global' ? 'bg-blue-500 shadow-lg shadow-blue-500/50' : 'bg-amber-500'"></div>
                                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ formatDate(item.publish_date) }}</span>
                                    </div>
                                    <ArrowRightOutlined class="text-slate-300 group-hover:text-primary transition-colors group-hover:translate-x-1" />
                                </div>
                                <div class="text-xs font-black text-slate-900 dark:text-white leading-relaxed line-clamp-2">{{ item.title }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Announcement Modal -->
            <a-modal v-model:open="detailVisible" :title="null" :footer="null" centered width="650px" class="premium-modal">
                <div v-if="selectedAnnouncement" class="py-6 space-y-8">
                    <img v-if="selectedAnnouncement.image" :src="`/storage/${selectedAnnouncement.image}`" class="w-full h-64 object-cover rounded-[2rem] shadow-xl" />
                    <div class="space-y-6">
                        <div class="flex items-center justify-between">
                            <a-tag :color="selectedAnnouncement.type === 'global' ? 'blue' : 'orange'">
                                {{ selectedAnnouncement.type === 'global' ? $t('general_news') : $t('internal_news') }}
                            </a-tag>
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1">
                                <ClockCircleOutlined /> {{ $t('published_at') }} {{ formatDate(selectedAnnouncement.publish_date) }}
                            </div>
                        </div>
                        <h2 class="text-2xl font-black text-slate-900 dark:text-white leading-tight m-0">{{ selectedAnnouncement.title }}</h2>
                        <div class="h-px bg-slate-100 dark:bg-slate-800"></div>
                        <div class="text-sm text-slate-600 dark:text-slate-400 leading-loose whitespace-pre-wrap">
                            {{ selectedAnnouncement.content }}
                        </div>
                    </div>
                </div>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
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






