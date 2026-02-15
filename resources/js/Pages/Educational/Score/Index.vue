<template>
    <AuthenticatedLayout header-title="បញ្ចូលពិន្ទុសិស្ស (Student Grading)">
        <div class="score-page" :style="{ background: token.colorBgLayout }">
            <a-tabs v-model:activeKey="activeTab" class="premium-tabs">
                <!-- GRADING TAB -->
                <a-tab-pane key="grading" tab="បញ្ជូលពិន្ទុ (Student Grading)">
                    <div class="tab-container">
                        <!-- FILTER CARD -->
                        <div class="filter-card" data-aos="fade-down" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                            <a-form layout="vertical">
                                <a-row :gutter="16">     
                                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                                        <a-form-item label="ឆ្នាំសិក្សា" required>
                                            <a-select v-model:value="filters.academic_year_id" class="w-full" @change="handleYearChange">
                                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                                        <a-form-item label="ឆមាស" required>
                                            <a-select v-model:value="filters.semester_id" class="w-full" placeholder="ជ្រើសឆមាស" @change="reload">
                                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                                        <a-form-item label="ជំនាន់ (Generation)">
                                            <a-select v-model:value="filters.generation_id" class="w-full" allowClear @change="reload">
                                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.generations }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="4" :lg="4">
                                        <a-form-item label="ជំនាញ (Major)" required>
                                            <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                                        <a-form-item label="ឆ្នាំសិក្សា (Level)">
                                            <a-radio-group v-model:value="filters.year_level" button-style="solid" class="w-full" @change="reload">
                                                <a-radio-button value="">All</a-radio-button>
                                                <a-radio-button v-for="n in 4" :key="n" :value="String(n)">{{ n }}</a-radio-button>
                                            </a-radio-group>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                                        <a-form-item label="វេន (Shift)">
                                            <a-select v-model:value="filters.shift_id" class="w-full" allowClear @change="reload">
                                                <a-select-option v-for="s in dropdowns.shifts" :key="s.id" :value="s.id">{{ s.name_kh }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="6" :lg="3">
                                        <a-form-item label="មុខវិជ្ជា (Subject)" required>
                                            <a-select v-model:value="filters.subject_id" show-search class="w-full" @change="reload">
                                                <a-select-option v-for="s in dropdowns.subjects" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :md="6" :lg="2">    
                                        <a-form-item label=" ">
                                            <a-button type="primary" danger @click="downloadPdf" :disabled="!filters.subject_id" block>
                                                <template #icon><FilePdfOutlined /></template> PDF
                                            </a-button>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :md="6" :lg="2">    
                                        <a-form-item label=" ">
                                            <a-button type="default" @click="() => router.get(route('educational.attendance.index'), filters)" block>
                                                <template #icon><UserOutlined /></template> វត្តមាន
                                            </a-button>
                                        </a-form-item>
                                    </a-col>
                                </a-row>
                            </a-form>
                        </div>

                        <!-- INFO STRIP -->
                        <div class="filters-info" v-if="filters.academic_year_id && filters.major_id" :style="{ background: isDarkMode ? token.colorFillSecondary : '#eff6ff', color: isDarkMode ? token.colorText : '#1e40af' }">
                            <a-space split>
                                <span><CalendarOutlined /> {{ selectedNames.academic_year_name }}</span>
                                <span><BookOutlined /> {{ selectedNames.major_name }}</span>
                                <span><UsergroupAddOutlined /> {{ filters.year_level || 'គ្រប់ឆ្នាំ' }}</span>
                                <span><FieldTimeOutlined /> {{ selectedNames.shift_name }}</span>
                                <span class="font-bold" :style="{ color: isDarkMode ? token.colorInfoText : '#2563eb' }">{{ selectedNames.subject_name }}</span>
                            </a-space>
                            <div class="dash-btns">
                                <a-dropdown>
                                    <template #overlay>
                                        <a-menu>
                                            <a-menu-item key="dashboard" @click="() => router.get(route('educational.scores.dashboard'))">
                                                <DashboardOutlined /> Dashboard (តារាងសង្ខេប)
                                            </a-menu-item>
                                            <a-menu-item key="total" @click="goToMajorTotal" :disabled="!filters.academic_year_id || !filters.semester_id || !filters.major_id">
                                                <TableOutlined /> Total Score (តារាងសរុប)
                                            </a-menu-item>
                                            <a-menu-item key="gpa" @click="() => router.get(route('educational.scores.major-gpa.index'))">
                                                <LineChartOutlined /> Major GPA (មធ្យមភាគ GPA)
                                            </a-menu-item>
                                            <a-menu-divider />
                                            <a-menu-item key="subjects" @click="() => router.get(route('educational.major-subjects.index'))">
                                                <BookOutlined /> Subject Management (គ្រប់គ្រងមុខវិជ្ជា)
                                            </a-menu-item>
                                            <a-menu-item key="attendance" @click="() => router.get(route('educational.attendance.index'), filters)">
                                                <UserOutlined /> Attendance Management (វត្តមានសិស្ស)
                                            </a-menu-item>
                                        </a-menu>
                                    </template>
                                    <a-button type="primary" class="premium-btn">
                                        មឺនុយសកម្មភាព (Menu) <DownOutlined />
                                    </a-button>
                                </a-dropdown>
                            </div>
                        </div>

                        <!-- MAIN TABLE -->
                        <div v-if="!filters.academic_year_id || !filters.major_id || !filters.subject_id || !filters.semester_id" class="empty-state">
                            <a-empty description="សូមជ្រើសរើស ឆ្នាំសិក្សា ឆមាស ជំនាញ និង មុខវិជ្ជា ដើម្បីបញ្ចូលពិន្ទុ" />
                        </div>
                        <a-table v-else 
                            :dataSource="localStudents" 
                            :columns="columns" 
                            :loading="isLoading" 
                            rowKey="enrollment_id"
                            bordered 
                            :pagination="false" 
                            :scroll="{ x: 'max-content' }"
                            class="grading-table"
                            :style="{ background: token.colorBgContainer }">
                            
                            <template #headerCell="{ column }">
                                <template v-if="column.dataIndex === 'name'">
                                    <div class="flex flex-col gap-2">
                                        <span>ឈ្មោះសិស្ស</span>
                                        <a-input v-model:value="filters.search" placeholder="Search..." size="small" @pressEnter="reload" allowClear />
                                    </div>
                                </template>
                                <template v-if="column.isScore">
                                    <div class="text-center">
                                        <div class="font-bold">{{ column.title }}</div>
                                        <div class="text-[10px]" :style="{ color: token.colorPrimary }">{{ column.maxScore }}pt ({{ column.weight }}%)</div>
                                    </div>
                                </template>
                            </template>

                            <template #bodyCell="{ column, record }">
                                <template v-if="column.dataIndex === 'name'">
                                    <a-space>
                                        <a-avatar :src="record.avatar ? `/storage/${record.avatar}` : undefined" :style="{ background: token.colorFillSecondary }">{{ record.name.charAt(0) }}</a-avatar>
                                        <div>
                                            <div class="font-bold" :style="{ color: token.colorTextHeading }">{{ record.name }}</div>
                                            <div class="text-xs" :style="{ color: token.colorTextDescription }">{{ record.code }}</div>
                                        </div>
                                    </a-space>
                                </template>
                                <template v-else-if="column.isScore">
                                    <div class="score-input-wrapper">
                                        <a-input-number v-model:value="record[`type_${column.typeId}`].value" 
                                            class="w-full text-center score-input"
                                            :min="0" :max="column.maxScore" :controls="false" placeholder="0"
                                            @blur="handleSave(record, column.typeId)" />
                                    </div>
                                </template>
                                <template v-else-if="column.dataIndex === 'total'">
                                    <div class="text-center">
                                        <div class="text-lg font-bold" :style="{ color: token.colorPrimary }">{{ record.total }}</div>
                                        <a-tag color="purple">Rank {{ record.rank }}</a-tag>
                                    </div>
                                </template>
                            </template>
                        </a-table>
                    </div>
                </a-tab-pane>

                <!-- CONFIG TAB -->
                <a-tab-pane key="config" tab="ការកំណត់ពិន្ទុ (Configuration)">
                    <div class="config-section" data-aos="fade-up" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                        <div class="section-header">
                            <h3 class="font-moul" :style="{ color: token.colorTextHeading }"><SettingOutlined /> ប្រភេទពិន្ទុ (Score Types)</h3>
                            <a-button type="primary" @click="showScoreTypeModal()" class="premium-btn">
                                <PlusOutlined /> បង្កើតប្រភេទថ្មី
                            </a-button>
                        </div>

                        <a-table :dataSource="score_types" :columns="scoreTypeColumns" rowKey="id" :pagination="false" class="premium-table">
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'action'">
                                    <a-space>
                                        <a-button type="link" size="small" @click="showScoreTypeModal(record)"><EditOutlined /></a-button>
                                        <a-popconfirm title="តើអ្នកប្រាកដទេ?" @confirm="deleteScoreType(record.id)">
                                            <a-button type="link" danger size="small"><DeleteOutlined /></a-button>
                                        </a-popconfirm>
                                    </a-space>
                                </template>
                            </template>
                        </a-table>
                    </div>
                </a-tab-pane>
            </a-tabs>
        </div>

        <!-- MODALS -->
        <a-modal v-model:open="scoreTypeModal.visible" :title="scoreTypeModal.isEdit ? 'កែប្រែប្រភេទពិន្ទុ' : 'បង្កើតប្រភេទពិន្ទុថ្មី'" @ok="submitScoreType" class="modern-modal">
            <a-form layout="vertical">
                <a-form-item label="ឈ្មោះប្រភេទ (Score Type Name)" required>
                    <a-input v-model:value="scoreTypeModal.form.name" placeholder="ឧ. Final Exam, Midterm, Attendance..." />
                </a-form-item>
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ពិន្ទុអតិបរមា (Max)" required>
                            <a-input-number v-model:value="scoreTypeModal.form.max_score" :min="1" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="ទម្ងន់ % (Weight)" required>
                            <a-input-number v-model:value="scoreTypeModal.form.weight" :min="1" :max="100" class="w-full" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import { message } from 'ant-design-vue'
import { 
    SearchOutlined, FilePdfOutlined, DashboardOutlined, 
    PlusOutlined, EditOutlined, DeleteOutlined, SettingOutlined,
    CalendarOutlined, BookOutlined, UsergroupAddOutlined, FieldTimeOutlined,
    DownOutlined, TableOutlined, LineChartOutlined, UserOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import AOS from 'aos'
import 'aos/dist/aos.css'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    dropdowns: Object,
    filters: Object,
    score_types: Array,
})

