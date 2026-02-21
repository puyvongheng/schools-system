<template>
    <AuthenticatedLayout :header-title="$t('វត្តមានសិស្ស (Student Attendance)')">
  
            <div class="attendance-container">
                <!-- TOP HEADER -->
          

                      <a-page-header
        title="គ្រប់គ្រងវត្តមានសិស្ស"
        sub-title="តាមដាន និងកត់ត្រាវត្តមានប្រចាំមុខវិជ្ជា"
      >
        <template #extra>
                                 <a-date-picker v-model:value="form.date" format="YYYY-MM-DD" value-format="YYYY-MM-DD" class="modern-datepicker" @change="reload" />

        </template>
      </a-page-header>




                <!-- FILTERS -->
                <div class="filter-card" data-aos="fade-up" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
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
                                    <a-select v-model:value="filters.major_id" @change="handleMajorChange" placeholder="ជ្រើសរើសជំនាញ" block>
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
                                            academicYears.find(
                                            y => y.id === filters.academic_year_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />


                            <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆមាស: </span>
                                <span class="fw-bold">
                                     {{
                                            semesters.find(
                                            y => y.id === filters.semester_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />


                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំនាញ: </span>
                                <span class="fw-bold">
                                     {{
                                            majors.find(
                                            y => y.id === filters.major_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />

                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">វេនសិក្សា: </span>
                                <span class="fw-bold">
                                     {{
                                            shifts.find(
                                            y => y.id === filters.shift_id
                                            )?.name_kh || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />

                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">មុខវិជ្ជា: </span>
                                <span class="fw-bold">
                                     {{
                                            subjects.find(
                                            y => y.id === filters.subject_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />



                                

                                


                          

                            </div>
                            
                        </div>





                <!-- ATTENDANCE LIST -->
                <div v-if="students.length > 0" class="list-card" data-aos="fade-up" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                    <div class="list-header" :style="{ borderBottomColor: token.colorBorderSecondary }">
                        <span class="count-badge" :style="{ background: token.colorInfoBg, color: token.colorInfoText }">{{ students.length }} នាក់</span>
                        <div class="bulk-actions">
                            <a-button type="link" @click="setAllStatus('present')">វត្តមានទាំងអស់</a-button>
                            <a-divider type="vertical" />
                            <a-button type="primary" class="premium-btn" @click="submitAttendance">
                                <SaveOutlined /> រក្សាទុក
                            </a-button>
                        </div>
                    </div>

                    <a-table :dataSource="attendanceData" :columns="columns" :pagination="false" class="modern-table">
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'student'">
                                <div class="student-info">
                                    <a-avatar :src="record.avatar" size="large" :style="{ background: token.colorFillSecondary }">{{ record.full_name_kh.charAt(0) }}</a-avatar>
                                    <div class="name-wrap">
                                        <span class="kh-name" :style="{ color: token.colorTextHeading }">{{ record.full_name_kh }}</span>
                                        <span class="code" :style="{ color: token.colorTextDescription }">{{ record.code }}</span>
                                    </div>
                                </div>
                            </template>
                            <template v-if="column.key === 'status'">
                                <a-radio-group v-model:value="record.status" button-style="solid" size="small" class="status-group">
                                    <a-radio-button value="present" class="status-present">វត្តមាន</a-radio-button>
                                    <a-radio-button value="late" class="status-late">យឺត</a-radio-button>
                                    <a-radio-button value="absent" class="status-absent">អវត្តមាន</a-radio-button>
                                    <a-radio-button value="excused" class="status-excused">ច្បាប់</a-radio-button>
                                </a-radio-group>
                            </template>
                            <template v-if="column.key === 'remarks'">
                                <a-input v-model:value="record.remarks" placeholder="សម្គាល់..." class="minimal-input" :style="{ background: isDarkMode ? token.colorFillTertiary : token.colorFillSecondary }" />
                            </template>
                        </template>
                    </a-table>
                </div>

                <div v-else class="empty-state">
                    <a-empty>
                        <template #description>
                            <span v-if="!filters.academic_year_id || !filters.major_id">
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
import { ref, reactive, watch, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { SaveOutlined, CalendarOutlined } from '@ant-design/icons-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'
import dayjs from 'dayjs'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'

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

const activeTab = ref('list')
const attendanceData = ref([])

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ?? null,
    semester_id:      props.filters.semester_id      ?? null,
    major_id:         props.filters.major_id         ?? null,
    subject_id:       props.filters.subject_id       ?? null,
    shift_id:         props.filters.shift_id         ?? null,
    year_level:       props.filters.year_level       ?? null,
})
const form = reactive({
    date: props.filters.date || dayjs().format('YYYY-MM-DD')
})

onMounted(() => {
    AOS.init({ duration: 800, once: true })
    initAttendanceData()
})

const initAttendanceData = () => {
    attendanceData.value = props.students.map(s => {
        const enrollment = s.enrollments && s.enrollments.length > 0 ? s.enrollments[0] : null
        const existing   = s.attendances && s.attendances.length > 0 ? s.attendances[0] : null
        return {
            student_id:            s.id,                            // display only
            student_enrollment_id: enrollment?.id ?? null,          // sent to backend
            code:             s.code,
            full_name_kh:     s.user_information?.full_name_kh ?? '—',
            avatar:           s.user_information?.avatar ? `/storage/${s.user_information.avatar}` : null,
            status:           existing ? existing.status : 'present',
            remarks:          existing ? existing.remarks : ''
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
            major_id:         newFilters.major_id         ?? null,
            subject_id:       newFilters.subject_id       ?? null,
            shift_id:         newFilters.shift_id         ?? null,
            year_level:       newFilters.year_level       ?? null,
        })
        // Keep form.date in sync too
        if (newFilters.date && newFilters.date !== form.date) {
            form.date = newFilters.date
        }
    },
    { deep: true }
)

const reload = (options = {}) => {
    router.get(
        route('educational.attendance.index'),
        { ...filters, date: form.date },
        {
            // Don't preserve state for date/subject changes — we need fresh attendance data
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

const submitAttendance = () => {
    if (!filters.subject_id) return message.warning('សូមជ្រើសរើសមុខវិជ្ជា')
    
    router.post(route('educational.attendance.store'), {
        date: form.date,
        subject_id: filters.subject_id,
        attendances: attendanceData.value
    }, {
        onSuccess: () => message.success('រក្សាទុកបានជោគជ័យ')
    })
}

const columns = [
    { title: 'សិស្ស (Student)', key: 'student', width: 300 },
    { title: 'ស្ថានភាព (Status)', key: 'status', width: 400, align: 'center' },
    { title: 'សម្គាល់ (Remarks)', key: 'remarks' }
]

</script>
