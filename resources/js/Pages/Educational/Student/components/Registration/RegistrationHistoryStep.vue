<template>
    <div class="registration-history-container">
        <a-divider>ប្រវត្តិរួចរាល់ (Registration History)</a-divider>
        
        <!-- Desktop Table View -->
        <div class="hidden md:block">
            <a-table 
                :data-source="flattenedHistory" 
                :columns="historyColumns" 
                size="small" 
                :pagination="false"
                bordered
                :scroll="{ x: 900 }"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'id'">
                        {{ record.id }}
                    </template>

                    <template v-if="column.key === 'major'">
                        <a-space direction="vertical" :size="0">
                            <a-typography-text strong>{{ record.major_degree_level?.major?.name }}</a-typography-text>
                            <a-typography-text type="secondary" class="text-xs">
                                ({{ record.major_degree_level?.degree_level?.name }})
                            </a-typography-text>
                        </a-space>
                    </template>
                    <template v-else-if="column.key === 'year'">
                        {{ record.year_level }}
                    </template>

                    <template v-else-if="column.key === 'enrollment'">
                        <div class="flex items-center gap-2">
                            <template v-if="record._enroll">
                                <a-tag 
                                    color="blue" 
                                    class="cursor-pointer hover:opacity-80" 
                                    @click="showEnrollDetail(record._enroll)"
                                    closable 
                                    @close="(e) => { e.stopPropagation(); handleRemoveEnroll(record, record._enroll) }"
                                >
                                    ឆមាស {{ record._enroll.curriculum?.semester?.name }}
                                    <span class="text-xs opacity-70">({{ record._enroll.curriculum?.study_shift?.name || 'Shift' }})</span>
                                </a-tag>
                            </template>
                            <a-typography-text v-else type="secondary" class="text-xs italic">
                                មិនទាន់មានថ្នាក់
                            </a-typography-text>

                            <a-button v-if="record._is_first" type="dashed" size="small" @click="handleOpenEnroll(record)" class="ml-auto">
                                <template #icon><PlusOutlined /></template>
                                ចាត់ថ្នាក់
                            </a-button>
                        </div>
                    </template>

                    <template v-else-if="column.key === 'action'">
                        <a-space>
                            <a-tooltip title="ព័ត៌មានលម្អិត">
                                <a-button type="text" size="small" style="color: #1890ff" @click="showRegDetail(record)">
                                    <InfoCircleOutlined />
                                </a-button>
                            </a-tooltip>
                            <a-tooltip title="ទាញយកពាក្យ">
                                <a-button type="text" size="small" style="color: #52c41a" @click="downloadPdf(record)">
                                    <PrinterOutlined />
                                </a-button>
                            </a-tooltip>
                            <a-popconfirm title="តើអ្នកពិតជាចង់លុបមែនទេ?" @confirm="deleteReg(record.id)">
                                <a-button type="text" danger size="small">
                                    <DeleteOutlined />
                                </a-button>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </div>

        <!-- Mobile Card View -->
        <div class="block md:hidden">
            <div v-for="record in props.history" :key="record.id" class="mobile-reg-card mb-4 p-4 border rounded-lg bg-white shadow-sm">
                <div class="flex justify-between items-start mb-3">
                    <div>
                        <div class="font-bold text-lg text-blue-600">
                            {{ record.major_degree_level?.major?.name }}
                        </div>
                        <div class="text-sm text-gray-400">
                            {{ record.academic_year?.name }} | ឆ្នាំទី {{ record.year_level }}
                        </div>
                    </div>
                </div>

                <div class="mb-3 border-t pt-3">
                    <div class="text-xs text-gray-500 mb-1">ថ្នាក់សិក្សា (Enrollment)</div>
                    <div class="flex flex-wrap gap-2">
                        <template v-if="record.enrollments?.length">
                            <a-tag 
                                v-for="en in record.enrollments" 
                                :key="en.id"
                                color="blue" 
                                class="cursor-pointer hover:opacity-80" 
                                @click="showEnrollDetail(en)"
                                closable 
                                @close="(e) => { e.stopPropagation(); handleRemoveEnroll(record, en) }"
                            >
                                {{ en.curriculum?.name || 'Class' }} 
                            </a-tag>
                        </template>
                        <span v-else class="text-gray-400 text-xs italic">មិនទាន់មានថ្នាក់</span>
                        
                        <a-button type="dashed" size="small" @click="handleOpenEnroll(record)" class="ml-auto">
                            <template #icon><PlusOutlined /></template>
                            ចាត់ថ្នាក់
                        </a-button>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t pt-3 mt-3">
                    <a-button size="small" style="color: #52c41a" @click="downloadPdf(record)">
                        <template #icon><PrinterOutlined /></template> PDF
                    </a-button>
                    <a-button size="small" @click="showRegDetail(record)">
                        <template #icon><InfoCircleOutlined /></template>
                    </a-button>
                    <a-popconfirm title="តើអ្នកពិតជាចង់លុបមែនទេ?" @confirm="deleteReg(record.id)">
                        <a-button size="small" danger>
                            <template #icon><DeleteOutlined /></template>
                        </a-button>
                    </a-popconfirm>
                </div>
            </div>
        </div>

        <!-- Orphan Enrollments: class assignments without a registration -->
        <template v-if="orphanEnrollments && orphanEnrollments.length > 0">
            <a-divider>
                <span class="text-orange-600 font-bold">ថ្នាក់រៀន (Enrollment Only — no registration)</span>
            </a-divider>
            <a-table
                :data-source="orphanEnrollments"
                :columns="orphanColumns"
                size="small"
                :pagination="false"
                bordered
                :scroll="{ x: 700 }"
                row-key="id"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'class'">
                        <span class="font-bold text-purple-700">{{ record.curriculum?.name || '—' }}</span>
                    </template>
                    <template v-else-if="column.key === 'major'">
                        <div>
                            <div class="font-semibold text-sm">{{ record.curriculum?.major_degree_level?.major?.name || '—' }}</div>
                            <div class="text-xs text-gray-400">({{ record.curriculum?.major_degree_level?.degree_level?.name || '' }})</div>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'ay'">
                        {{ record.academic_year?.name || record.curriculum?.academic_year?.name || '—' }}
                    </template>
                    <template v-else-if="column.key === 'semester'">
                        ឆមាសទី {{ record.semester?.name || record.curriculum?.semester?.name || '—' }}
                    </template>
                    <template v-else-if="column.key === 'shift'">
                        <a-tag color="blue">{{ record.curriculum?.study_shift?.name || record.curriculum?.studyShift?.name || '—' }}</a-tag>
                    </template>
                    <template v-else-if="column.key === 'year_level'">
                        ឆ្នាំទី {{ record.curriculum?.year_level || '—' }}
                    </template>
                    <template v-else-if="column.key === 'status'">
                        <a-tag :color="record.status === 'active' ? 'success' : 'warning'">
                            {{ String(record.status?.value ?? record.status ?? '').toUpperCase() }}
                        </a-tag>
                    </template>
                    <template v-else-if="column.key === 'action'">
                        <a-tooltip title="មើលថ្នាក់">
                            <a-button type="link" size="small" @click="goToCurriculum(record.curriculum_id)">
                                <EyeOutlined />
                            </a-button>
                        </a-tooltip>
                        <a-popconfirm title="ដកសិស្សចេញពីថ្នាក់នេះ??" @confirm="removeEnrollment(record.id)">
                            <a-button type="text" danger size="small"><DeleteOutlined /></a-button>
                        </a-popconfirm>
                    </template>
                </template>
            </a-table>
        </template>
    </div>

    <!-- Registration Detail Modal -->
    <a-modal v-model:open="detailVisible" :width="detailWidth" :footer="null" :closable="true" centered>
        <template #title>
            <div class="flex items-center gap-2 text-blue-600">
                <InfoCircleOutlined /> <span>ព័ត៌មានលម្អិតនៃការចុះឈ្មោះ</span>
            </div>
        </template>
        <div v-if="selectedRegDetail" class="detail-table-wrapper">
            <div class="detail-row">
                <span class="label">ឆ្នាំសិក្សា (Academic Year)</span>
                <span class="value">{{ selectedRegDetail.academic_year?.name }}</span>
            </div>
            <div class="detail-row">
                <span class="label">ជំនាញ (Major)</span>
                <span class="value font-bold text-blue-700">{{ selectedRegDetail.major_degree_level?.major?.name }}</span>
            </div>
            <div class="detail-row">
                <span class="label">កម្រិតសិក្សា (Year Level)</span>
                <span class="value"><a-tag color="processing">ឆ្នាំទី {{ selectedRegDetail.year_level }}</a-tag></span>
            </div>
            <div class="detail-row">
                <span class="label text-xs">ថ្ងៃចុះឈ្មោះ</span>
                <span class="value text-xs text-gray-400">{{ selectedRegDetail.created_at ? new Date(selectedRegDetail.created_at).toLocaleString() : '' }}</span>
            </div>
        </div>
    </a-modal>

    <!-- Enrollment Selection Modal -->
    <a-modal v-model:open="enrollVisible" title="ជ្រើសរើសថ្នាក់សិក្សា (Select Class)" @ok="submitEnrollment" :confirmLoading="loadingEnroll" :width="modalWidth" centered>
        <div class="mb-4" v-if="selectedRegEnroll">
            <div class="p-3 bg-blue-50 border border-blue-100 rounded mb-4">
                <div class="flex flex-col sm:flex-row justify-between gap-2">
                    <span>ឆ្នាំសិក្សា: <strong>{{ selectedRegEnroll.academic_year?.name }}</strong></span>
                    <span>ជំនាញ: <strong>{{ selectedRegEnroll.major_degree_level?.major?.name }}</strong></span>
                </div>
            </div>

            <a-form layout="vertical">
                <a-form-item label="រើសថ្នាក់ដែលត្រូវចូលរៀន (Available Classes)">
                    <a-select v-model:value="enrollForm.curriculum_id" placeholder="-- សូមជ្រើសរើសថ្នាក់ --" size="large" style="width: 100%">
                        <a-select-option v-for="cls in availableClasses" :key="cls.id" :value="cls.id">
                            <div class="flex flex-col whitespace-normal">
                                <span class="font-bold">{{ cls.name }} (ឆ្នាំទី {{ cls.year_level }})</span>
                                <span class="text-xs text-gray-500">
                                    វេន: {{ cls.study_shift?.name }} | ឆមាស: {{ cls.semester?.name }} | [{{ cls.max_students }} នាក់] | Group: {{ cls.group }}
                                </span>
                            </div>
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </div>
        <div v-else class="text-center p-4">
            <a-spin />
        </div>
    </a-modal>

    <!-- Enrollment Detail Modal -->
    <a-modal v-model:open="enrollDetailVisible" title="ព័ត៌មានថ្នាក់សិក្សា" :footer="null" :width="detailWidth" centered>
        <div v-if="selectedEnroll" class="detail-container">
            <div class="p-2 sm:p-4">
                <a-table 
                    :data-source="[
                        { key: 'name', label: 'ឈ្មោះថ្នាក់', value: selectedEnroll.curriculum?.name, isBold: true },
                        { key: 'ay', label: 'ឆ្នាំសិក្សា', value: selectedEnroll.academic_year?.name },
                        { key: 'shift', label: 'វេនសិក្សា', value: selectedEnroll.curriculum?.study_shift?.name, isTag: true },
                        { key: 'sem', label: 'ឆមាស', value: selectedEnroll.semester?.name },
                        { key: 'status', label: 'ស្ថានភាព', isStatus: true }
                    ]"
                    :columns="[
                        { dataIndex: 'label', key: 'label', width: '30%' },
                        { dataIndex: 'value', key: 'value' }
                    ]"
                    :pagination="false"
                    :showHeader="false"
                    bordered
                    size="small"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'label'">
                            <span class="text-gray-500 text-xs sm:text-sm">{{ record.label }}</span>
                        </template>
                        <template v-else-if="column.key === 'value'">
                            <template v-if="record.isStatus">
                                <a-select v-model:value="selectedEnroll.status" size="small" style="width: 100%" @change="updateEnrollmentStatus(selectedEnroll)">
                                    <a-select-option value="pending">⏳ កំពុងរង់ចាំ</a-select-option>
                                    <a-select-option value="registered">📋 បានចុះឈ្មោះ</a-select-option>
                                    <a-select-option value="active">✅ សកម្ម</a-select-option>
                                    <a-select-option value="graduated">🎓 បញ្ចប់ការសិក្សា</a-select-option>
                                    <a-select-option value="dropped">❌ ឈប់រៀន</a-select-option>
                                    <a-select-option value="suspended">⛔ ព្យួរការសិក្សា</a-select-option>
                                </a-select>
                            </template>
                            <template v-else-if="record.isTag">
                                <a-tag color="blue">{{ record.value || 'N/A' }}</a-tag>
                            </template>
                            <template v-else-if="record.isBold">
                                <span class="font-bold text-blue-700">{{ record.value }}</span>
                            </template>
                            <template v-else>
                                <span class="text-xs sm:text-sm">{{ record.value }}</span>
                            </template>
                        </template>
                    </template>
                </a-table>

                <div class="flex gap-2 mt-4 justify-end">
                    <a-button type="primary" @click="goToCurriculum(selectedEnroll.curriculum_id)">
                        <template #icon><EyeOutlined /></template> មើលថ្នាក់
                    </a-button>
                    <a-popconfirm title="តើអ្នកចង់ដកសិស្សចេញពីថ្នាក់នេះមែនទេ?" @confirm="removeEnrollment(selectedEnroll.id)">
                        <a-button danger ghost>
                            <template #icon><DeleteOutlined /></template> ដកថ្នាក់ចេញ
                        </a-button>
                    </a-popconfirm>
                </div>
            </div>
        </div>
    </a-modal>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { message } from 'ant-design-vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import { 
    PlusOutlined, 
    DeleteOutlined, 
    EyeOutlined, 
    InfoCircleOutlined, 
    PrinterOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    history: { type: Array, default: () => [] },
    studentId: { type: Number, required: true },
    orphanEnrollments: { type: Array, default: () => [] }
})

