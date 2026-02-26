<template>
    <AuthenticatedLayout :header-title="$t('បញ្ចូលពិន្ទុសិស្ស (Student Grading)')">
            <a-card :bordered="false" >
                <!-- Header Section -->
                <template #title>
                    <a-space direction="vertical" size="small">
                        <a-typography-title :level="2" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                            ការបញ្ចូលពិន្ទុសិស្ស
                        </a-typography-title>
                        <a-typography-text type="secondary">
                            គ្រប់គ្រងការបញ្ចូលពិន្ទុ កែប្រែ និងពិនិត្យលទ្ធផលសិក្សាតាមមុខវិជ្ជា
                        </a-typography-text>
                    </a-space>
                </template>

                <template #extra>
                    <a-space>
                        <a-button type="primary" danger @click="downloadPdf" :disabled="!filters.subject_id" shape="round">
                            <template #icon><FilePdfOutlined /></template> ទាញយក PDF
                        </a-button>
                        <a-dropdown>
                            <template #overlay>
                                <a-menu>
                                    <a-menu-item key="dashboard" @click="() => router.get(route('educational.scores.dashboard'))">
                                        <template #icon><DashboardOutlined /></template> Dashboard (សង្ខេប)
                                    </a-menu-item>
                                    <a-menu-item key="total" @click="goToMajorTotal" :disabled="!filters.academic_year_id || !filters.semester_id || !filters.major_id">
                                        <template #icon><TableOutlined /></template> Total Score (សរុប)
                                    </a-menu-item>
                                    <a-menu-item key="gpa" @click="() => router.get(route('educational.scores.major-gpa.index'))">
                                        <template #icon><LineChartOutlined /></template> Major GPA
                                    </a-menu-item>
                                    <a-menu-divider />
                                    <a-menu-item key="attendance" @click="() => router.get(route('educational.attendance.index'), filters)">
                                        <template #icon><UserOutlined /></template> វត្តមានសិស្ស
                                    </a-menu-item>
                                </a-menu>
                            </template>
                            <a-button type="primary" shape="round" ghost>
                                មុខងារបន្ថែម <DownOutlined />
                            </a-button>
                        </a-dropdown>
                    </a-space>
                </template>


                <a-tabs v-model:activeKey="activeTab" size="large">
                    <!-- GRADING TAB -->
                    <a-tab-pane key="grading">
                        <template #tab>
                            <a-space><EditOutlined /> បញ្ចូលពិន្ទុ</a-space>
                        </template>

                        <!-- Optimized Filter Card -->
                        <a-card size="small" :bordered="false" class="mb-6" :style="{ background: token.colorFillAlter, borderRadius: '12px' }">
                            <a-form layout="vertical">
                                <a-row :gutter="[16, 8]">     
                                    <a-col :xs="24" :sm="12" :md="6" :lg="3">
                                        <a-form-item label="ឆ្នាំសិក្សា" required>
                                            <a-select v-model:value="filters.academic_year_id" class="w-full" @change="handleYearChange">
                                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="6" :lg="3">
                                        <a-form-item label="ឆមាស" required>
                                            <a-select v-model:value="filters.semester_id" class="w-full" placeholder="ជ្រើសឆមាស" @change="reload">
                                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="6" :lg="6">
                                        <a-form-item label="ជំនាញ (Major)" required>
                                            <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="6" :lg="6">
                                        <a-form-item label="មុខវិជ្ជា (Subject)" required>
                                            <a-select v-model:value="filters.subject_id" show-search class="w-full" @change="reload">
                                                <a-select-option v-for="s in dropdowns.subjects" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="6" :lg="3">
                                        <a-form-item label="វេន (Shift)">
                                            <a-select v-model:value="filters.shift_id" class="w-full" allowClear @change="reload">
                                                <a-select-option v-for="s in dropdowns.shifts" :key="s.id" :value="s.id">{{ s.name_kh }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :sm="12" :md="6" :lg="3">
                                        <a-form-item label="ឆ្នាំសិក្សា (Level)">
                                            <a-radio-group v-model:value="filters.year_level" button-style="solid" class="w-full" @change="reload">
                                                <a-radio-button value="">All</a-radio-button>
                                                <a-radio-button v-for="n in 4" :key="n" :value="String(n)">{{ n }}</a-radio-button>
                                            </a-radio-group>
                                        </a-form-item>
                                    </a-col>
                                </a-row>
                            </a-form>
                        </a-card>




                                    
                     <div class="mb-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆ្នាំសិក្សា: </span>
                                <span class="fw-bold">
                                     {{
                                            dropdowns.academicYears.find(
                                            y => y.id === filters.academic_year_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆមាស: </span>
                                <span class="fw-bold">
                                     {{
                                            dropdowns.semesters.find(
                                            y => y.id === filters.semester_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំនាញ: </span>
                                <span class="fw-bold">
                                     {{
                                            dropdowns.majors.find(
                                            y => y.id === filters.major_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">វេនសិក្សា: </span>
                                <span class="fw-bold">
                                     {{
                                            dropdowns.shifts.find(
                                            y => y.id === filters.shift_id
                                            )?.name_kh || '............'
                                        }}
                                    
                                </span>
                                  <a-divider type="vertical" />
                                  <span style="font-family: 'Moul', sans-serif; color: #1890ff;">Level: </span>
                                  <span class="fw-bold">
                              
                                       {{ filters.year_level || '............' }}
                                    
                                  </span>





                                <a-divider type="vertical" />
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">មុខវិជ្ជា: </span>
                                <span class="fw-bold">
                                     {{
                                            dropdowns.subjects.find(
                                            y => y.id === filters.subject_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />




                        

                            </div>
                            
                        </div>



                        <!-- Grading Table -->
                        <div v-if="!filters.academic_year_id || !filters.major_id || !filters.subject_id || !filters.semester_id" class="py-20 text-center">
                            <a-empty description="សូមជ្រើសរើសព័ត៌មានចាំបាច់ដើម្បីមើលបញ្ជីសិស្ស" />
                        </div>




                        
                        <a-table v-else 
                            :dataSource="localStudents" 
                            :columns="columns" 
                            :loading="isLoading" 
                            rowKey="enrollment_id"
                            bordered 
                            :pagination="false" 
                            :scroll="{ x: 'max-content' }" size="small"         
                        >
                            <template #headerCell="{ column }">
                                <template v-if="column.dataIndex === 'name'">
                                    <a-space direction="vertical" class="w-full" size="small">
                                        <span class="font-moul text-xs">អត្តលេខ / ឈ្មោះសិស្ស</span>
                                        <a-input v-model:value="filters.search" placeholder="ស្វែងរក..." size="small" @pressEnter="reload" allowClear />
                                    </a-space>
                                </template>
                                <template v-if="column.isScore">
                                    <div class="text-center py-1">
                                        <div class="font-moul mb-1" style="font-size: 11px;">{{ column.title }}</div>
                                        <a-tag :color="token.colorPrimary" class="m-0" style="font-size: 10px; line-height: 1.2;">
                                            {{ column.maxScore }}pt ({{ column.weight }}%)
                                        </a-tag>
                                    </div>

                                </template>
                            </template>

                            <template #bodyCell="{ column, record }">
                                <template v-if="column.dataIndex === 'name'">
                                    <a-space>
                                        <a-avatar :src="record.avatar ? `/storage/${record.avatar}` : undefined" :style="{ background: token.colorPrimaryBg, color: token.colorPrimary }">
                                            {{ record.name.charAt(0) }}
                                        </a-avatar>

                                        <div>
                                            <div class="font-bold" :style="{ color: token.colorTextHeading }">{{ record.name }}</div>
                                            <Link :href="`/students/${record.id}`">
                                            <a-typography-text type="secondary" code>{{ record.code }}</a-typography-text>
                                            </Link>
                                        </div>
                                    </a-space>
                                </template>
                                <template v-else-if="column.isScore">
                                    <div class="flex justify-center">
                                        <a-input-number 
                                            v-model:value="record[`type_${column.typeId}`].value" 
                                            class="score-input-premium"
                                            :min="0" :max="column.maxScore" 
                                            :controls="false" 
                                            placeholder="0"
                                            @blur="handleSave(record, column.typeId)" 
                                        />
                                    </div>
                                </template>
                                <template v-else-if="column.dataIndex === 'total'">
                                    <div class="text-center">
                                        <div class="text-xl font-black mb-1" :style="{ color: token.colorPrimary }">{{ record.total }}</div>
                                        <a-badge :count="'Rank ' + record.rank" :number-style="{ backgroundColor: token.colorWarning }" />
                                    </div>
                                </template>
                            </template>
                        </a-table>
                    </a-tab-pane>

                    <!-- CONFIG TAB -->
                    <a-tab-pane key="config">
                        <template #tab>
                            <a-space><SettingOutlined /> ការកំណត់</a-space>
                        </template>
                        <a-row justify="center" class="mt-8">
                            <a-col :xs="24" :lg="18" :xl="14">
                                <a-card class="shadow-sm rounded-2xl">
                                    <template #title>
                                        <a-typography-title :level="4" class="m-0 font-moul">ប្រភេទពិន្ទុ (Score Types)</a-typography-title>
                                    </template>
                                    <template #extra>
                                        <a-button type="primary" @click="showScoreTypeModal()">
                                            <template #icon><PlusOutlined /></template> បង្កើតប្រភេទថ្មី
                                        </a-button>
                                    </template>

                                    <a-table :dataSource="score_types" :columns="scoreTypeColumns" rowKey="id" :pagination="false" class="ant-table-premium">
                                        <template #bodyCell="{ column, record }">
                                            <template v-if="column.dataIndex === 'weight'">
                                                <a-tag color="blue">{{ record.weight }}%</a-tag>
                                            </template>
                                            <template v-if="column.key === 'action'">
                                                <a-space>
                                                    <a-button type="link" shape="circle" @click="showScoreTypeModal(record)">
                                                        <template #icon><EditOutlined /></template>
                                                    </a-button>
                                                    <a-popconfirm title="តើអ្នកប្រាកដថាចង់លុបប្រភេទពិន្ទុនេះមែនទេ?" ok-text="លុប" cancel-text="បោះបង់" @confirm="deleteScoreType(record.id)">
                                                        <a-button type="link" danger shape="circle">
                                                            <template #icon><DeleteOutlined /></template>
                                                        </a-button>
                                                    </a-popconfirm>
                                                </a-space>
                                            </template>
                                        </template>
                                    </a-table>
                                </a-card>
                            </a-col>
                        </a-row>
                    </a-tab-pane>
                </a-tabs>
            </a-card>

        <!-- MODALS -->
        <a-modal v-model:open="scoreTypeModal.visible" :title="scoreTypeModal.isEdit ? 'កែប្រែប្រភេទពិន្ទុ' : 'បង្កើតប្រភេទពិន្ទុថ្មី'" @ok="submitScoreType" centered>
            <a-form layout="vertical" class="mt-4">
                <a-form-item label="ឈ្មោះប្រភេទ (Score Type Name)" required>
                    <a-input v-model:value="scoreTypeModal.form.name" placeholder="ឧ. Final Exam, Midterm..." />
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
    DownOutlined, TableOutlined, LineChartOutlined, UserOutlined,
    BookFilled
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import AOS from 'aos'
import 'aos/dist/aos.css'
import { theme } from 'ant-design-vue'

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
    { title: 'ឈ្មោះប្រភេទ (Score Type)', dataIndex: 'name', key: 'name' },
    { title: 'ពិន្ទុអតិបរមា', dataIndex: 'max_score', key: 'max_score', align: 'center' },
    { title: 'ទម្ងន់ %', dataIndex: 'weight', key: 'weight', align: 'center' },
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
.font-moul { font-family: 'Moul', serif; }
.w-full { width: 100%; }

.shadow-sm {
    box-shadow: 0 4px 15px rgba(0,0,0,0.05) !important;
}

.info-badge {
    display: flex;
    align-items: center;
    font-size: 14px;
    background: white;
    padding: 6px 12px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}

.score-input-premium :deep(.ant-input-number-input) {
    text-align: center;
    font-weight: 700;
}

.score-input-premium {
    width: 65px;
    border-radius: 8px;
}

.ant-table-premium :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter') !important;
    font-weight: 700;
}

:deep(.ant-tabs-nav) {
    margin-bottom: 24px !important;
}
</style>
