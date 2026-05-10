<script setup>
import { useI18n } from 'vue-i18n'
import { Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import ActionCard from '@/Pages/components/ActionCard.vue'
import { theme } from 'ant-design-vue'
import { 
    TeamOutlined, 
    BookOutlined,
    SolutionOutlined,
    FileSearchOutlined,
    ScheduleOutlined,
    AppstoreOutlined,
    LayoutOutlined,
    CalendarOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    teacher: Object,
    classes: Array
})
</script>

<template>
    <AuthenticatedLayout :header-title="t('teacher_portal') || 'Teacher Portal'">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader 
                :title="t('teacher_dashboard_kh') || 'ផ្ទាំងគ្រប់គ្រងគ្រូបង្រៀន (Teacher Dashboard)'" 
                :sub-title="t('manage_your_classes_and_students') || 'Manage your classes and students effectively'"
            >
                <template #title>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center text-2xl shadow-lg shadow-primary/30"
                            :style="{ background: `linear-gradient(135deg, ${token.colorPrimary}, ${token.colorPrimaryActive})` }">
                            <SolutionOutlined />
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <h2 class="text-xl font-black text-slate-900 dark:text-white m-0 leading-tight">{{ t('welcome_teacher') || 'Welcome, Teacher' }}</h2>
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                                {{ teacher.user_information?.full_name }} • {{ teacher.code }}
                            </span>
                        </div>
                    </div>
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
                <!-- Main Content Area -->
                <div class="xl:col-span-8 space-y-8">
                    <!-- Hero Welcome Card -->
                    <div class="relative overflow-hidden rounded-[3rem] bg-gradient-to-br from-slate-900 to-slate-800 p-8 md:p-12 shadow-2xl group">
                        <div class="relative z-10 space-y-8 max-w-2xl">
                            <div class="space-y-4">
                                <h1 class="text-4xl md:text-5xl font-black text-white leading-tight">
                                    {{ t('teacher_portal_welcome') || 'Teacher Management Portal' }}
                                </h1>
                                <p class="text-lg font-medium text-slate-400 leading-relaxed">
                                    {{ t('teacher_portal_desc') || 'Access your student lists, record scores, and track attendance for all your assigned subjects.' }}
                                </p>
                            </div>
                            
                            <div class="flex items-center gap-4 p-6 rounded-[2rem] bg-white/5 border border-white/10 backdrop-blur-xl w-fit">
                                <div class="w-14 h-14 rounded-2xl bg-primary/20 text-primary flex items-center justify-center text-2xl"
                                    :style="{ color: token.colorPrimary }">
                                    <AppstoreOutlined />
                                </div>
                                <div>
                                    <span class="text-3xl font-black text-white leading-none">{{ classes.length }}</span>
                                    <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest block mt-1">{{ t('total_classes') || 'Total Classes' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Abstract background elements -->
                        <div class="absolute -right-20 -bottom-20 w-96 h-96 bg-primary/20 rounded-full blur-[100px] transition-all group-hover:scale-110"
                            :style="{ background: token.colorPrimary + '20' }"></div>
                        <AppstoreOutlined class="absolute -right-8 -bottom-8 text-[20rem] text-white/5 rotate-[-15deg] transition-transform group-hover:rotate-0 duration-700" />
                    </div>

                    <!-- Quick Actions Grid -->
                    <div class="space-y-6">
                        <div class="flex items-center gap-3 px-4">
                            <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
                            <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] m-0">{{ t('quick_management') || 'Quick Management' }}</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <ActionCard 
                                :title="t('my_students') || 'My Students'"
                                :description="t('view_student_list_desc') || 'View roster for your classes.'"
                                icon="TeamOutlined"
                                color="#3b82f6"
                                href="/teacher-portal/students"
                                class="!rounded-[2.5rem] shadow-xl hover:-translate-y-1 transition-all"
                            />
                            <ActionCard 
                                :title="t('student_scores') || 'Student Scores'"
                                :description="t('manage_scores_desc') || 'Enter and review student grades.'"
                                icon="BookOutlined"
                                color="#10b981"
                                href="/teacher-portal/students/score"
                                class="!rounded-[2.5rem] shadow-xl hover:-translate-y-1 transition-all"
                            />
                            <ActionCard 
                                :title="t('student_attendance') || 'Student Attendance'"
                                :description="t('track_attendance_desc') || 'Record daily student attendance.'"
                                icon="FileSearchOutlined"
                                color="#f59e0b"
                                href="/teacher-portal/students/attendance"
                                class="!rounded-[2.5rem] shadow-xl hover:-translate-y-1 transition-all"
                            />
                        </div>
                    </div>
                </div>

                <!-- Sidebar Area -->
                <div class="xl:col-span-4 space-y-8">
                    <div class="bg-white dark:bg-antdark rounded-[3rem] p-8 shadow-xl border dark:border-slate-800 space-y-8">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-black text-slate-900 dark:text-white m-0 flex items-center gap-2">
                                <ScheduleOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                {{ t('my_classes') || 'My Assigned Classes' }}
                            </h3>
                            <span class="px-3 py-1 rounded-lg bg-slate-100 dark:bg-white/10 text-[10px] font-black text-slate-400">
                                {{ classes.length }}
                            </span>
                        </div>

                        <div class="space-y-4">
                            <div v-for="item in classes" :key="item.id" 
                                class="group p-5 rounded-[2rem] bg-slate-50/50 dark:bg-white/5 border dark:border-slate-800 hover:border-primary/30 transition-all">
                                <div class="flex items-start justify-between gap-4 mb-4">
                                    <span class="px-3 py-1 rounded-lg bg-primary/10 text-primary text-[9px] font-black uppercase tracking-widest"
                                        :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                        {{ item.curriculum?.major_degree_level?.major?.name }}
                                    </span>
                                    <div class="flex items-center gap-1 text-[9px] font-black text-slate-400 uppercase tracking-tighter">
                                        <CalendarOutlined class="text-[10px]" />
                                        {{ item.curriculum?.academic_year?.name }}
                                    </div>
                                </div>
                                <h4 class="text-sm font-black text-slate-900 dark:text-white m-0 group-hover:text-primary transition-colors leading-tight"
                                    :style="{ '--hover-color': token.colorPrimary }">
                                    {{ item.subject?.name }}
                                </h4>
                                <div class="mt-4 pt-4 border-t dark:border-slate-800 flex items-center justify-between">
                                    <div class="flex items-center gap-2 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                                        <LayoutOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                        {{ item.curriculum?.semester?.name }}
                                    </div>
                                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                                        Year {{ item.curriculum?.year_level }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.ant-card) {
    @apply !bg-transparent !border-none;
}
</style>