const activeTab = ref('grading')

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})

const filters = ref({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : props.dropdowns.academicYears[0]?.id,
    generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_id: props.filters.major_id ? Number(props.filters.major_id) : null,
    subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : null,
    year_level: props.filters.year_level !== undefined ? String(props.filters.year_level) : '',
    shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
    search: props.filters.search ?? '',
})

const localStudents = ref([...props.data])
const isLoading = ref(false)

watch(() => props.data, v => (localStudents.value = [...v]))

const columns = computed(() => {
    const cols = [
        { title: 'អត្តលេខ / ឈ្មោះសិស្ស', dataIndex: 'name', width: 260, fixed: 'left' },
    ]
    props.dropdowns.scoreTypes.forEach(t => {
        cols.push({
            title: t.name,
            isScore: true,
            typeId: t.id,
            maxScore: t.max_score,
            weight: t.weight,
            width: 120,
            align: 'center',
        })
    })
    cols.push({
        title: 'សរុប / Rank',
        dataIndex: 'total',
        width: 140,
        fixed: 'right',
        align: 'center',
    })
    return cols
})

const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.index'), filters.value, {
        preserveState: true,
        preserveScroll: true,
        only: ['data', 'dropdowns', 'filters'],
        onFinish: () => (isLoading.value = false),
    })
}

