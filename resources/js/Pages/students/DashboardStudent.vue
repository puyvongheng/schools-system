<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { router, Link } from '@inertiajs/vue3'
import { Deferred } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import StudentWelcomeCard from './components/StudentWelcomeCard.vue'
import { theme } from 'ant-design-vue'
import dayjs from 'dayjs'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Object,
    options: Object,
    filters: Object
});

const selectedYearId = ref(props.filters.academic_year_id);
const selectedSemesterId = ref(props.filters.semester_id);

const availableYears = computed(() => {
    const years = props.options.history.map(h => ({
        id: h.academic_year_id,
        name: h.academic_year_name
    }));
    return Array.from(new Set(years.map(y => y.id)))
        .map(id => years.find(y => y.id === id));
});

const availableSemesters = computed(() => {
    if (!selectedYearId.value) return [];
    return props.options.history
        .filter(h => h.academic_year_id === selectedYearId.value)
        .map(h => ({
            id: h.semester_id,
            name: h.semester_name,
            year_level: h.year_level
        }));
});

const handleYearChange = (val) => {
    selectedYearId.value = val;
    selectedSemesterId.value = null;
};

const handleSemesterChange = (val) => {
    selectedSemesterId.value = val;
    const historyItem = props.options.history.find(h => 
        h.academic_year_id === selectedYearId.value && 
        h.semester_id === val
    );
    if (historyItem) {
        router.get(route('dashboard.students'), {
            academic_year_id: selectedYearId.value,
            semester_id: val,
            year_level: historyItem.year_level
        }, {
            preserveState: true,
            preserveScroll: true
        });
    }
};

const student = computed(() => props.data?.student)
const announcements = computed(() => props.data?.announcements || [])
const latestEnrollment = computed(() => props.data?.latestEnrollment)
const ranking = computed(() => props.data?.ranking)
const subjects = computed(() => props.data?.all_subjects || [])

const detailVisible = ref(false)
const selectedAnnouncement = ref(null)
const viewType = ref('list')
const showAllTimetable = ref(false)

const calendarValue = ref(dayjs())
const classDetailVisible = ref(false)
const selectedClass = ref(null)
const dayDetailVisible = ref(false)
const selectedDayClasses = ref([])
const selectedDayName = ref('')

const showClassDetail = (item) => {
    selectedClass.value = item;
    classDetailVisible.value = true;
};

const showDayDetail = (current) => {
    const list = getListData(current);
    if (list.length === 0) return;
    
    selectedDayName.value = current.format('dddd, DD MMM YYYY');
    selectedDayClasses.value = list.map(i => i.originalItem);
    dayDetailVisible.value = true;
};

const getListData = (current) => {
    const dayName = current.format('ddd');
    const list = props.data?.timetables || [];
    return list
        .filter(item => item.time_slot?.session_day === dayName)
        .map(item => ({
            type: 'processing',
            content: `${item.subject?.name} (${item.time_slot?.session_time_start})`,
            originalItem: item
        }));
};

const showDetail = (item) => {
    selectedAnnouncement.value = item
    detailVisible.value = true
}

const formatDate = (date) => {
    if (!date) return { text: 'N/A', color: 'default' };
    const now = dayjs();
    const pubDate = dayjs(date);
    if (pubDate.isSame(now, 'day')) return { text: t('today'), color: 'error' };
    return { text: pubDate.format('DD MMM YYYY'), color: 'default' };
}

const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const todayStr = days[new Date().getDay()];
const tomorrowStr = days[(new Date().getDay() + 1) % 7];

const sortedTimetables = computed(() => {
    const list = props.data?.timetables ? [...props.data.timetables] : [];
    const sorted = list.sort((a, b) => {
        const getPriority = (day) => {
            if (day === todayStr) return 0;
            if (day === tomorrowStr) return 1;
            return 2;
        };
        const pA = getPriority(a.time_slot?.session_day);
        const pB = getPriority(b.time_slot?.session_day);
        if (pA !== pB) return pA - pB;
        return (a.time_slot?.session_time_start || '').localeCompare(b.time_slot?.session_time_start || '');
    });

    if (!showAllTimetable.value) {
        return sorted.filter(item => {
            const d = item.time_slot?.session_day;
            return d === todayStr || d === tomorrowStr;
        });
    }
    return sorted;
});

const translateDay = (dayEn) => {
    if (!dayEn) return '';
    const lowerDay = dayEn.toLowerCase();
    return t(lowerDay);
};
</script>

