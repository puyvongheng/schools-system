<script setup>
import { ref, reactive, computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import {
    FilePdfOutlined,
    PlusOutlined,
    DesktopOutlined,
    TeamOutlined,
    ClockCircleOutlined,
    HistoryOutlined,
    BookOutlined,
    CheckCircleOutlined,
    WarningOutlined,
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import dayjs from 'dayjs'
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'

const { t } = useI18n()
const { token } = theme.useToken()

const props = defineProps({
    attendances: Array,
    teachers: Array,
    subjects: Array,
    majors: Array,
    semesters: Array,
    academicYears: Array,
    generations: Array,
    shifts: Array,
    sessionProgress: Object,
    filters: Object,
    activities: { type: Array, default: () => [] }
})

const filters = reactive({
    teacher_id:            props.filters.teacher_id ?? null,
    academic_year_id:      props.filters.academic_year_id ?? null,
    semester_id:           props.filters.semester_id ?? null,
    major_degree_level_id: props.filters.major_degree_level_id ?? null,
    shift_id:              props.filters.shift_id ?? null,
    generation_id:         props.filters.generation_id ?? null,
    subject_id:            props.filters.subject_id ?? null,
    year_level:            props.filters.year_level ?? null,
    session:               props.filters.session ?? null,
    month:                 props.filters.month || dayjs().format('YYYY-MM'),
    search:                props.filters.search || '',
})

const activityVisible = ref(false)

// ── Filter select options ──────────────────
const teacherOptions = computed(() =>
    props.teachers?.map(tc => ({
        value: tc.id,
        label: `${tc.user_information?.full_name_kh} (${tc.code})`
    })) ?? []
)
const academicYearOptions = computed(() =>
    props.academicYears?.map(y => ({ value: y.id, label: y.name })) ?? []
)
const semesterOptions = computed(() =>
    props.semesters?.map(s => ({ value: s.id, label: s.name })) ?? []
)
const majorOptions = computed(() =>
    props.majors?.map(m => ({
        value: m.id,
        label: `${m.major?.name} (${m.degree_level?.name})`
    })) ?? []
)
const subjectOptions = computed(() =>
    props.subjects?.map(s => ({ value: s.id, label: s.name })) ?? []
)
const shiftOptions = computed(() =>
    props.shifts?.map(sh => ({ value: sh.id, label: sh.name_kh || sh.name })) ?? []
)
const generationOptions = computed(() =>
    props.generations?.map(g => ({ value: g.id, label: g.generations })) ?? []
)

// ── Modal state ──────────────────────────────────
const isModalOpen  = ref(false)
const isSubmitting = ref(false)
const isEditing    = ref(false)

const emptyForm = () => ({
    id: null,
    teacher_id:            filters.teacher_id,
    subject_id:            filters.subject_id,
    session:               filters.session,
    attendance_date:       dayjs(),
    start_time:            null,
    end_time:              null,
    lesson_content:        '',
    teaching_type:         'in-class',
    major_degree_level_id: filters.major_degree_level_id,
    semester_id:           filters.semester_id,
    shift_id:              filters.shift_id,
    academic_year_id:      filters.academic_year_id,
    year_level:            filters.year_level,
    generation_id:         filters.generation_id,
})

const form = reactive(emptyForm())

// ── Columns ──────────────────────────────────────
const columns = computed(() => [
    { title: '#',                  key: 'no',             width: 55,  align: 'center' },
    { title: t('date'),            key: 'date',           width: 110, align: 'center' },
    { title: t('teacher'),         key: 'teacher',        width: 210, customFilterDropdown: true },
    { title: t('subject'),         key: 'subject',        width: 180 },
    { title: t('session'),         key: 'session',        width: 100, align: 'center' },
    { title: 'Session #',          key: 'session_no',     width: 80,  align: 'center' },
    { title: t('time'),            key: 'time',           width: 130, align: 'center' },
    { title: t('duration'),        key: 'duration',       width: 90,  align: 'center' },
    { title: t('lesson_content'),  key: 'lesson_content', customFilterDropdown: true },
    { title: t('action'),          key: 'action',         width: 110, align: 'center', fixed: 'right' },
])

// ── Stats ────────────────────────────────────────
const totalDuration = computed(() => {
    const mins = props.attendances.reduce((a, c) => a + (c.duration_minutes || 0), 0)
    return `${Math.floor(mins / 60)}h ${mins % 60}m`
})

const sessionCountBySubject = computed(() => {
    const map = {}
    props.attendances.forEach(a => {
        const key = a.subject?.name || 'Unknown'
        map[key] = (map[key] || 0) + 1
    })
    return Object.entries(map).map(([name, count]) => ({ name, count }))
})

const selectedTeacher = computed(() => props.teachers.find(t => t.id === filters.teacher_id))

// ── Helpers ──────────────────────────────────────
const highlightSearch = (text) => {
    if (!filters.search || !text) return text
    const s = filters.search.toLowerCase()
    return String(text).split(new RegExp(`(${s})`, 'gi')).map((p, i) =>
        p.toLowerCase() === s ? h('mark', { key: i, style: { background: '#ffc069', padding: 0 } }, p) : p
    )
}

// ── Session number per subject ──────────────────
const enrichedAttendances = computed(() => {
    const counters = {}
    const list = props.attendances.map(a => {
        const key = `${a.subject_id}-${a.major_degree_level_id}-${a.academic_year_id}-${a.semester_id}`
        counters[key] = (counters[key] || 0) + 1
        return { ...a, session_no: counters[key], is_missing: false }
    })

    // Append missing sessions as virtual rows
    if (props.sessionProgress?.missing_sessions?.length > 0) {
        props.sessionProgress.missing_sessions.forEach(sNum => {
            // If filtering by session, only show if it matches
            if (filters.session && sNum !== filters.session) return
            
            list.push({
                id: `missing-${sNum}`,
                session: sNum,
                is_missing: true,
                subject: props.subjects.find(s => s.id === filters.subject_id),
                attendance_date: null
            })
        })
    }

    return list
})

// ── Actions ──────────────────────────────────────
const reload = () => router.get(route('educational.teacher.attendance.index'), filters, { preserveState: true })

const openAdd = () => {
    isEditing.value = false
    Object.assign(form, emptyForm())
    isModalOpen.value = true
}

const openAddWithSession = (sessionNum) => {
    isEditing.value = false
    Object.assign(form, emptyForm())
    form.session = sessionNum
    isModalOpen.value = true
}

const openEdit = (record) => {
    isEditing.value = true
    Object.assign(form, {
        ...record,
        attendance_date: dayjs(record.attendance_date),
        start_time:      dayjs(`2000-01-01 ${record.start_time}`),
        end_time:        dayjs(`2000-01-01 ${record.end_time}`),
    })
    isModalOpen.value = true
}

const handleOk = () => {
    isSubmitting.value = true
    const url    = isEditing.value ? route('educational.teacher.attendance.update', form.id) : route('educational.teacher.attendance.store')
    const method = isEditing.value ? 'put' : 'post'
    router[method](url, {
        ...form,
        attendance_date: form.attendance_date ? dayjs(form.attendance_date).format('YYYY-MM-DD') : null,
        start_time:      form.start_time ? dayjs(form.start_time).format('HH:mm:ss') : null,
        end_time:        form.end_time   ? dayjs(form.end_time).format('HH:mm:ss')   : null,
    }, {
        onSuccess: () => { isModalOpen.value = false; message.success(t('msg_save_success')) },
        onFinish:  () => { isSubmitting.value = false },
    })
}

const deleteRecord = (id) => {
    router.delete(route('educational.teacher.attendance.destroy', id), {
        onSuccess: () => message.success(t('msg_delete_success')),
    })
}

const exportPdfUrl = computed(() => {
    return route('educational.teacher.attendance.pdf', filters)
})

const goToStudentAttendance = () => {
    router.get(route('educational.attendance.index'), filters)
}

const updateSessionProgress = () => {
    router.reload({
        data: { 
            ...filters, 
            academic_year_id: form.academic_year_id,
            major_degree_level_id: form.major_degree_level_id,
            subject_id: form.subject_id,
            semester_id: form.semester_id,
            shift_id: form.shift_id,
            year_level: form.year_level,
            generation_id: form.generation_id,
        },
        only: ['sessionProgress', 'semesters'],
        preserveState: true,
        preserveScroll: true
    })
}

const handleModalAcademicYearChange = (val) => {
    form.semester_id = null
    updateSessionProgress()
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('teacher_attendance')">
        <PageHeader :title="t('teacher_attendance')">
            <template #subTitle v-if="sessionProgress">
                <a-space direction="vertical" :size="0">
                    <a-space>
                        <a-tag :color="sessionProgress.is_complete ? 'success' : 'orange'" style="font-size:13px; padding: 2px 10px">
                            {{ sessionProgress.recorded }} / {{ sessionProgress.total }} Sessions
                        </a-tag>
                        <span class="font-bold text-sm" :class="sessionProgress.is_complete ? 'text-green-600' : 'text-orange-500'">
                            <template v-if="sessionProgress.is_complete">
                                <CheckCircleOutlined /> គ្រប់ហើយ
                            </template>
                            <template v-else>
                                <WarningOutlined /> នៅសល់ {{ sessionProgress.remaining }} ទៀត
                            </template>
                        </span>
                        <a-progress
                            :percent="Math.round((sessionProgress.recorded / sessionProgress.total) * 100)"
                            size="small" style="width:120px"
                            :status="sessionProgress.is_complete ? 'success' : 'active'"
                        />
                    </a-space>
                    <div v-if="sessionProgress.missing_sessions?.length > 0" class="mt-1">
                        <span class="text-[11px] text-gray-500 mr-2 uppercase font-bold">Missing Sessions:</span>
                        <a-space :size="4" wrap>
                            <a-tag v-for="s in sessionProgress.missing_sessions.slice(0, 20)" :key="s" color="red" class="text-[10px] m-0 px-1 leading-tight">
                                {{ s }}
                            </a-tag>
                            <span v-if="sessionProgress.missing_sessions.length > 20" class="text-[10px] text-gray-400">...</span>
                        </a-space>
                    </div>
                </a-space>
            </template>
            <template #extra>
                <a-space wrap>
                    <a-date-picker
                        v-model:value="filters.month"
                        picker="month" format="YYYY-MM" value-format="YYYY-MM"
                        @change="reload" :allow-clear="false"
                    />
     
                    <a-button type="dashed" @click="goToStudentAttendance">
                        <template #icon><TeamOutlined /></template>
                        {{ t('student_attendance') || 'Student Attendance' }}
                    </a-button>
                    <BtnCreate  @click="openAdd" />
                    <PdfExporter :pdfUrl="exportPdfUrl" >
                        <template #button-label><span>{{ t('pdf') }}</span></template>
                    </PdfExporter>
                    <BtnActivity @click="activityVisible = true" />
                </a-space>
            </template>
        </PageHeader>

        <!-- ── Filter Bar ── -->
            <a-form layout="vertical" :colon="false">
                <a-row :gutter="[10, 10]" align="middle">
                    <a-col :xs="24" :md="4">
                        <a-form-item :label="t('academic_year')">
                            <a-select
                                v-model:value="filters.academic_year_id"
                                :options="academicYearOptions"
                                allow-clear
                                show-search
                                option-filter-prop="label"
                                class="w-full"
                                @change="filters.semester_id = null; reload()"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :md="3">
                        <a-form-item :label="t('semester')">
                            <a-select
                                v-model:value="filters.semester_id"
                                :options="semesterOptions"
                                allow-clear
                                show-search
                                option-filter-prop="label"
                                class="w-full"
                                @change="reload"
                                :disabled="!semesters.length"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :md="4">
                        <a-form-item :label="t('major')">
                            <a-select
                                v-model:value="filters.major_degree_level_id"
                                :options="majorOptions"
                                show-search
                                allow-clear
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="12" :md="2">
                        <a-form-item :label="t('shift')">
                            <a-select
                                v-model:value="filters.shift_id"
                                :options="shiftOptions"
                                allow-clear
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="12" :md="2">
                        <a-form-item :label="t('generation')">
                            <a-select
                                v-model:value="filters.generation_id"
                                :options="generationOptions"
                                allow-clear
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="12" :md="2">
                        <a-form-item :label="t('year_level')">
                            <a-select
                                v-model:value="filters.year_level"
                                allow-clear
                                class="w-full"
                                @change="reload"
                            >
                                <a-select-option v-for="n in 4" :key="n" :value="n">Year {{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :md="4">
                        <a-form-item :label="t('subject')">
                            <a-select
                                v-model:value="filters.subject_id"
                                :options="subjectOptions"
                                show-search
                                allow-clear
                                class="w-full"
                                @change="reload"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="12" :md="3">
                        <a-form-item :label="t('session')">
                            <a-select
                                v-model:value="filters.session"
                                allow-clear
                                class="w-full"
                                @change="reload"
                            >
                                <a-select-option v-for="n in (sessionProgress?.total || 15)" :key="n" :value="n">Session {{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col v-if="filters.academic_year_id" :xs="24" :md="5">
                        <a-form-item :label="t('teacher')">
                            <a-select
                                v-model:value="filters.teacher_id"
                                :options="teacherOptions"
                                show-search
                                allow-clear
                                class="w-full"
                                @change="reload"
                                :placeholder="t('select_teacher')"
                                option-filter-prop="label"
                            />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>

        <!-- ── Stats ── -->
        <a-row :gutter="16" class="mb-3" v-if="attendances.length > 0">
            <a-col :xs="12" :sm="6">
                <a-card size="small" class="stat-card border-l-4 border-blue-500 shadow-sm">
                    <a-statistic :title="t('total_records')" :value="attendances.length">
                        <template #prefix><HistoryOutlined class="text-blue-500" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
            <a-col :xs="12" :sm="6">
                <a-card size="small" class="stat-card border-l-4 border-emerald-500 shadow-sm">
                    <a-statistic :title="t('total_duration')" :value="totalDuration">
                        <template #prefix><ClockCircleOutlined class="text-emerald-500" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
            <a-col :xs="24" :sm="12" v-if="sessionCountBySubject.length > 0">
                <a-card size="small" class="stat-card border-l-4 border-purple-500 shadow-sm">
                    <div class="text-xs text-gray-500 mb-1 font-semibold uppercase">Sessions by Subject</div>
                    <div class="flex flex-wrap gap-2">
                        <a-tag v-for="s in sessionCountBySubject" :key="s.name" color="purple">
                            <BookOutlined /> {{ s.name }}: <b>{{ s.count }}</b>
                        </a-tag>
                    </div>
                </a-card>
            </a-col>
        </a-row>

        <!-- ── Table ── -->
            <a-empty v-if="enrichedAttendances.length === 0" class="py-16" description="No teacher attendance records found." />
            <a-table
                v-else
                :columns="columns"
                :data-source="enrichedAttendances"
                row-key="id"
                bordered
                :pagination="{ pageSize: 50, showSizeChanger: true, showTotal: total => `${total} records` }"
                :scroll="{ x: 'max-content' }"
                :row-class-name="(record) => record.is_missing ? 'bg-red-50 opacity-60' : ''"
            >
                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters }">
                    <div class="p-2 flex flex-col gap-2">
                        <a-input v-model:value="selectedKeys[0]" :placeholder="t('search')" @pressEnter="filters.search = selectedKeys[0]; reload(); confirm()" />
                        <div class="flex justify-between">
                            <a-button type="primary" size="small" @click="filters.search = selectedKeys[0]; reload(); confirm()">{{ t('ok') }}</a-button>
                            <a-button size="small" @click="filters.search = ''; reload(); clearFilters(); confirm()">{{ t('reset') }}</a-button>
                        </div>
                    </div>
                </template>

                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'no'">
                        <span class="text-gray-400 text-xs">{{ index + 1 }}</span>
                    </template>
                    <template v-if="column.key === 'date'">
                        <div v-if="record.is_missing" class="text-center">
                            <a-badge status="error" :text="t('missing')" />
                        </div>
                        <div v-else class="flex flex-col items-center">
                            <span class="font-mono font-bold text-indigo-700">{{ dayjs(record.attendance_date).format('DD') }}</span>
                            <span class="text-[10px] text-gray-400 uppercase">{{ dayjs(record.attendance_date).format('MMM YYYY') }}</span>
                        </div>
                    </template>
                    <template v-if="column.key === 'teacher'">
                        <template v-if="!record.is_missing">
                            <div class="flex items-center gap-2">
                                <AvatarTable 
                                    :avatar="record.teacher?.user_information?.avatar" 
                                    :firstName="record.teacher?.user_information?.full_name_kh"
                                    :size="30"
                                />
                                <div class="flex flex-col leading-tight">
                                    <span class="text-xs font-bold">{{ highlightSearch(record.teacher?.user_information?.full_name_kh) }}</span>
                                    <span class="text-[10px] text-gray-400 font-mono">{{ record.teacher?.code }}</span>
                                </div>
                            </div>
                        </template>
                        <span v-else class="text-xs text-gray-400 italic">No record</span>
                    </template>
                    <template v-if="column.key === 'subject'">
                        <a-tag :color="record.is_missing ? 'default' : 'blue'" class="text-xs">{{ record.subject?.name ?? '—' }}</a-tag>
                    </template>
                    <template v-if="column.key === 'session'">
                        <a-tag :color="record.is_missing ? 'error' : 'orange'" class="text-xs">Session {{ record.session }}</a-tag>
                    </template>
                    <template v-if="column.key === 'session_no'">
                        <a-tag v-if="!record.is_missing" color="geekblue" style="font-size:12px; font-weight:bold;">#{{ record.session_no }}</a-tag>
                        <span v-else>—</span>
                    </template>
                    <template v-if="column.key === 'time'">
                        <a-tag v-if="!record.is_missing" class="m-0 border-none bg-indigo-50 text-indigo-700 font-mono text-[11px]">
                            {{ record.start_time?.substring(0,5) }} – {{ record.end_time?.substring(0,5) }}
                        </a-tag>
                        <span v-else class="text-gray-300">—</span>
                    </template>
                    <template v-if="column.key === 'duration'">
                        <span v-if="!record.is_missing" class="font-bold text-xs text-gray-600">{{ record.duration_formatted }}</span>
                        <span v-else>—</span>
                    </template>
                    <template v-if="column.key === 'lesson_content'">
                        <div v-if="!record.is_missing" class="flex flex-col gap-1">
                            <a-tag v-if="record.teaching_type === 'online'" color="blue" class="w-fit text-[10px]">
                                <template #icon><DesktopOutlined /></template> ONLINE
                            </a-tag>
                            <a-tag v-else color="green" class="w-fit text-[10px]">
                                <template #icon><TeamOutlined /></template> IN-CLASS
                            </a-tag>
                            <span class="text-xs text-gray-700">{{ highlightSearch(record.lesson_content) }}</span>
                        </div>
                        <span v-else class="text-[11px] text-red-400 font-bold italic">
                            <WarningOutlined /> This session has not been recorded yet.
                        </span>
                    </template>
                    <template v-if="column.key === 'action'">
                        <div v-if="!record.is_missing" class="flex gap-1 justify-center">
                            <BtnEdit @click="openEdit(record)" />
                            <BtnDelete @confirm="deleteRecord(record.id)" />
                        </div>
                        <a-button v-else type="link" size="small" @click="openAddWithSession(record.session)">
                            <PlusOutlined /> Record Now
                        </a-button>
                    </template>
                </template>
            </a-table>

        <!-- ── Add / Edit Modal ── -->
        <a-modal
            v-model:open="isModalOpen"
            :title="isEditing ? '✏️ ' + t('edit_record') : '➕ ' + t('add_new_record')"
            @ok="handleOk"
            :confirm-loading="isSubmitting"
            width="720px"
        >
            <a-form layout="vertical" class="pt-2">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('teacher')" required>
                            <a-select v-model:value="form.teacher_id" show-search class="w-full">
                                <a-select-option v-for="tc in teachers" :key="tc.id" :value="tc.id">
                                    {{ tc.user_information?.full_name_kh }} ({{ tc.code }})
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('subject')" required>
                            <a-select v-model:value="form.subject_id" show-search class="w-full" @change="updateSessionProgress">
                                <a-select-option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                         <a-form-item :label="t('session')" required>
                            <div v-if="!sessionProgress" class="text-xs text-orange-500 mb-2 italic">
                                <WarningOutlined /> Please select Subject and Class Context to see total sessions.
                            </div>
                            <a-radio-group v-model:value="form.session" button-style="solid">
                                <a-radio-button v-for="n in (sessionProgress?.total || 15)" :key="n" :value="n">
                                    {{ n }}
                                </a-radio-button>
                            </a-radio-group>
                            <div v-if="sessionProgress" class="mt-1 text-[11px] text-gray-400">
                                Total sessions in curriculum: <b>{{ sessionProgress.total }}</b>
                            </div>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('date')" required>
                            <a-date-picker v-model:value="form.attendance_date" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('start_time')" required>
                            <a-time-picker v-model:value="form.start_time" format="HH:mm" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('end_time')" required>
                            <a-time-picker v-model:value="form.end_time" format="HH:mm" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item :label="t('teaching_type')">
                            <a-radio-group v-model:value="form.teaching_type" button-style="solid">
                                <a-radio-button value="in-class"><TeamOutlined /> IN-CLASS</a-radio-button>
                                <a-radio-button value="online"><DesktopOutlined /> ONLINE</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item :label="t('lesson_content')" required>
                            <a-textarea v-model:value="form.lesson_content" :rows="3" placeholder="Describe..." />
                        </a-form-item>
                    </a-col>
                </a-row>
                <a-divider orientation="left"><span class="text-xs text-gray-400">Class Context</span></a-divider>
                <a-row :gutter="12">
                    <a-col :span="8">
                        <a-form-item :label="t('major')">
                            <a-select v-model:value="form.major_degree_level_id" class="w-full" allow-clear @change="updateSessionProgress">
                                <a-select-option v-for="m in majors" :key="m.id" :value="m.id">{{ m.major?.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('academic_year')">
                            <a-select v-model:value="form.academic_year_id" class="w-full" allow-clear show-search option-filter-prop="label" @change="handleModalAcademicYearChange">
                                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id" :label="y.name">{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('semester')">
                            <a-select v-model:value="form.semester_id" class="w-full" allow-clear show-search option-filter-prop="label" :disabled="!semesters.length" @change="updateSessionProgress">
                                <a-select-option v-for="s in semesters" :key="s.id" :value="s.id" :label="s.name">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('shift')">
                            <a-select v-model:value="form.shift_id" class="w-full" allow-clear>
                                <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">{{ s.name_kh || s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('generation')">
                            <a-select v-model:value="form.generation_id" class="w-full" allow-clear>
                                <a-select-option v-for="g in generations" :key="g.id" :value="g.id">{{ g.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('year_level')">
                            <a-select v-model:value="form.year_level" class="w-full" allow-clear @change="updateSessionProgress">
                                <a-select-option v-for="n in 4" :key="n" :value="n">Year {{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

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