const handleYearChange = () => {
    filters.value.semester_id = null
    reload()
}

const handleSave = async (record, typeId) => {
    try {
        await axios.post(route('educational.scores.upsert'), {
            student_enrollment_id: record.enrollment_id,
            subject_id: filters.value.subject_id,
            semester_id: filters.value.semester_id,
            score_type_id: typeId,
            score: record[`type_${typeId}`].value,
        })
        message.success({ content: 'រក្សាទុកជោគជ័យ', duration: 0.8 })
    } catch {
        message.error('មានបញ្ហាក្នុងការរក្សាទុក')
    }
}

const downloadPdf = () => {
    const params = new URLSearchParams(filters.value).toString()
    window.open(route('educational.scores.pdf') + '?' + params, '_blank')
}

const goToMajorTotal = () => {
    router.get(route('educational.scores.major-total.index'), {
        academic_year_id: filters.value.academic_year_id,
        semester_id: filters.value.semester_id,
        major_id: filters.value.major_id,
        year_level: filters.value.year_level,
        shift_id: filters.value.shift_id,
    })
}

// Score Type Management
const scoreTypeModal = reactive({
    visible: false,
    isEdit: false,
    id: null,
    form: { name: '', max_score: 100, weight: 10 }
})

const scoreTypeColumns = [
    { title: '#', dataIndex: 'id', key: 'id', width: 60 },
    { title: 'ឈ្មោះប្រភេទ (Score Type)', dataIndex: 'name', key: 'name' },
    { title: 'ពិន្ទុអតិបរមា (Max)', dataIndex: 'max_score', key: 'max_score' },
    { title: 'ទម្ងន់ % (Weight)', dataIndex: 'weight', key: 'weight' },
    { title: 'សកម្មភាព', key: 'action', width: 120, align: 'center' },
]