const emit = defineEmits(['refresh'])

const windowWidth = ref(window.innerWidth)
const updateWidth = () => {
    windowWidth.value = window.innerWidth
}
onMounted(() => window.addEventListener('resize', updateWidth))
onUnmounted(() => window.removeEventListener('resize', updateWidth))

const modalWidth = computed(() => windowWidth.value > 768 ? '650px' : '95%')
const detailWidth = computed(() => windowWidth.value > 768 ? '500px' : '95%')

const historyColumns = [
    { 
        title: 'id', 
        key: 'id'
    },
    { 
        title: 'Academic Year', 
        dataIndex: ['academic_year', 'name'], 
        key: 'ay',
        customCell: (record) => ({ rowSpan: record._span })
    },
    { 
        title: 'Major', 
        key: 'major',
        customCell: (record) => ({ rowSpan: record._span })
    },
    { 
        title: 'ឆ្នាំសិក្សា', 
        key: 'year',
        customCell: (record) => ({ rowSpan: record._span })
    },
    { 
        title: 'ថ្នាក់សិក្សា', 
        key: 'enrollment' 
    },
    { 
        title: 'សកម្មភាព', 
        key: 'action',
        customCell: (record) => ({ rowSpan: record._span })
    }
]

const orphanColumns = [
    { title: 'ឈ្មោះថ្នាក់',     key: 'class',      width: 150 },
    { title: 'ជំនាញ',           key: 'major',      width: 180 },
    { title: 'ឆ្នាំសិក្សា',     key: 'ay',         width: 120 },
    { title: 'ឆមាស',           key: 'semester',   width: 90  },
    { title: 'ឆ្នាំទី',         key: 'year_level', width: 80  },
    { title: 'វេនសិក្សា',       key: 'shift',      width: 110 },
    { title: 'ស្ថានភាព',       key: 'status',     width: 90  },
    { title: '',               key: 'action',     width: 80, align: 'center' },
]

