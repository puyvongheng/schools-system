<template>
    <AuthenticatedLayout :header-title="$t('វត្តមានសិស្ស (Student Attendance)')">
        <div class="attendance-page" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1" :style="{ background: isDarkMode ? 'rgba(59, 130, 246, 0.05)' : 'rgba(59, 130, 246, 0.1)' }"></div>
            <div class="glow-orb orb-2" :style="{ background: isDarkMode ? 'rgba(139, 92, 246, 0.04)' : 'rgba(139, 92, 246, 0.08)' }"></div>

            <div class="attendance-container">
                <!-- TOP HEADER -->
                <div class="main-header" data-aos="fade-down">
                    <div class="header-left">
                        <h1 class="font-moul text-2xl" :style="{ color: token.colorPrimary }">គ្រប់គ្រងវត្តមានសិស្ស</h1>
                        <p :style="{ color: token.colorTextDescription }">តាមដាន និងកត់ត្រាវត្តមានប្រចាំមុខវិជ្ជា</p>
                    </div>
                    <div class="header-right">
                        <a-date-picker v-model:value="form.date" format="YYYY-MM-DD" value-format="YYYY-MM-DD" class="modern-datepicker" @change="reload" />
                    </div>
                </div>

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
                                        <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">{{ s.name_kh }}</a-select-option>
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
                    <a-empty description="សូមជ្រើសរើសតម្រងដើម្បីមើលបញ្ជីឈ្មោះសិស្ស" />
                </div>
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

const filters = reactive({ ...props.filters })
const form = reactive({
    date: props.filters.date || dayjs().format('YYYY-MM-DD')
})

onMounted(() => {
    AOS.init({ duration: 800, once: true })
    initAttendanceData()
})

const initAttendanceData = () => {
    attendanceData.value = props.students.map(s => {
        const existing = s.attendances && s.attendances.length > 0 ? s.attendances[0] : null
        return {
            student_id: s.id,
            code: s.code,
            full_name_kh: s.user_information?.full_name_kh,
            avatar: s.user_information?.avatar ? `/storage/${s.user_information.avatar}` : null,
            status: existing ? existing.status : 'present',
            remarks: existing ? existing.remarks : ''
        }
    })
}

watch(() => props.students, () => {
    initAttendanceData()
})

const reload = () => {
    router.get(route('educational.attendance.index'), { ...filters, date: form.date }, { preserveState: true, preserveScroll: true })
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

<style scoped>
.attendance-page { min-height: 100vh; padding: 40px; position: relative; overflow: hidden; transition: background 0.3s ease; }
.glow-orb { position: absolute; border-radius: 50%; filter: blur(100px); z-index: 0; }
.orb-1 { width: 400px; height: 400px; top: -100px; right: -100px; opacity: 0.5; }
.orb-2 { width: 500px; height: 500px; bottom: -150px; left: -150px; opacity: 0.5; }

.attendance-container { position: relative; z-index: 1; max-width: 1200px; margin: 0 auto; }
.main-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }

.filter-card { padding: 25px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.03); margin-bottom: 30px; border: 1px solid; }
.list-card { border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.03); border: 1px solid; overflow: hidden; }

.list-header { padding: 20px 25px; border-bottom: 2px solid; display: flex; justify-content: space-between; align-items: center; }
.count-badge { padding: 5px 15px; border-radius: 20px; font-weight: 700; font-size: 14px; }

.student-info { display: flex; align-items: center; gap: 15px; }
.name-wrap { display: flex; flex-direction: column; }
.kh-name { font-weight: 700; }
.code { font-size: 12px; margin-top: 2px; }

.modern-datepicker { height: 45px; border-radius: 12px; width: 220px; }
.premium-btn { border-radius: 12px; height: 40px; font-weight: 600; padding: 0 25px; }

.minimal-input { border-radius: 8px; border: none; }

.status-group { display: flex; gap: 4px; }
:deep(.ant-radio-button-wrapper) { border-radius: 8px !important; border: 1px solid v-bind('token.colorBorderSecondary') !important; }
:deep(.ant-radio-button-wrapper:not(:first-child)::before) { display: none; }

.status-present :deep(&.ant-radio-button-wrapper-checked) { background: #10b981 !important; border-color: #10b981 !important; color: white !important; }
.status-late :deep(&.ant-radio-button-wrapper-checked) { background: #f59e0b !important; border-color: #f59e0b !important; color: white !important; }
.status-absent :deep(&.ant-radio-button-wrapper-checked) { background: #ef4444 !important; border-color: #ef4444 !important; color: white !important; }
.status-excused :deep(&.ant-radio-button-wrapper-checked) { background: #3b82f6 !important; border-color: #3b82f6 !important; color: white !important; }

.empty-state { margin-top: 100px; text-align: center; }
.font-moul { font-family: 'Moul', serif; }

@media (max-width: 768px) {
    .attendance-page { padding: 20px; }
    .main-header { flex-direction: column; align-items: flex-start; gap: 15px; }
    .modern-datepicker { width: 100%; }
}
</style>
