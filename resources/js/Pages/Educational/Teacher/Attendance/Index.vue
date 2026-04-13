<script setup>
import { ref, reactive, computed, h, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import { theme, message, Modal } from 'ant-design-vue'
import {
    FilePdfOutlined,
    PlusOutlined,
    SearchOutlined,
    EditOutlined,
    DeleteOutlined,
    InfoCircleOutlined,
    HistoryOutlined,
    ClockCircleOutlined,
    DesktopOutlined,
    TeamOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import BtnView from '@/Pages/components/buttons/BtnView.vue'
import dayjs from 'dayjs'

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
    filters: Object
})

const filters = reactive({
    teacher_id: props.filters.teacher_id ? Number(props.filters.teacher_id) : null,
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
    generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
    month: props.filters.month || dayjs().format('YYYY-MM'),
    search: props.filters.search || '',
})

const isAddModalVisible = ref(false)
const isSubmitting = ref(false)
const isEditing = ref(false)

const addForm = reactive({
    id: null,
    teacher_id: null,
    subject_id: null,
    attendance_date: null,
    start_time: null,
    end_time: null,
    lesson_content: '',
    teaching_type: 'in-class',
    major_degree_level_id: null,
    semester_id: null,
    shift_id: null,
    academic_year_id: null,
    year_level: null,
    generation_id: null,
})

const columns = computed(() => [
    { title: '#', key: 'no', width: 60, align: 'center' },
    { title: t('date'), key: 'date', width: 110, align: 'center' },
    { title: t('teacher'), key: 'teacher', width: 220, customFilterDropdown: true },
    { title: t('subject'), key: 'subject', width: 200 },
    { title: t('lesson_content'), key: 'lesson_content', customFilterDropdown: true },
    { title: t('time'), key: 'time', width: 140, align: 'center' },
    { title: t('duration'), key: 'duration', width: 100, align: 'center' },
    { title: t('action'), key: 'action', width: 130, align: 'center', fixed: 'right' },
])

const activeData = computed(() => props.attendances.length > 0 ? props.attendances[0] : null)
const selectedTeacher = computed(() => props.teachers.find(t => t.id === filters.teacher_id))

const highlightSearch = (text) => {
    if (!filters.search) return text
    const search = filters.search.toLowerCase()
    const parts = String(text).split(new RegExp(`(${search})`, 'gi'))
    return parts.map((p, i) => p.toLowerCase() === search ? h('mark', { key: i, style: { background: '#ffc069', padding: 0 } }, p) : p)
}

const reload = () => {
    router.get(route('educational.teacher.attendance.index'), filters, { preserveState: true })
}

const showAddModal = () => {
    isEditing.value = false
    Object.assign(addForm, {
        id: null, teacher_id: filters.teacher_id, subject_id: null, attendance_date: dayjs(),
        start_time: null, end_time: null, lesson_content: '', teaching_type: 'in-class',
        major_degree_level_id: filters.major_degree_level_id, semester_id: filters.semester_id,
        shift_id: filters.shift_id, academic_year_id: filters.academic_year_id, year_level: null, generation_id: filters.generation_id,
    })
    isAddModalVisible.value = true
}

const editRecord = (record) => {
    isEditing.value = true
    Object.assign(addForm, {
        ...record,
        attendance_date: dayjs(record.attendance_date),
        start_time: dayjs(`2000-01-01 ${record.start_time}`),
        end_time: dayjs(`2000-01-01 ${record.end_time}`),
    })
    isAddModalVisible.value = true
}

const handleOk = () => {
    isSubmitting.value = true
    const url = isEditing.value ? route('educational.teacher.attendance.update', addForm.id) : route('educational.teacher.attendance.store')
    const method = isEditing.value ? 'put' : 'post'
    
    router[method](url, {
        ...addForm,
        attendance_date: addForm.attendance_date ? dayjs(addForm.attendance_date).format('YYYY-MM-DD') : null,
        start_time: addForm.start_time ? dayjs(addForm.start_time).format('HH:mm:ss') : null,
        end_time: addForm.end_time ? dayjs(addForm.end_time).format('HH:mm:ss') : null,
    }, {
        onSuccess: () => {
            isAddModalVisible.value = false
            message.success(t('msg_save_success'))
        },
        onFinish: () => (isSubmitting.value = false)
    })
}

const deleteRecord = (id) => {
    router.delete(route('educational.teacher.attendance.destroy', id), {
        onSuccess: () => message.success(t('msg_delete_success'))
    })
}

const exportPdf = () => {
    if (!filters.teacher_id) return message.warning(t('select_teacher_first'))
    window.open(route('educational.teacher.attendance.pdf', filters), '_blank')
}

const totalDuration = computed(() => {
    const mins = props.attendances.reduce((acc, curr) => acc + (curr.duration_minutes || 0), 0)
    const h = Math.floor(mins / 60)
    const m = mins % 60
    return `${h}h ${m}m`
})
</script>