const flattenedHistory = computed(() => {
    const result = []
    props.history.forEach(reg => {
        const enrolls = reg.enrollments || []
        if (enrolls.length === 0) {
            result.push({
                ...reg,
                _enroll: null,
                _is_first: true,
                _span: 1
            })
        } else {
            enrolls.forEach((en, index) => {
                result.push({
                    ...reg,
                    _enroll: en,
                    _is_first: index === 0,
                    _span: index === 0 ? enrolls.length : 0
                })
            })
        }
    })
    return result
})

const detailVisible = ref(false)
const enrollVisible = ref(false)
const enrollDetailVisible = ref(false)
const loadingEnroll = ref(false)

const selectedRegDetail = ref(null)
const selectedRegEnroll = ref(null)
const selectedEnroll = ref(null)
const availableClasses = ref([])

const enrollForm = reactive({
    curriculum_id: null
})

const showRegDetail = (record) => {
    selectedRegDetail.value = record
    detailVisible.value = true
}

const downloadPdf = (record) => {
    window.open(`/educational/registration/${record.id}/pdf`, '_blank')
}

const handleOpenEnroll = async (record) => {
    selectedRegEnroll.value = record
    enrollVisible.value = true
    enrollForm.curriculum_id = null
    availableClasses.value = []
    try {
        const res = await axios.get('/educational/api/classes/available', {
            params: {
                academic_year_id: record.academic_year_id,
                major_degree_level_id: record.major_degree_level_id,
                year_level: record.year_level,
                registration_id: record.id,
                student_id: props.studentId
            }
        })
        availableClasses.value = res.data
    } catch (e) {
        message.error('មិនអាចទាញយកបញ្ជីថ្នាក់បានទេ')
    }
}