<template>

            <PageHeader :title="$t('dashboard')" >
                <template #extra>
                  <a-select 
                    style="width: 180px;"
                                 v-model:value="selectedYearId" 
                                placeholder="Academic Year"
                                @change="handleYearChange"
                            >
                                <a-select-option v-for="y in availableYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                       

                            <a-select 
                            style="width: 140px;"
                                v-model:value="selectedSemesterId" 
                                placeholder="Semester"
                                :disabled="!selectedYearId"
                                @change="handleSemesterChange"
                            >
                                <a-select-option v-for="s in availableSemesters" :key="s.id" :value="s.id">
                                    {{ s.name }} 
                                </a-select-option>
                            </a-select>
                  
                </template>
            </PageHeader>


            <Deferred data="data">
                <template #fallback>
                    <div class="mt-4">
                        <a-skeleton active :paragraph="{ rows: 15 }" />
                    </div>
                </template>
                <div>

                 
            <div v-for="(enr, index) in $props.data.enrollmentsData" :key="enr.enrollment.id" class="mb-12 border-b pb-8 last:border-0 last:mb-0 last:pb-0">
                <div class="mb-6">
                    <a-typography-title :level="4" class="!m-0">
                        <span class="text-blue-600 dark:text-blue-400">
                            {{ enr.enrollment.curriculum?.majorDegreeLevel?.major?.name || 'Unknown Major' }}
                        </span>
                        <span class="text-gray-500 text-sm ml-2 font-normal">
                            (Year {{ enr.enrollment.curriculum?.year_level }} - {{ enr.enrollment.curriculum?.studyShift?.name }})
                        </span>
                    </a-typography-title>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <!-- Left Column -->
                    <div class="lg:col-span-8 space-y-8">
                        <StudentWelcomeCard 
                            :student="student" 
                            :latestEnrollment="enr.enrollment"
                            :ranking="enr.ranking"
                            :options="options"
                        />
                    </div>

                    <!-- Right Column -->
                    <div class="lg:col-span-4 space-y-8">
                        <!-- Academic Results -->
                        <div class="dark:bg-antdark border-0 dark:border dark:border-slate-800">
                            
                            <div class="mb-4">
                                <a-typography-title :level="5" class="!m-0 mb-3">មុខវិជ្ជា រៀន</a-typography-title>
                                <a-alert 
                                    v-if="enr.hide_scores" 
                                    type="info" 
                                    show-icon 
                                    class="!rounded-lg !text-[11px]"
                                >
                                    <template #message>
                                        ចំណាំ៖ លោកអ្នកអាចមើលពិន្ទុបាន លុះត្រាតែពិន្ទុចេញគ្រប់មុខវិជ្ជា និងបានវាយតម្លៃគ្រូរួចរាល់។
                                    </template>
                                </a-alert>
                            </div>
                            
                            <div v-if="!enr.all_subjects || enr.all_subjects.length === 0" class="py-16 text-center opacity-30">
                                <a-empty />
                            </div>
                            
                            <div class="space-y-3">
                                <div v-for="sub in enr.all_subjects" :key="sub.id" 
                                    class="flex items-center gap-4 p-4 border-0 transition-all cursor-default">
                                    <div class="w-14 h-14 shrink-0 relative flex items-center justify-center">
                                        <a-progress 
                                            type="circle" 
                                            :percent="sub.score !== null ? sub.score : (sub.has_score ? 100 : 0)" 
                                            :size="50"
                                            :stroke-color="sub.score !== null ? (sub.color === 'success' ? '#10b981' : (sub.color === 'error' ? '#ef4444' : '#3b82f6')) : (sub.has_score ? '#10b981' : '#cbd5e1')"
                                            :format="() => sub.score !== null ? `${sub.score}%` : (sub.has_score ? 'មានពិន្ទុ' : 'Pending')"
                                        />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <a-typography-text strong class="!text-[11px] !text-slate-800 dark:!text-slate-200 !line-clamp-1 !leading-tight">{{ sub.name }}</a-typography-text>
                                        <div class="flex items-center gap-2 mt-1.5">
                                            <a-tag v-if="sub.grade" class="m-0 !px-2 !py-0 !rounded-md !text-[9px] !border-none font-black"
                                                :color="sub.color === 'success' ? 'success' : (sub.color === 'error' ? 'error' : 'default')">
                                                {{ sub.grade }}
                                            </a-tag>
                                            <template v-if="sub.score !== null">
                                                <a-typography-text type="secondary" class="!text-[9px] !font-medium">{{ sub.score }}%</a-typography-text>
                                            </template>
                                            <template v-else>
                                                <a-tag :color="sub.has_score ? 'success' : 'default'" class="m-0 !px-2 !py-0 !rounded-md !text-[9px] !border-none font-medium">
                                                    {{ sub.has_score ? 'មានពិន្ទុ' : 'Pending' }}
                                                </a-tag>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <template v-if="enr.show_evaluation_button">
                                <div v-if="enr.disable_evaluation_button" class="mt-4">
                                    <a-alert 
                                        type="warning" 
                                        show-icon 
                                        class="!rounded-lg !text-[11px] mb-3"
                                    >
                                        <template #message>
                                            សូមរងចាំពិន្ទុគ្រូគ្រប់មុខទើបអាចវាយតម្លៃបាន បើសិនជាគ្រូណាដែលឲ្យពិន្ទុយឺតអ្នកអាចដាក់ពិន្ទុឲ្យគាត់ទាបបាន។
                                        </template>
                                    </a-alert>
                                    <Btn block disabled>
                                        ទៅកាន់ទំព័រវាយតម្លៃ
                                    </Btn>
                                </div>
                                <Link v-else :href="`/evaluation/f/${enr.evaluation_slug}`">
                                    <Btn block >
                                        ទៅកាន់ទំព័រវាយតម្លៃ
                                    </Btn>
                                </Link>
                            </template>
                            <template v-else-if="enr.no_evaluation_form">
                                <div class="mt-4">
                                    <a-alert 
                                        type="info" 
                                        show-icon 
                                        class="!rounded-lg !text-[11px] mb-3"
                                    >
                                        <template #message>
                                            សូមរងចាំទម្រង់វាយតម្លៃគ្រូបង្រៀនពីសាលាជាមុនសិន ទើបលោកអ្នកអាចមើលពិន្ទុបាន។
                                        </template>
                                    </a-alert>
                                </div>
                            </template>

                        </div>

                    </div>

                </div>
            </div>

            <div v-if="!$props.data.enrollmentsData || $props.data.enrollmentsData.length === 0" class="py-12 text-center">
                <a-empty description="No enrollments found for this semester." />
            </div>

            </div>


            <br>

           <br>
         
            </Deferred>

</template>