<template>
    <AuthenticatedLayout :header-title="t('teacher_attendance')">
        <a-page-header
            :title="t('teacher_attendance')"
            style="padding: 0 0 16px 0"
        >
            <template #extra>
                <a-space wrap>
                    <a-date-picker
                        v-model:value="filters.month"
                        picker="month"
                        format="YYYY-MM"
                        value-format="YYYY-MM"
                        @change="reload"
                        :allow-clear="false"
                    />
                    <a-button type="primary" @click="showAddModal">
                        <template #icon><PlusOutlined /></template>
                        {{ t('add_new') }}
                    </a-button>
                    <a-button @click="exportPdf" v-if="filters.teacher_id" danger>
                        <template #icon><FilePdfOutlined /></template>
                        PDF
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

        <!-- ── Filter Bar ── -->
        <a-card size="small" class="mb-4 shadow-sm" :body-style="{ padding: '12px' }">
            <a-row :gutter="[12, 12]" align="middle">
                <a-col :xs="24" :md="5">
                    <div class="filter-label">{{ t('teacher') }}</div>
                    <a-select v-model:value="filters.teacher_id" show-search allow-clear class="w-full" @change="reload" :placeholder="t('select_teacher')">
                        <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                            {{ t.user_information?.full_name_kh }} ({{ t.code }})
                        </a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="24" :md="6">
                    <div class="filter-label">{{ t('major') }}</div>
                    <a-select v-model:value="filters.major_degree_level_id" show-search allow-clear class="w-full" @change="reload">
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.major?.name }} ({{ m.degree_level?.name }})
                        </a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="24" :sm="12" :md="3">
                    <div class="filter-label">{{ t('academic_year') }}</div>
                    <a-select v-model:value="filters.academic_year_id" allow-clear class="w-full" @change="reload">
                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="24" :sm="12" :md="3">
                    <div class="filter-label">{{ t('semester') }}</div>
                    <a-select v-model:value="filters.semester_id" allow-clear class="w-full" @change="reload">
                        <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="12" :md="3">
                    <div class="filter-label">{{ t('shift') }}</div>
                    <a-select v-model:value="filters.shift_id" allow-clear class="w-full" @change="reload">
                        <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">{{ s.name_kh || s.name }}</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="12" :md="3">
                    <div class="filter-label">{{ t('generation') }}</div>
                    <a-select v-model:value="filters.generation_id" allow-clear class="w-full" @change="reload">
                        <a-select-option v-for="g in generations" :key="g.id" :value="g.id">{{ g.name }}</a-select-option>
                    </a-select>
                </a-col>
            </a-row>
        </a-card>

        <!-- ── Summary Stats ── -->
        <a-row :gutter="16" class="mb-4" v-if="attendances.length > 0">
            <a-col :span="6">
                <a-card size="small" class="stat-card shadow-sm border-l-4 border-blue-500">
                    <a-statistic :title="t('total_records')" :value="attendances.length">
                        <template #prefix><HistoryOutlined /></template>
                    </a-statistic>
                </a-card>
            </a-col>
            <a-col :span="6">
                <a-card size="small" class="stat-card shadow-sm border-l-4 border-emerald-500">
                    <a-statistic :title="t('total_duration')" :value="totalDuration">
                        <template #prefix><ClockCircleOutlined /></template>
                    </a-statistic>
                </a-card>
            </a-col>
        </a-row>

        <!-- ── Official Khmer Header Style ── -->
        <div v-if="filters.teacher_id && attendances.length > 0" class="official-strip border-l-4 border-indigo-600 bg-white p-6 rounded-xl shadow-sm mb-4">
             <div class="flex flex-col items-center mb-6">
                 <h2 class="khmer-mool text-xl text-indigo-900 border-b-2 border-indigo-100 pb-2">
                    សម្រង់ម៉ោងគ្រូបង្រៀនប្រចាំខែ {{ dayjs(filters.month).format('MM') }} ឆ្នាំ {{ dayjs(filters.month).format('YYYY') }}
                 </h2>
             </div>
             <a-descriptions size="small" bordered :column="{ xs: 1, sm: 2, lg: 3 }">
                 <a-descriptions-item :label="t('teacher')"><span class="font-bold text-indigo-700">{{ selectedTeacher?.user_information?.full_name_kh }}</span></a-descriptions-item>
                 <a-descriptions-item :label="t('code')"><a-typography-text code>{{ selectedTeacher?.code }}</a-typography-text></a-descriptions-item>
                 <a-descriptions-item :label="t('degree')">{{ selectedTeacher?.degree || '---' }}</a-descriptions-item>
                 <a-descriptions-item :label="t('major')">{{ activeData?.major_degree_level?.major?.name }}</a-descriptions-item>
                 <a-descriptions-item :label="t('subject')">{{ activeData?.subject?.name }}</a-descriptions-item>
                 <a-descriptions-item :label="t('academic_year')">{{ activeData?.academic_year?.name }}</a-descriptions-item>
             </a-descriptions>
        </div>

            <a-table
                :columns="columns"
                :data-source="attendances"
                row-key="id"
                size="small"
                bordered
                :pagination="false"
                :scroll="{ x: 'max-content' }"
            >
                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters }">
                    <div class="p-2 flex flex-col gap-2">
                        <a-input
                            v-model:value="selectedKeys[0]"
                            :placeholder="t('search')"
                            @pressEnter="filters.search = selectedKeys[0]; reload(); confirm()"
                            class="mb-2"
                        />
                        <div class="flex justify-between">
                            <a-button type="primary" size="small" @click="filters.search = selectedKeys[0]; reload(); confirm()">{{ t('ok') }}</a-button>
                            <a-button size="small" @click="filters.search = ''; reload(); clearFilters(); confirm()">{{ t('reset') }}</a-button>
                        </div>
                    </div>
                </template>

                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'no'">{{ index + 1 }}</template>
                    <template v-if="column.key === 'date'">
                        <span class="text-xs font-medium">{{ dayjs(record.attendance_date).format('DD/MM/YYYY') }}</span>
                    </template>
                    <template v-if="column.key === 'teacher'">
                        <div class="flex items-center gap-2">
                            <a-avatar :size="24" :src="record.teacher.user_information?.avatar ? `/storage/${record.teacher.user_information.avatar}` : null" />
                            <span class="text-xs font-bold">{{ highlightSearch(record.teacher.user_information?.full_name_kh) }}</span>
                        </div>
                    </template>
                    <template v-if="column.key === 'subject'">
                        <span class="text-xs text-gray-600">{{ record.subject?.name }}</span>
                    </template>
                    <template v-if="column.key === 'lesson_content'">
                        <div class="flex flex-col">
                            <a-tag v-if="record.teaching_type === 'online'" color="blue" class="w-fit scale-75 origin-left mb-1">
                                <template #icon><DesktopOutlined /></template> ONLINE
                            </a-tag>
                            <a-tag v-else color="green" class="w-fit scale-75 origin-left mb-1">
                                <template #icon><TeamOutlined /></template> IN-CLASS
                            </a-tag>
                            <span class="text-xs">{{ highlightSearch(record.lesson_content) }}</span>
                        </div>
                    </template>
                    <template v-if="column.key === 'time'">
                        <a-tag class="m-0 border-none bg-indigo-50 text-indigo-600 font-mono text-[10px]">
                            {{ record.start_time.substring(0, 5) }} - {{ record.end_time.substring(0, 5) }}
                        </a-tag>
                    </template>
                    <template v-if="column.key === 'duration'">
                        <span class="text-xs font-bold text-gray-500">{{ record.duration_formatted }}</span>
                    </template>
                    <template v-if="column.key === 'action'">
                        <div class="flex gap-2 justify-center">
                           
                            <BtnEdit @click="editRecord(record)"/>
                            <BtnDelete @confirm="deleteRecord(record.id)" />
                        </div>
                    </template>
                </template>
            </a-table>

        <!-- ADD/EDIT MODAL -->
        <a-modal v-model:open="isAddModalVisible" :title="isEditing ? t('edit_record') : t('add_new_record')" @ok="handleOk" :confirmLoading="isSubmitting" width="700px" class="rounded-xl overflow-hidden">
            <a-form layout="vertical" class="p-4">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('teacher')" required>
                            <a-select v-model:value="addForm.teacher_id" show-search block>
                                <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                                    {{ t.user_information?.full_name_kh }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('subject')" required>
                            <a-select v-model:value="addForm.subject_id" show-search block>
                                <a-select-option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('date')" required>
                            <a-date-picker v-model:value="addForm.attendance_date" block />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('start_time')" required>
                            <a-time-picker v-model:value="addForm.start_time" format="HH:mm" block />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('end_time')" required>
                            <a-time-picker v-model:value="addForm.end_time" format="HH:mm" block />
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item :label="t('teaching_type')">
                            <a-radio-group v-model:value="addForm.teaching_type" button-style="solid">
                                <a-radio-button value="in-class">IN-CLASS</a-radio-button>
                                <a-radio-button value="online">ONLINE</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item :label="t('lesson_content')" required>
                            <a-textarea v-model:value="addForm.lesson_content" :rows="3" placeholder="Explain what was taught..." />
                        </a-form-item>
                    </a-col>
                </a-row>
                
                <a-divider orientation="left"><span class="text-xs text-gray-400">Class Information (Auto-filled from filter)</span></a-divider>
                
                <a-row :gutter="12">
                    <a-col :span="8">
                        <a-form-item :label="t('major')">
                            <a-select v-model:value="addForm.major_degree_level_id" block>
                                <a-select-option v-for="m in majors" :key="m.id" :value="m.id">{{ m.major?.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('academic_year')">
                             <a-select v-model:value="addForm.academic_year_id" block>
                                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                         <a-form-item :label="t('shift')">
                             <a-select v-model:value="addForm.shift_id" block>
                                <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">{{ s.name_kh || s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