const submitEnrollment = async () => {
    if(!enrollForm.curriculum_id) {
        return message.warning('សូមជ្រើសរើសថ្នាក់ជាមុនសិន')
    }
    loadingEnroll.value = true
    try {
        const response = await axios.post('/educational/api/enroll-student', {
            registration_id: selectedRegEnroll.value.id,
            curriculum_id: enrollForm.curriculum_id
        })
        message.success(response.data.message || 'បានបញ្ចូលចូលរៀនជោគជ័យ!')
        enrollVisible.value = false
        emit('refresh')
    } catch (e) {
        message.error(e.response?.data?.message || 'បរាជ័យក្នុងការបញ្ចូលចូលរៀន')
    } finally {
        loadingEnroll.value = false
    }
}

const showEnrollDetail = (en) => {
    selectedEnroll.value = en
    enrollDetailVisible.value = true
}

const updateEnrollmentStatus = async (en) => {
    try {
        await axios.put(`/student-enrollments/${en.id}/status`, { status: en.status })
        message.success('បានប្តូរស្ថានភាពជោគជ័យ!')
        emit('refresh')
    } catch (e) {
        message.error('បរាជ័យក្នុងការប្តូរស្ថានភាព')
    }
}

const handleRemoveEnroll = (reg, en) => {
    removeEnrollment(en.id)
}

