<script setup>
import { ref, reactive, computed, watch, h } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import { message, theme } from 'ant-design-vue'
import dayjs from 'dayjs'
import {
    SearchOutlined,
    SaveOutlined,
    FileTextOutlined,
    UserOutlined,
    FileZipOutlined,
} from '@ant-design/icons-vue'

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    students: Array,
    dropdowns: { type: Object, default: () => ({}) },
    teacherAttendances: Array,
    sessionProgress: Object,
    filters: Object,
    activities: { type: Array, default: () => [] }
})



const localAttendance = ref([])
const isLoading = ref(false)
const isSaving = ref(false)
const activityVisible = ref(false)

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : props.dropdowns?.academicYears?.[0]?.id,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
    subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : null,
    shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
    year_level: props.filters.year_level !== undefined ? String(props.filters.year_level) : '',
    month: props.filters.month || dayjs().format('YYYY-MM'),
    search: props.filters.search ?? '',
    session: props.filters.session ? Number(props.filters.session) : null,
})

// ── Filter select options (antdv `options` prop format) ──────────────────
const academicYearOptions = computed(() =>
    props.dropdowns?.academicYears?.map(y => ({ value: y.id, label: y.name })) ?? []
)
const semesterOptions = computed(() =>
    props.dropdowns?.semesters?.map(s => ({ value: s.id, label: s.name })) ?? []
)
const generationOptions = computed(() =>
    props.dropdowns?.generations?.map(g => ({ value: g.id, label: g.generations })) ?? []
)
const majorOptions = computed(() =>
    props.dropdowns?.majors?.map(m => ({ value: m.id, label: m.name })) ?? []
)
const subjectOptions = computed(() =>
    props.dropdowns?.subjects?.map(s => ({ value: s.id, label: s.name })) ?? []
)
const shiftOptions = computed(() =>
    props.dropdowns?.shifts?.map(sh => ({ value: sh.id, label: sh.name })) ?? []
)
const yearLevelOptions = computed(() =>
    [1, 2, 3, 4].map(n => ({ value: String(n), label: String(n) }))
)

const allFiltersSelected = computed(() => {
    return !!filters.academic_year_id && 
           !!filters.semester_id && 
           !!filters.generation_id && 
           !!filters.major_degree_level_id && 
           !!filters.subject_id && 
           !!filters.shift_id && 
           !!filters.year_level;
})

const maxSessions = computed(() => props.sessionProgress?.total || 4)

const initLocalData = () => {
    localAttendance.value = props.students.map(s => {
        const enrollment = s.enrollments?.[0] || null
        const days = {}
        s.attendances?.forEach(att => {
            const dateStr = dayjs(att.attendance_date).format('YYYY-MM-DD')
            if (!days[dateStr]) days[dateStr] = {}
            days[dateStr][att.session || 1] = {
                status: att.status,
                remarks: att.remarks
            }
        })
        return {
            student_id: s.id,
            student_enrollment_id: enrollment?.id,
            code: s.code,
            khmer_name: s.user_information?.full_name_kh || `${s.user_information?.last_name} ${s.user_information?.first_name}`,
            latin_name: s.user_information?.full_latin_name || `${s.user_information?.latin_last_name} ${s.user_information?.latin_first_name}`,
            avatar: s.user_information?.avatar,
            gender: s.user_information?.gender,
            dob: s.user_information?.dob,
            days: days
        }
    })
}

watch(() => props.students, initLocalData, { immediate: true, deep: true })

const highlightSearch = (text) => {
    if (!filters.search) return text
    const search = filters.search.toString().toLowerCase()
    const content = text.toString()
    const parts = content.split(new RegExp(`(${search})`, 'gi'))
    return parts.map((part, i) =>
        part.toLowerCase() === search
            ? h('mark', { key: i, style: { backgroundColor: '#ffc069', padding: '0' } }, part)
            : part
    )
}

