<script setup>
import { reactive, watch, computed, onMounted, onUnmounted, ref } from 'vue'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'
dayjs.extend(relativeTime)
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    TeamOutlined,
    SearchOutlined,
    CalendarOutlined,
    SolutionOutlined,
    PhoneOutlined,
    MailOutlined,
    ManOutlined,
    WomanOutlined,
    BookOutlined,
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
    students: Object,
    classes: Array,
    activeClass: Object,
    academicYears: Array,
    semesters: Array,
    filters: Object
})

const filters = reactive({
    curriculum_id: props.filters.curriculum_id ? Number(props.filters.curriculum_id) : (props.classes[0]?.id || null),
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    search: props.filters.search || ''
})

const handleFilter = () => {
    router.get(route('teachers.students'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

const handleExport = (format) => {
    window.open(route('teachers.students.export', { ...filters, format }), '_blank')
}

watch(() => filters.curriculum_id, handleFilter)
watch(() => [filters.academic_year_id, filters.semester_id], () => {
    filters.curriculum_id = null
    handleFilter()
})

let searchTimeout = null
watch(() => filters.search, () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(handleFilter, 500)
})

const columns = [
    { title: '', key: 'avatar', width: 60, align: 'center', fixed: 'left' },
    { title: t('name') || 'Name', key: 'full_name', minWidth: 180, fixed: 'left' },
    { title: t('id_code'), dataIndex: 'code', key: 'code', width: 120 },
    { title: t('gender'), key: 'gender', align: 'center', width: 100 },
    { title: t('contact_info'), key: 'contact', minWidth: 250 }
]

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

    <AuthenticatedLayout :header-title="t('my_students') || 'My Students'">
            <PageHeader 
                :title="t('student_directory_kh') || 'បញ្ជីឈ្មោះនិស្សិត (Student Directory)'" 
                :sub-title="activeClass ? `${activeClass.major_degree_level?.major?.name} (Y${activeClass.year_level})` : ''"
            >
                <template #title>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center text-2xl shadow-lg shadow-primary/30"
                            :style="{ background: `linear-gradient(135deg, ${token.colorPrimary}, ${token.colorPrimaryActive})` }">
                            <TeamOutlined />
                        </div>
                        <a-typography-text class="!text-xl !text-slate-900 dark:!text-white">{{ t('my_students') }}</a-typography-text>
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
                        <div class="bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2 w-full md:w-80"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <a-input 
                                v-model:value="filters.search" 
                                :placeholder="t('search_students') || 'Search students...'"
                                allow-clear
                                :bordered="false"
                                class="text-xs"
                            >
                                <template #prefix><SearchOutlined class="text-primary" :style="{ color: token.colorPrimary }" /></template>
                            </a-input>
                        </div>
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

            <!-- Curriculum Selection Grid -->
            <div class="space-y-4">
                <div class="flex items-center gap-3 px-4">
                    <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
                    <a-typography-text class="!text-xs !text-slate-400 !m-0">{{ t('curriculum_list_kh') || 'បញ្ជីកម្មវិធីសិក្សា (Curriculum List)' }}</a-typography-text>
                </div>
                
                <div v-if="classes.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div v-for="c in classes" :key="c.id" 
                        @click="filters.curriculum_id = c.id"
                        class="group relative bg-white dark:bg-antdark rounded-[2rem] border-2 transition-all cursor-pointer overflow-hidden hover:shadow-2xl hover:-translate-y-1"
                        :class="filters.curriculum_id === c.id ? 'border-primary shadow-xl ring-4 ring-primary/5' : 'border-slate-100 dark:border-slate-800'"
                        :style="filters.curriculum_id === c.id ? { borderColor: token.colorPrimary } : {}">
                        
                        <div class="h-1 w-full bg-slate-100 dark:bg-slate-800 group-hover:bg-primary transition-colors"
                            :class="{ 'bg-primary': filters.curriculum_id === c.id }"
                            :style="filters.curriculum_id === c.id ? { background: token.colorPrimary } : {}"></div>
                        
                        <div class="p-6 space-y-4">
                            <div class="flex justify-between items-start">
                                <a-typography-text class="!text-[9px] !text-slate-400 !pe-2 !truncate !max-w-[150px] !block">{{ c.major_degree_level?.major?.name }}</a-typography-text>
                                <a-tag class="!px-2 !py-0.5 !rounded !bg-slate-100 dark:!bg-white/10 !text-[9px] !text-primary !border-none" :style="{ color: token.colorPrimary }">Y{{ c.year_level }}</a-tag>
                            </div>
                            
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !line-clamp-2 !m-0 group-hover:text-primary transition-colors !h-[2.8em] !block"
                                :style="filters.curriculum_id === c.id ? { color: token.colorPrimary } : {}">
                                {{ c.name || t('unnamed_curriculum') }}
                            </a-typography-text>
                            
                            <div class="pt-4 border-t dark:border-slate-800 flex justify-between items-center">
                                <div class="flex flex-col">
                                    <a-typography-text class="!text-[8px] !text-slate-400 !block">Semester</a-typography-text>
                                    <a-typography-text class="!text-[10px] !text-slate-600 dark:!text-slate-400 !block">{{ c.semester?.name }}</a-typography-text>
                                </div>
                                <div class="flex flex-col items-end">
                                    <a-typography-text class="!text-[8px] !text-slate-400 !block">Shift</a-typography-text>
                                    <a-typography-text class="!text-[10px] !text-slate-600 dark:!text-slate-400 !block">{{ c.study_shift?.name }}</a-typography-text>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="p-20 bg-white dark:bg-antdark rounded-[2.5rem] border dark:border-slate-800 flex flex-col items-center justify-center space-y-4">
                    <BookOutlined class="text-4xl text-slate-200" />
                    <a-typography-text class="!text-xs !text-slate-400 !m-0">{{ t('no_curriculums_found') }}</a-typography-text>
                </div>
            </div>

            <!-- Active Curriculum Summary -->
            <div v-if="activeClass" class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 relative overflow-hidden">
                <div class="absolute left-0 top-0 bottom-0 w-1.5" :style="{ background: token.colorPrimary }"></div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-8">
                    <div v-for="info in [
                        { label: t('academic_year'), value: activeClass.academic_year?.name, color: 'primary' },
                        { label: t('semester'), value: activeClass.semester?.name },
                        { label: t('generation'), value: activeClass.generation?.name },
                        { label: t('major'), value: activeClass.major_degree_level?.major?.name },
                        { label: t('study_shift'), value: activeClass.study_shift?.name, tag: true },
                        { label: 'Year Level', value: `Year ${activeClass.year_level}` }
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

            <!-- Student Directory Table -->
                <div v-if="!activeClass" class="p-20 flex flex-col items-center justify-center space-y-4">
                    <div class="w-20 h-20 rounded-[1.5rem] bg-slate-50 dark:bg-white/5 flex items-center justify-center text-3xl text-slate-200">
                        <TeamOutlined />
                    </div>
                    <a-typography-text class="!text-xs !text-slate-400 !m-0">{{ t('no_curriculum_selected') }}</a-typography-text>
                </div>
                <a-table 
                    v-else
                    :columns="columns" 
                    :data-source="students.data" 
                    :pagination="{ 
                        total: students.total, 
                        current: students.current_page, 
                        pageSize: students.per_page,
                        showSizeChanger: false,
                        class: 'premium-pagination'
                    }"
                    @change="(pag) => router.get(route('teachers.students'), { ...filters, page: pag.current }, { preserveState: true })"
                >
                     <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'avatar'">
                            <AvatarTable 
                                :avatar="record.user_information?.avatar" 
                                :name="record.user_information?.full_name"
                                :is-online="activeUserIds.has(record.user_information?.user_id)"
                                :last-seen-at="record.last_seen_at"
                                :size="40"
                                shape="circle"
                            />
                        </template>

                        <template v-else-if="column.key === 'full_name'">
                            <div class="flex flex-col gap-0.5">
                                <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ record.user_information?.full_name }}</a-typography-text>
                                <a-typography-text class="!text-[10px] !text-slate-400 !block">{{ record.user_information?.latin_full_name }}</a-typography-text>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'gender'">
                            <a-tag class="!px-4 !py-1 !rounded-full !text-[10px] !border-none !inline-flex !items-center !gap-2"
                                :color="record.user_information?.gender === 'female' ? 'pink' : 'blue'">
                                <WomanOutlined v-if="record.user_information?.gender === 'female'" />
                                <ManOutlined v-else />
                                {{ record.user_information?.gender === 'female' ? 'Female' : 'Male' }}
                            </a-tag>
                        </template>

                        <template v-else-if="column.key === 'contact'">
                            <div class="flex flex-col gap-2">
                                <div v-if="record.user_information?.phone" class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                    <PhoneOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                    <a-typography-text class="!text-xs">{{ record.user_information.phone }}</a-typography-text>
                                </div>
                                <div v-if="record.user_information?.email" class="flex items-center gap-2 text-[10px] text-slate-400">
                                    <MailOutlined />
                                    <a-typography-text class="!text-[10px]">{{ record.user_information.email }}</a-typography-text>
                                </div>
                            </div>
                        </template>
                    </template>
                </a-table>
    </AuthenticatedLayout>
</template>