const showScoreTypeModal = (record = null) => {
    scoreTypeModal.isEdit = !!record
    scoreTypeModal.id = record?.id || null
    scoreTypeModal.form = {
        name: record?.name || '',
        max_score: record?.max_score || 100,
        weight: record?.weight || 10
    }
    scoreTypeModal.visible = true
}

const submitScoreType = () => {
    const url = scoreTypeModal.isEdit 
        ? route('educational.score-types.update', scoreTypeModal.id) 
        : route('educational.score-types.store')
    const method = scoreTypeModal.isEdit ? 'put' : 'post'
    
    router[method](url, scoreTypeModal.form, {
        onSuccess: () => {
            scoreTypeModal.visible = false
            message.success(scoreTypeModal.isEdit ? 'កែប្រែបានជោគជ័យ' : 'បានបង្កើតដោយជោគជ័យ')
        }
    })
}

const deleteScoreType = (id) => {
    router.delete(route('educational.score-types.destroy', id), {
        onSuccess: () => message.success('លុបបានជោគជ័យ')
    })
}

// Helpers
const findNameById = (list, id, key = 'name') => {
    if (!id || !Array.isArray(list)) return ''
    const item = list.find(i => i.id === Number(id))
    return item ? item[key] : ''
}

const selectedNames = computed(() => ({
    academic_year_name: findNameById(props.dropdowns?.academicYears, filters.value.academic_year_id),
    major_name: findNameById(props.dropdowns?.majors, filters.value.major_id),
    shift_name: findNameById(props.dropdowns?.shifts, filters.value.shift_id, 'name_kh'),
    subject_name: findNameById(props.dropdowns?.subjects, filters.value.subject_id),
}))

</script>

<style scoped>
.score-page { padding: 24px; min-height: 80vh; transition: background 0.3s ease; }
.tab-container { background: transparent; }

.filter-card {
    padding: 24px;
    border-radius: 20px;
    margin-bottom: 24px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.03);
    border: 1px solid;
}

.filters-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 24px;
    border-radius: 12px;
    margin-bottom: 24px;
}

.dash-btns { display: flex; gap: 12px; }

.grading-table {
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.score-input-wrapper { display: flex; justify-content: center; }
.score-input { border-radius: 8px; }

.config-section {
    padding: 32px;
    border-radius: 24px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.premium-btn { border-radius: 10px; height: 40px; }
.premium-table { border: 1px solid v-bind('token.colorBorderSecondary'); border-radius: 12px; }

.font-moul { font-family: 'Moul', serif; }
.w-full { width: 100%; }

:deep(.ant-tabs-nav) {
    background: v-bind('token.colorBgContainer') !important;
    padding: 4px 16px;
    border-radius: 16px;
    margin-bottom: 32px !important;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
    border: 1px solid v-bind('token.colorBorderSecondary');
}

:deep(.ant-tabs-tab-active) { font-weight: 800; }
:deep(.ant-input-number-handler-wrap) { display: none; }
</style>