const columns = computed(() => {
    const cols = [
        { title: '#', key: 'rowNo', align: 'center', fixed: 'left' },
        { title: t('avatar'), key: 'avatar', align: 'center',},
        {
            title: t('code'),
            dataIndex: 'code',
            key: 'code',
                        fixed: 'left',


            customFilterDropdown: true
        },
        {
            title: t('student_name'),
            key: 'name',
            width: 200,
            customFilterDropdown: true
        },
        {
            title: t('gender'),
            key: 'gender',
            width: 80,
            align: 'center'
        },
        {
            title: t('dob'),
            key: 'dob',
            width: 100,
            align: 'center'
        },
    ]

    const dayCols = []
    const startOfMonth = dayjs(filters.month, 'YYYY-MM').startOf('month')
    const daysInMonth = startOfMonth.daysInMonth()

    for (let i = 1; i <= daysInMonth; i++) {
        const dateObj = startOfMonth.date(i)
        const dateStr = dateObj.format('YYYY-MM-DD')
        const isWeekend = dateObj.day() === 0 || dateObj.day() === 6
        
        // Check if teacher was present for this day and current session
        const teacherRec = props.teacherAttendances?.find(ta => 
            dayjs(ta.attendance_date).isSame(dateObj, 'day')
        )

        dayCols.push({
            title: () => h('div', { 
                class: [
                    'flex flex-col items-center py-1 transition-all',
                    teacherRec ? 'bg-green-50 text-green-700' : ''
                ]
            }, [
                h('span', { class: 'font-bold' }, dateObj.format('D')),
                teacherRec 
                    ? h('div', { class: 'w-2 h-2 rounded-full bg-green-500 mt-1 shadow-sm', title: 'Teacher Present: ' + teacherRec.lesson_content }) 
                    : h('div', { class: 'w-2 h-2 rounded-full bg-gray-300 mt-1', title: 'No Teacher Record' })
            ]),
            key: dateStr,
            width: 50,
            align: 'center',
            className: teacherRec ? 'active-column' : (isWeekend ? 'bg-gray-50' : ''),
        })
    }


    cols.push({
        title: dayjs(filters.month).format('MMMM YYYY'),
        key: 'month_group',
        children: dayCols,
        align: 'center',
    })

    cols.push({
        title: t('summary'),
        key: 'summary',
        fixed: 'right',
        align: 'center'
    })

    return cols
})

const setDayStatus = (record, dateKey, session, status) => {
    if (!record.days[dateKey]) record.days[dateKey] = {}
    if (!record.days[dateKey][session]) record.days[dateKey][session] = { status: null, remarks: null }
    record.days[dateKey][session].status = status === 'none' ? null : status
    saveAttendance(record, dateKey, session)
}

const setRemarks = (record, dateKey, session) => {
    const currentRemarks = record.days[dateKey]?.[session]?.remarks || ''
    const newRemarks = window.prompt(t('remarks'), currentRemarks)
    if (newRemarks !== null) {
        if (!record.days[dateKey]) record.days[dateKey] = {}
        if (!record.days[dateKey][session]) record.days[dateKey][session] = { status: null, remarks: null }
        record.days[dateKey][session].remarks = newRemarks
        saveAttendance(record, dateKey, session)
    }
}

let debounceTimer = null
const saveAttendance = (record, dateKey, session) => {
    isSaving.value = true
    if (debounceTimer) clearTimeout(debounceTimer)
    debounceTimer = setTimeout(async () => {
        try {
            await router.post(route('educational.attendance.store'), {
                month: filters.month,
                subject_id: filters.subject_id,
                session: session,
                attendances: localAttendance.value.map(s => ({
                    student_id: s.student_id,
                    student_enrollment_id: s.student_enrollment_id,
                    remarks: s.days[dateKey]?.[session]?.remarks || null,
                    days: { [dateKey]: s.days[dateKey]?.[session]?.status || 'none' }
                }))
            }, {
                preserveState: true,
                preserveScroll: true,
                onSuccess: () => {
                    isSaving.value = false
                    message.success({ content: t('msg_save_success'), duration: 1 })
                },
                onError: () => {
                    isSaving.value = false
                    message.error(t('msg_error_saving'))
                }
            })
        } catch {
            isSaving.value = false
        }
    }, 500)
}

const reload = () => {
    isLoading.value = true
    router.get(route('educational.attendance.index'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isLoading.value = false),
    })
}

const getTeacherStatusForDate = (dateKey, session) => {
    return props.teacherAttendances?.find(ta => 
        dayjs(ta.attendance_date).format('YYYY-MM-DD') === dateKey &&
        (!ta.session || ta.session == session)
    )
}