const removeEnrollment = async (id) => {
    try {
        await axios.delete(`/student_enrollments/${id}`)
        message.success('បានដកចេញពីថ្នាក់រៀនរួចរាល់!')
        enrollDetailVisible.value = false
        emit('refresh')
    } catch (e) {
        message.error('បរាជ័យក្នុងការដកចេញ')
    }
}

const goToCurriculum = (id) => {
    window.location.href = `/educational/curriculums/${id}`
}

const deleteReg = async (id) => {
    try {
        await axios.delete(`/educational/api/registrations/${id}`)
        message.success('បានលុប!')
        emit('refresh')
    } catch (e) {
        message.error('មិនអាចលុបបានទេ')
    }
}
</script>

<style scoped>
.detail-table-wrapper {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 4px 0;
}

.detail-row .label {
    color: #8c8c8c;
    font-size: 0.9em;
}

.detail-row .value {
    text-align: right;
}

@media (max-width: 768px) {
    .detail-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 2px;
    }
    .detail-row .value {
        text-align: left;
        width: 100%;
    }
    
    .mobile-reg-card {
        transition: transform 0.2s;
    }
    .mobile-reg-card:active {
        transform: scale(0.98);
    }
}

@media (min-width: 768px) {
    .md\:block { display: block; }
    .md\:hidden { display: none; }
}
</style>
