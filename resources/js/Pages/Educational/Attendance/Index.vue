<template>
    <AuthenticatedLayout :header-title="$t('វត្តមានសិស្ស (Student Attendance)')">
  
            <div class="attendance-container">
                <!-- TOP HEADER -->
          

                      <a-page-header
        title="គ្រប់គ្រងវត្តមានសិស្ស"
        sub-title="តាមដាន និងកត់ត្រាវត្តមានប្រចាំមុខវិជ្ជា"
      >
        <template #extra>
            <a-space>
                <a-date-picker v-model:value="form.month" picker="month" format="YYYY-MM" value-format="YYYY-MM" class="modern-datepicker" @change="reload" />
                <a-space v-if="students.length > 0">
                    <PdfExporter :pdfUrl="exportPdfUrl">
                        <template #button-label><span>PDF</span></template>
                    </PdfExporter>
                    <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                        <template #button-label><span>Excel</span></template>
                    </PdfExporter>
                    <PdfExporter :pdfUrl="exportCsvUrl" :show-drawer="false">
                        <template #button-label><span>CSV</span></template>
                    </PdfExporter>
                </a-space>
            </a-space>
        </template>
      </a-page-header>




                <!-- FILTERS -->
                <div class="filter-card" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                    <a-form layout="vertical">
                        <a-row :gutter="16">
                            <a-col :xs="24" :sm="12" :md="6">
                                <a-form-item label="ឆ្នាំសិក្សា">
                                    <a-select v-model:value="filters.academic_year_id" @change="handleYearChange" placeholder="ជ្រើសរើសឆ្នាំសិក្សា" block>
                                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="6">
                                <a-form-item label="ឆមាស">
                                    <a-select v-model:value="filters.semester_id" @change="reload" placeholder="ជ្រើសរើសឆមាស" block>
                                        <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="6">
                                <a-form-item label="ជំនាញ">
                                    <a-select v-model:value="filters.major_degree_level_id" @change="handleMajorChange" placeholder="ជ្រើសរើសជំនាញ" block>
                                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="6">
                                <a-form-item label="វេនសិក្សា">
                                    <a-select v-model:value="filters.shift_id" @change="reload" placeholder="គ្រប់វេន" allow-clear block>
                                        <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">{{ s.name_kh || s.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                        </a-row>
                        <a-row :gutter="16">
                            <a-col :xs="24" :sm="24" :md="12">
                                <a-form-item label="មុខវិជ្ជា">
                                    <a-select v-model:value="filters.subject_id" @change="reload" placeholder="ជ្រើសរើសមុខវិជ្ជា" block>
                                        <a-select-option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-form>
                </div>





                
                     <div class="mb-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆ្នាំសិក្សា: </span>
                                 <span class="fw-bold">
                                     {{
                                            academicYears?.find(
                                            y => String(y.id) === String(filters.academic_year_id)
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />


                            <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆមាស: </span>
                                <span class="fw-bold">
                                     {{
                                            semesters?.find(
                                            y => String(y.id) === String(filters.semester_id)
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />


                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំនាញ: </span>
                                <span class="fw-bold">
                                     {{
                                            majors?.find(
                                            y => String(y.id) === String(filters.major_degree_level_id)
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />

                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">វេនសិក្សា: </span>
                                <span class="fw-bold">
                                     {{
                                            shifts?.find(
                                            y => String(y.id) === String(filters.shift_id)
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />

                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">មុខវិជ្ជា: </span>
                                <span class="fw-bold">
                                     {{
                                            subjects?.find(
                                            y => String(y.id) === String(filters.subject_id)
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />



                                

                                


                          

                            </div>
                            
                        </div>





                <!-- ATTENDANCE LIST -->
                <div v-if="students.length > 0" class="list-card" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                    <div class="list-header" :style="{ borderBottomColor: token.colorBorderSecondary }">
                        <span class="count-badge" :style="{ background: token.colorInfoBg, color: token.colorInfoText }">{{ students.length }} នាក់</span>
                        <div class="bulk-actions flex items-center gap-2">
                            <span v-if="isSaving" class="text-green-600 font-medium">
                                <a-spin size="small" /> កំពុងរក្សាទុក...
                            </span>
                        </div>
                    </div>

                    <a-table :dataSource="attendanceData" :columns="columns" :pagination="false" class="modern-table" :scroll="{ x: 'max-content' }" size="small" bordered>
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'student'">
                                <div class="student-info" style="min-width: 250px;">
                                    <a-avatar :src="record.avatar" size="default" :style="{ background: token.colorFillSecondary }">{{ record.full_name_kh.charAt(0) }}</a-avatar>
                                    <div class="name-wrap" style="margin-left: 8px;">
                                        <b class="kh-name" :style="{ color: token.colorTextHeading }">{{ record.full_name_kh }}</b>
                                        <div class="code" style="font-size: 0.8em;" :style="{ color: token.colorTextDescription }">{{ record.code }}</div>
                                    </div>
                                </div>
                            </template>
                            
                            <!-- Total Column -->
                            <template v-else-if="column.key === 'total'">
                                <div class="flex flex-col gap-1 text-xs">
                                    <a-tag color="success" style="margin: 2px 0;">
                                        វត្តមាន: {{ countStatus(record, 'present') }}
                                    </a-tag>
                                    <a-tag color="error" style="margin: 2px 0;">
                                        អវត្តមាន: {{ countStatus(record, 'absent') }}
                                    </a-tag>
                                    <a-tag color="warning" style="margin: 2px 0;">
                                        យឺត: {{ countStatus(record, 'late') }}
                                    </a-tag>
                                    <a-tag color="processing" style="margin: 2px 0;">
                                        ច្បាប់: {{ countStatus(record, 'excused') }}
                                    </a-tag>
                                </div>
                            </template>

                            <!-- Date Columns -->
                            <template v-else>
                                <a-popover trigger="click" placement="bottom">
                                    <template #content>
                                        <a-button size="small" type="text" @click="setDayStatus(record, column.key, 'present')">វត្តមាន (P)</a-button><br>
                                        <a-button size="small" type="text" danger @click="setDayStatus(record, column.key, 'absent')">អវត្តមាន (A)</a-button><br>
                                        <a-button size="small" type="text" style="color:#faad14" @click="setDayStatus(record, column.key, 'late')">យឺត (L)</a-button><br>
                                        <a-button size="small" type="text" style="color:#1890ff" @click="setDayStatus(record, column.key, 'excused')">ច្បាប់ (E)</a-button><br>
                                        <a-divider style="margin: 4px 0" />
                                        <a-button size="small" type="text" @click="setDayStatus(record, column.key, 'none')">មិនកំណត់</a-button>
                                    </template>
                                    <div class="cursor-pointer text-center font-bold p-1 rounded" :class="getStatusClass(record.days[column.key])" style="min-width: 30px;">
                                        {{ getStatusChar(record.days[column.key]) }}
                                    </div>
                                </a-popover>
                            </template>
                        </template>
                    </a-table>
                </div>

                <div v-else class="empty-state">
                    <a-empty>
                        <template #description>
                            <span v-if="!filters.academic_year_id || !filters.major_degree_level_id">
                                សូមជ្រើសរើស <strong>ឆ្នាំសិក្សា</strong> និង <strong>ជំនាញ</strong> ដើម្បីមើលបញ្ជីឈ្មោះសិស្ស
                            </span>
                            <span v-else>
                                រកមិនឃើញសិស្សសម្រាប់លក្ខខណ្ឌដែលបានជ្រើស
                            </span>
                        </template>
                    </a-empty>
                </div>
            </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, watch, onMounted, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { SaveOutlined, CalendarOutlined } from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import PdfExporter from '@/Pages/components/PdfExporter.vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    students: Array,
    academicYears: Array,
    semesters: Array,
    majors: Array,
    subjects: Array,
    shifts: Array,
    filters: Object
})

const getCleanQueryString = () => {
    const params = new URLSearchParams()
    if (filters.academic_year_id) params.append('academic_year_id', filters.academic_year_id)
    if (filters.semester_id)      params.append('semester_id',      filters.semester_id)
    if (filters.major_degree_level_id) params.append('major_degree_level_id', filters.major_degree_level_id)
    if (filters.subject_id)       params.append('subject_id',       filters.subject_id)
    if (filters.shift_id)         params.append('shift_id',         filters.shift_id)
    if (filters.year_level)       params.append('year_level',       filters.year_level)
    if (form.month)               params.append('month',            form.month)
    return params.toString()
}

const exportPdfUrl = computed(() => `/educational/attendance/export/pdf?${getCleanQueryString()}`)
const exportXlsUrl = computed(() => `/educational/attendance/export/excle?${getCleanQueryString()}`)
const exportCsvUrl = computed(() => `/educational/attendance/export/csv?${getCleanQueryString()}`)

const activeTab = ref('list')
const attendanceData = ref([])
const isSaving = ref(false)

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id:      props.filters.semester_id      ? Number(props.filters.semester_id)      : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    subject_id:       props.filters.subject_id       ? Number(props.filters.subject_id)       : null,
    shift_id:         props.filters.shift_id         ? Number(props.filters.shift_id)         : null,
    year_level:       props.filters.year_level       ? Number(props.filters.year_level)       : null,
})
const form = reactive({
    month: props.filters.month || dayjs().format('YYYY-MM')
})

onMounted(() => {
    initAttendanceData()
})

const initAttendanceData = () => {
    attendanceData.value = props.students.map(s => {
        const enrollment = s.enrollments && s.enrollments.length > 0 ? s.enrollments[0] : null
        
        const daysObj = {}
        if (s.attendances && s.attendances.length > 0) {
            s.attendances.forEach(att => {
                const fDate = dayjs(att.attendance_date).format('YYYY-MM-DD');
                daysObj[fDate] = att.status;
            });
        }

        return {
            student_id:            s.id,                            // display only
            student_enrollment_id: enrollment?.id ?? null,          // sent to backend
            code:             s.code,
            full_name_kh:     s.user_information?.full_name_kh ?? '—',
            avatar:           s.user_information?.avatar ? `/storage/${s.user_information.avatar}` : null,
            days:             daysObj
        }
    })
}

// \u2500\u2500\u2500 Watchers \u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500
// Deep watch: fires even if Inertia patches the same array reference
watch(
    () => props.students,
    () => { initAttendanceData() },
    { deep: true }
)

// Since preserveState:false resets component state, re-sync filters from server response
watch(
    () => props.filters,
    (newFilters) => {
        if (!newFilters) return
        Object.assign(filters, {
            academic_year_id: newFilters.academic_year_id ?? null,
            semester_id:      newFilters.semester_id      ?? null,
            major_degree_level_id: newFilters.major_degree_level_id ?? null,
            subject_id:       newFilters.subject_id       ?? null,
            shift_id:         newFilters.shift_id         ?? null,
            year_level:       newFilters.year_level       ?? null,
        })
        // Keep form.month in sync too
        if (newFilters.month && newFilters.month !== form.month) {
            form.month = newFilters.month
        }
    },
    { deep: true }
)

const reload = (options = {}) => {
    router.get(
        route('educational.attendance.index'),
        { ...filters, month: form.month },
        {
            // Don't preserve state for date/subject changes
            preserveState: false,
            preserveScroll: true,
            ...options,
        }
    )
}

const handleYearChange = () => {
    filters.semester_id = null
    reload()
}

const handleMajorChange = () => {
    filters.subject_id = null
    reload()
}

const setAllStatus = (status) => {
    attendanceData.value.forEach(row => row.status = status)
}

let debounceTimer = null;
const submitAttendance = () => {
    if (!filters.subject_id) return message.warning('សូមជ្រើសរើសមុខវិជ្ជា')
    
    isSaving.value = true
    
    if (debounceTimer) clearTimeout(debounceTimer);
    
    debounceTimer = setTimeout(() => {
        router.post(route('educational.attendance.store'), {
            month: form.month,
            subject_id: filters.subject_id,
            attendances: attendanceData.value
        }, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                isSaving.value = false
                message.success('បានរក្សាទុក!', 1)
            },
            onError: () => {
                isSaving.value = false
                message.error('មានបញ្ហាក្នុងការរក្សាទុក')
            }
        })
    }, 800); // Wait 800ms before sending to server to prevent lag
}



const columns = computed(() => {
    const cols = [
        { title: 'ឈ្មោះសិស្ស', key: 'student', fixed: 'left', width: 250 },
    ];

    if (!form.month) return cols;

    try {
        const startObj = dayjs(form.month, 'YYYY-MM').startOf('month');
        const endObj = startObj.endOf('month');
        const daysInMonth = endObj.date();

        for (let i = 1; i <= daysInMonth; i++) {
            const fullDate = startObj.date(i).format('YYYY-MM-DD');
            const displayDate = startObj.date(i).format('DD/MM');
            cols.push({
                title: displayDate,
                key: fullDate,
                width: 60,
                align: 'center'
            });
        }
    } catch (e) {
        console.error("Date format error:", e);
    }

    cols.push({ title: 'សរុប (Total)', key: 'total', width: 120, fixed: 'right' });
    return cols;
});

const countStatus = (record, status) => Object.values(record.days).filter(s => s === status).length

const setDayStatus = (record, dateKey, status) => {
    record.days[dateKey] = status;
    submitAttendance(); // Auto save on change
}

const getStatusChar = (status) => {
    switch (status) {
        case 'present': return '✓';
        case 'absent': return 'A';
        case 'late': return 'L';
        case 'excused': return 'E';
        default: return '-';
    }
}

const getStatusClass = (status) => {
    switch (status) {
        case 'present': return 'text-green-600 bg-green-50';
        case 'absent': return 'text-red-600 bg-red-50';
        case 'late': return 'text-yellow-600 bg-yellow-50';
        case 'excused': return 'text-blue-600 bg-blue-50';
        default: return 'text-gray-300';
    }
}

</script>