const getStatusConfig = (status, dateKey, session) => {
    let config = { char: '', color: '#d1d5db', bg: 'transparent', warning: false }
    
    switch (status) {
        case 'present': config = { char: 'P', color: '#22c55e', bg: '#f0fdf4' }; break
        case 'absent': config = { char: 'A', color: '#ef4444', bg: '#fef2f2' }; break
        case 'late': config = { char: 'L', color: '#eab308', bg: '#fffbeb' }; break
        case 'excused': config = { char: 'E', color: '#3b82f6', bg: '#eff6ff' }; break
        case 'permission': config = { char: 'C', color: '#8b5cf6', bg: '#f5f3ff' }; break
    }

    // Logical cross-check: If student is absent but teacher is also missing
    if (status === 'absent' && !getTeacherStatusForDate(dateKey, session)) {
        config.warning = true
    }

    return config
}


const countStatus = (record, status) => {
    let count = 0
    Object.values(record.days).forEach(day => {
        Object.values(day).forEach(s => { if (s?.status === status) count++ })
    })
    return count
}

const exportUrl = (type) => {
    if (type === 'pdf') return route('educational.attendance.pdf', filters)
    if (type === 'csv') return route('educational.attendance.csv', filters)
    if (type === 'xls') return route('educational.attendance.xls', filters)
    return '#'
}

const goToTeacherAttendance = () => {
    router.get(route('educational.teacher.attendance.index'), filters)
}

const downloadZip = () => {
    const params = new URLSearchParams()
    Object.keys(filters).forEach(k => { if (filters[k]) params.append(k, filters[k]) })
    window.open(`/educational/attendance/export/zip?${params.toString()}`, '_blank')
}

</script>

<template>
    <AuthenticatedLayout :header-title="t('attendance_management')">
        <PageHeader
            :title="t('attendance_management')"
        >
            <template #subTitle v-if="sessionProgress">
                <a-space direction="vertical" :size="0">
                    <a-space>
                        <a-tag 
                            :color="sessionProgress.is_complete ? 'success' : 'orange'"
                            class="cursor-pointer hover:opacity-80 transition-all"
                            @click="goToTeacherAttendance"
                            title="Click to view teacher records"
                        >
                            {{ sessionProgress.recorded }} / {{ sessionProgress.total }} {{ t('sessions') || 'Sessions' }}
                        </a-tag>
                        <span class="text-xs font-bold" :class="sessionProgress.is_complete ? 'text-green-600' : 'text-orange-500'">
                            {{ sessionProgress.is_complete ? 'គ្រប់ហើយ' : `នៅសល់ ${sessionProgress.remaining} ទៀត` }}
                        </span>
                        <a-progress 
                            :percent="Math.round((sessionProgress.recorded / sessionProgress.total) * 100)" 
                            size="small" 
                            style="width: 100px"
                            :status="sessionProgress.is_complete ? 'success' : 'active'" 
                        />
                    </a-space>
                    <div v-if="sessionProgress.missing_sessions?.length > 0" class="mt-1">
                        <span class="text-[10px] text-gray-500 mr-2 uppercase font-bold">Missing Sessions:</span>
                        <a-space :size="4" wrap>
                            <a-tag v-for="s in sessionProgress.missing_sessions.slice(0, 15)" :key="s" color="red" class="text-[9px] m-0 px-1 leading-tight">
                                {{ s }}
                            </a-tag>
                            <span v-if="sessionProgress.missing_sessions.length > 15" class="text-[9px] text-gray-400">...</span>
                        </a-space>
                    </div>
                </a-space>
            </template>
            <template #extra>
                    <a-date-picker
                        v-model:value="filters.month"
                        picker="month"
                        format="YYYY-MM"
                        value-format="YYYY-MM"
                        :allow-clear="false"
                        @change="reload"
                    />
                        <a-button type="dashed" @click="goToTeacherAttendance">
                            <template #icon><UserOutlined /></template>
                            {{ t('teacher_attendance') }}
                        </a-button>
                        <PdfExporter :pdfUrl="exportUrl('pdf')">
                            <template #button-label><span>{{ t('pdf') }}</span></template>
                        </PdfExporter>
                        <PdfExporter :pdfUrl="exportUrl('csv')">
                            <template #button-label><span>{{ t('csv') }}</span></template>
                        </PdfExporter>
                        <PdfExporter :pdfUrl="exportUrl('xls')">
                            <template #button-label><span>{{ t('excel') || 'Excel' }}</span></template>
                        </PdfExporter>

                        <a-button 
                            v-if="filters.academic_year_id && filters.major_degree_level_id"
                            type="primary" 
                            class="bg-green-600"
                            @click="downloadZip"
                        >
                            <template #icon><FileZipOutlined /></template>
                            Download ZIP
                        </a-button>

                        <a-button type="primary" @click="() => router.get(route('educational.attendance.show'), filters)">
                            <template #icon><FileTextOutlined /></template>
                            {{ t('view_detail') || 'View Detail' }}
                        </a-button>

                        <BtnActivity @click="activityVisible = true" />


                    <span v-if="isSaving" class="text-blue-500 text-xs animate-pulse">
                        <SaveOutlined /> {{ t('saving') }}...
                    </span>
            </template>
        </PageHeader>

        <!-- ── Filter Bar ── -->
            <a-form layout="vertical" :colon="false" class="filter-form">
                <a-row :gutter="[12, 8]" align="bottom">
                    <!-- Academic Year -->
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item :label="t('academic_year')">
                            <a-select
                                v-model:value="filters.academic_year_id"
                                :options="academicYearOptions"
                                :allow-clear="false"
                                option-filter-prop="label"
                                class="w-full"
                                @change="() => { filters.semester_id = null; reload() }"
                            />
                        </a-form-item>
                    </a-col>

                    <!-- Semester -->
                    <a-col :xs="24" :sm="12" :md="3">
                        <a-form-item :label="t('semester')">
                            <a-select
                                v-model:value="filters.semester_id"
                                :options="semesterOptions"
                                allow-clear
                                :placeholder="t('all')"
                                option-filter-prop="label"
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>

                    <!-- Generation -->
                    <a-col :xs="24" :sm="12" :md="3">
                        <a-form-item :label="t('generation')">
                            <a-select
                                v-model:value="filters.generation_id"
                                :options="generationOptions"
                                allow-clear
                                :placeholder="t('all')"
                                option-filter-prop="label"
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>

                    <!-- Major -->
                    <a-col :xs="24" :md="5">
                        <a-form-item :label="t('major')">
                            <a-select
                                v-model:value="filters.major_degree_level_id"
                                :options="majorOptions"
                                show-search
                                allow-clear
                                :placeholder="t('all')"
                                option-filter-prop="label"
                                class="w-full"
                                @change="() => { filters.subject_id = null; reload() }"
                            />
                        </a-form-item>
                    </a-col>

               
                    <!-- Shift -->
                    <a-col :xs="12" :md="2">
                        <a-form-item :label="t('shift')">
                            <a-select
                                v-model:value="filters.shift_id"
                                :options="shiftOptions"
                                allow-clear
                                :placeholder="t('all')"
                                option-filter-prop="label"
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>

                    <!-- Year Level -->
                    <a-col :xs="12" :md="2">
                        <a-form-item :label="t('year_level')">
                            <a-select
                                v-model:value="filters.year_level"
                                :options="yearLevelOptions"
                                allow-clear
                                :placeholder="t('all')"
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>
                    

                         <!-- Subject -->
                    <a-col :xs="24" :md="4">
                        <a-form-item :label="t('subject')">
                            <a-select
                                v-model:value="filters.subject_id"
                                :options="subjectOptions"
                                show-search
                                allow-clear
                                :placeholder="t('all')"
                                option-filter-prop="label"
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>

                    <!-- Session -->
                    <a-col :xs="12" :md="2">
                        <a-form-item :label="t('session')">
                            <a-select
                                v-model:value="filters.session"
                                allow-clear
                                class="w-full"
                                @change="reload"
                            >
                                <a-select-option v-for="n in maxSessions" :key="n" :value="n">Session {{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Search -->
                    <a-col :xs="24" :md="4">
                        <a-form-item :label="t('search')">
                            <a-input-search
                                v-model:value="filters.search"
                                :placeholder="t('search')"
                                allow-clear
                                @search="reload"
                                @pressEnter="reload"
                            >
                                <template #prefix>
                                    <SearchOutlined class="text-gray-400" />
                                </template>
                            </a-input-search>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>

            <div v-if="!allFiltersSelected" class="p-20 text-center">
                <a-empty :description="t('msg_select_all_criteria_to_view_attendance')" />
            </div>

            
            <a-table
                v-else
                :columns="columns"
                :data-source="localAttendance"
                :loading="isLoading"
                :pagination="false"
                row-key="student_id"
                bordered
                :scroll="{ x: 'max-content' }"
            >
                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters }">
                    <div class="p-2 flex flex-col gap-2">
                        <a-input
                            :placeholder="t('search')"
                            :value="selectedKeys[0]"
                            @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                            @pressEnter="filters.search = selectedKeys[0]; reload(); confirm()"
                        />
                        <div class="flex justify-between">
                            <a-button type="primary" size="small" @click="filters.search = selectedKeys[0]; reload(); confirm()">{{ t('ok') }}</a-button>
                            <a-button size="small" @click="filters.search = ''; reload(); clearFilters(); confirm()">{{ t('reset') }}</a-button>
                        </div>
                    </div>
                </template>

                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'rowNo'">
                        <span class="text-xs text-gray-400">{{ index + 1 }}</span>
                    </template>
                <template v-if="column.key === 'avatar'">

               
                        <a-image 
                    v-if="record.avatar" 
                    :src="`/storage/${record.avatar}`"
                    :preview="{ src: `/storage/${record.avatar}` }" 
                    :width="46" :height="46" 
                    style="border-radius: 30%; object-fit: cover; aspect-ratio: 1/1;"
                    >
                    <template #placeholder>
                        <a-avatar :size="46" shape="square">
                        {{ record?.first_name?.charAt(0) || 'U' }}
                        </a-avatar>
                    </template>
                    </a-image>

                    <a-avatar 
                    v-else 
                    :size="46" 
                    shape="square"
                    >
                    <template #icon>
                        {{ record?.first_name?.charAt(0) || 'U' }}
                    </template>
                    </a-avatar>
        </template>



                    <template v-if="column.key === 'code'">

                  {{ record.code }}
                    </template>
                    <template v-if="column.key === 'name'">
                        <div class="flex flex-col leading-tight">
                            <small class="text-gray-400 uppercase text-[10px]">{{ record.latin_name }}</small>
                            <Link 
                                :href="route('educational.attendance.student-show', { ...filters, student_id: record.student_id })"
                                class="font-bold text-sm text-gray-900 hover:text-indigo-600 transition-colors"
                            >
                                {{ highlightSearch(record.khmer_name) }}
                            </Link>
                        </div>
                    </template>
                    <template v-if="column.key === 'gender'">
                        <span class="text-xs">{{ record.gender ? t(record.gender.toLowerCase()) : '-' }}</span>
                    </template>
                    <template v-if="column.key === 'dob'">
                        <span class="text-xs">{{ record.dob || '-' }}</span>
                    </template>

                    <!-- Summary Column -->
                    <template v-if="column.key === 'summary'">
                        <div class="flex gap-1 justify-center flex-wrap">
                            <a-tag color="success" class="m-0 px-1 text-[9px]">{{ countStatus(record, 'present') }}P</a-tag>
                            <a-tag color="error" class="m-0 px-1 text-[9px]">{{ countStatus(record, 'absent') }}A</a-tag>
                            <a-tag color="warning" class="m-0 px-1 text-[9px]">{{ countStatus(record, 'late') }}L</a-tag>
                            <a-tag color="processing" class="m-0 px-1 text-[9px]">{{ countStatus(record, 'excused') }}E</a-tag>
                            <a-tag color="purple" class="m-0 px-1 text-[9px]">{{ countStatus(record, 'permission') }}C</a-tag>
                        </div>
                    </template>

                    <!-- Date Columns -->
                    <template v-if="!['rowNo','avatar','code','name','summary', 'gender', 'dob'].includes(column.key)">
                        <a-dropdown :trigger="['click']">
                            <div class="w-full min-h-[32px] flex flex-wrap gap-[2px] p-[2px] cursor-pointer rounded bg-white hover:bg-gray-100 border border-gray-100 items-center justify-center">
                                <!-- If a specific session is selected, show it clearly -->
                                <template v-if="filters.session">
                                    <div 
                                        class="w-full h-full flex items-center justify-center font-bold text-[11px] rounded-[2px]"
                                        :title="getStatusConfig(record.days[column.key]?.[filters.session]?.status, column.key, filters.session).warning ? 'Warning: Teacher was also absent' : record.days[column.key]?.[filters.session]?.remarks"
                                        :class="{ 
                                            'warning-pulse': getStatusConfig(record.days[column.key]?.[filters.session]?.status, column.key, filters.session).warning,
                                            'active-session-cell': getTeacherStatusForDate(column.key, filters.session)
                                        }"
                                        :style="{ 
                                            color: getStatusConfig(record.days[column.key]?.[filters.session]?.status, column.key, filters.session).color,
                                            backgroundColor: getStatusConfig(record.days[column.key]?.[filters.session]?.status, column.key, filters.session).bg,
                                            minHeight: '28px',
                                            border: getTeacherStatusForDate(column.key, filters.session) ? '1px dashed #22c55e' : 'none'
                                        }"
                                    >
                                        {{ getStatusConfig(record.days[column.key]?.[filters.session]?.status, column.key, filters.session).char }}
                                        <div v-if="record.days[column.key]?.[filters.session]?.remarks" class="absolute top-0 right-0 w-1.5 h-1.5 bg-red-400 rounded-full border border-white"></div>
                                    </div>
                                </template>

                                <!-- Otherwise show a grid of blocks -->
                                <template v-else>
                                    <div v-for="s in maxSessions" :key="s" 
                                        class="rounded-[1px] relative cursor-help" 
                                        :title="`Session ${s}: ` + (getStatusConfig(record.days[column.key]?.[s]?.status, column.key, s).warning ? 'Warning: Teacher was also absent' : record.days[column.key]?.[s]?.remarks)"
                                        :class="{ 
                                            'warning-pulse': getStatusConfig(record.days[column.key]?.[s]?.status, column.key, s).warning,
                                            'teacher-recorded': getTeacherStatusForDate(column.key, s)
                                        }"
                                        :style="{ 
                                            backgroundColor: getStatusConfig(record.days[column.key]?.[s]?.status, column.key, s).bg !== 'transparent' ? getStatusConfig(record.days[column.key]?.[s]?.status, column.key, s).color : (getTeacherStatusForDate(column.key, s) ? '#dcfce7' : '#f1f5f9'),
                                            width: maxSessions > 10 ? '6px' : '8px',
                                            height: maxSessions > 10 ? '6px' : '8px',
                                            border: getTeacherStatusForDate(column.key, s) && !record.days[column.key]?.[s]?.status ? '1px solid #22c55e' : 'none'
                                        }"
                                    >
                                        <div v-if="record.days[column.key]?.[s]?.remarks" class="absolute -top-1 -right-1 w-1 h-1 bg-red-400 rounded-full border border-white"></div>
                                    </div>
                                </template>
                            </div>
                            <template #overlay>
                                <a-menu>
                                    <a-sub-menu v-for="s in maxSessions" :key="s" :title="`Session ${s}`">
                                        <a-menu-item key="present" @click="setDayStatus(record, column.key, s, 'present')" class="text-green-600 font-bold">P - {{ t('present') }}</a-menu-item>
                                        <a-menu-item key="absent" @click="setDayStatus(record, column.key, s, 'absent')" class="text-red-500 font-bold">A - {{ t('absent') }}</a-menu-item>
                                        <a-menu-item key="late" @click="setDayStatus(record, column.key, s, 'late')" class="text-yellow-600 font-bold">L - {{ t('late') }}</a-menu-item>
                                        <a-menu-item key="excused" @click="setDayStatus(record, column.key, s, 'excused')" class="text-blue-500 font-bold">E - {{ t('excused') }}</a-menu-item>
                                        <a-menu-item key="permission" @click="setDayStatus(record, column.key, s, 'permission')" class="text-purple-600 font-bold">C - ច្បាប់ (Permission)</a-menu-item>
                                        <a-menu-divider />
                                        <a-menu-item key="remarks" @click="setRemarks(record, column.key, s)">
                                            <template #icon><FileTextOutlined /></template>
                                            {{ t('remarks') }} (សម្គាល់)
                                        </a-menu-item>
                                        <a-menu-divider />
                                        <a-menu-item key="none" @click="setDayStatus(record, column.key, s, 'none')">{{ t('none') }}</a-menu-item>
                                    </a-sub-menu>
                                </a-menu>
                            </template>
                        </a-dropdown>
                    </template>
                </template>
            </a-table>

        <!-- Activity Log Drawer -->
        <a-drawer
            v-model:open="activityVisible"
            :title="t('activity_log')"
            placement="right"
            :width="750"
        >
            <ActivityTimeline :activities="activities" />
        </a-drawer>
    </AuthenticatedLayout>
</template>

<style scoped>

.shadow-sm { box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05); }

@keyframes pulse-red {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; background-color: #fca5a5; }
}
.active-column {
    background-color: #f0fdf4 !important;
}
.teacher-recorded {
    box-shadow: 0 0 2px #22c55e;
}
.active-session-cell {
    position: relative;
}
.active-session-cell::after {
    content: '';
    position: absolute;
    inset: 0;
    background-color: rgba(34, 197, 94, 0.05);
    pointer-events: none;
}
</style>







