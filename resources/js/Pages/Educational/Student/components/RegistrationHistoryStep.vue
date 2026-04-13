<template>
        <a-divider>ប្រវត្តិរួចរាល់ (Registration History)</a-divider>
            <a-table 
                :data-source="flattenedHistory" 
                :columns="historyColumns" 
                size="small" 
                :pagination="false"
                bordered
            >

                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'major'">
                        {{ record.major_degree_level?.major?.name }} 
                        <span class="text-xs text-gray-400">({{ record.major_degree_level?.degree_level?.name }})</span>



                    </template>
                    <template v-else-if="column.key === 'year'">
                         <a-tag color="blue">ឆ្នាំទី {{ record.year_level }}</a-tag>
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
                                    {{ record._enroll.curriculum?.name || 'Class' }} 
                                    <span class="text-xs opacity-70">({{ record._enroll.curriculum?.study_shift?.name || 'Shift' }})</span>
                                </a-tag>
                            </template>
                            <template v-else>
                                <span class="text-gray-400 text-xs italic">មិនទាន់មានថ្នាក់</span>
                            </template>

                            <a-button v-if="record._is_first" type="dashed" size="small" @click="handleOpenEnroll(record)" class="ml-auto">
                                <template #icon><PlusOutlined /></template>
                                ចាត់ថ្នាក់
                            </a-button>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'status'">
                        <a-select v-model:value="record.status" size="small" style="width: 120px" @change="updateReg(record)">
                            <a-select-option value="pending">Pending</a-select-option>
                            <a-select-option value="paid">Paid</a-select-option>
                            <a-select-option value="partially_paid">Partial</a-select-option>
                        </a-select>
                    </template>
                    <template v-else-if="column.key === 'fee'">
                        <div class="flex flex-col">
                            <span class="text-xs text-gray-500">សរុប: <strong>{{ formatNumber(record.final_fee) }}</strong></span>
                            <span class="text-xs text-blue-600">បានបង់សរុប: <strong>{{ formatNumber(record.final_fee - record.balance) }}</strong></span>
                            <span :class="['font-bold', record.balance > 0 ? 'text-red-500' : 'text-green-500']">
                                នៅសល់: {{ formatNumber(record.balance) }}
                            </span>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'remarks'">
                        <a-typography-paragraph v-model:content="record.remarks" editable @endEdit="updateReg(record)" style="margin-bottom: 0" />
                    </template>
                    <template v-else-if="column.key === 'action'">
                        <a-space>
                            <a-tooltip title="បង់ប្រាក់">
                                <a-button type="text" style="color: #52c41a" size="small" @click="$emit('open-payment', record)">
                                    <DollarOutlined />
                                </a-button>
                            </a-tooltip>
                            <a-tooltip title="ព័ត៌មានលម្អិត">
                                <a-button type="text" size="small" style="color: #1890ff" @click="showRegDetail(record)">
                                    <InfoCircleOutlined />
                                </a-button>
                            </a-tooltip>
                            <a-tooltip title="ប្រវត្តបង់ប្រាក់">
                                <a-button type="text" size="small" @click="showPaymentHistory(record)">
                                    <EyeOutlined />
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

        <!-- Registration Detail Modal -->
        <a-modal v-model:open="detailVisible" width="500px" :footer="null" :closable="true" centered>
            <template #title>
                <div class="flex items-center gap-2 text-blue-600">
                    <InfoCircleOutlined /> <span>ព័ត៌មានលម្អិតនៃកិច្ចសន្យា</span>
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
                <a-divider style="margin: 12px 0" />
                <div class="detail-row">
                    <span class="label">តម្លៃសិក្សាដើម (Base Fee)</span>
                    <span class="value font-bold">${{ selectedRegDetail.total_fee }}</span>
                </div>
                <div class="detail-row">
                    <span class="label text-orange-500">បញ្ចុះតម្លៃ (Discount)</span>
                    <span class="value text-orange-500">-${{ selectedRegDetail.discount_amount }}</span>
                </div>
                <div class="detail-row total-row">
                    <span class="label font-bold">តម្លៃត្រូវបង់សរុប (Final Fee)</span>
                    <span class="value text-xl font-bold text-red-600">${{ selectedRegDetail.final_fee }}</span>
                </div>
                <a-divider style="margin: 12px 0" />
                <div class="detail-row">
                    <span class="label">ស្ថានភាព (Status)</span>
                    <span class="value">
                         <a-tag :color="selectedRegDetail.status === 'paid' ? 'success' : 'warning'">
                            {{ selectedRegDetail.status.toUpperCase() }}
                        </a-tag>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="label text-xs">ថ្ងៃចុះឈ្មោះ</span>
                    <span class="value text-xs text-gray-400">{{ new Date(selectedRegDetail.created_at).toLocaleString() }}</span>
                </div>
            </div>
        </a-modal>

        <!-- Payment History Modal -->
        <a-modal v-model:open="historyVisible" title="ប្រវត្តិការបង់ប្រាក់" :footer="null" width="1050px">
            <a-table :data-source="selectedReg?.payments || []" :columns="paymentColumns" size="small" :pagination="false">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'amount'">
                        <span class="text-green-600 font-bold">${{ record.amount_paid }}</span>
                    </template>
                    <template v-else-if="column.key === 'method'">
                        <a-select v-model:value="record.payment_method" size="small" style="width: 130px" @change="savePayment(record)">
                            <a-select-option v-for="pm in paymentMethods" :key="pm.id" :value="pm.name">
                                <div class="flex items-center gap-1">
                                    <a-avatar v-if="pm.icon" :src="pm.icon" :size="16" />
                                    <span>{{ pm.name }}</span>
                                </div>
                            </a-select-option>
                        </a-select>
                    </template>
                    
                    <template v-else-if="column.key === 'ref'">
                        <a-input v-model:value="record.transaction_ref" size="small" @pressEnter="savePayment(record)" @blur="savePayment(record)" placeholder="..." />
                    </template>
                    <template v-else-if="column.key === 'receipt'">
                        <div class="flex items-center gap-2">
                            <a-image v-if="record.receipt_image" :width="40" :src="record.receipt_image.startsWith('http') ? record.receipt_image : '/storage/' + record.receipt_image" />
                            <a-upload name="receipt" :show-upload-list="false" :before-upload="(file) => uploadNewReceipt(file, record)">
                                <a-button size="small" type="link"><UploadOutlined /></a-button>
                            </a-upload>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'verify'">
                        <a-select v-model:value="record.verify_status" size="small" style="width: 110px" @change="savePayment(record)">
                            <a-select-option value="pending">⏳ Pending</a-select-option>
                            <a-select-option value="verified">✅ Verified</a-select-option>
                            <a-select-option value="rejected">❌ Rejected</a-select-option>
                        </a-select>
                    </template>
                    <template v-else-if="column.key === 'remarks'">
                        <a-input v-model:value="record.remarks" size="small" @pressEnter="savePayment(record)" @blur="savePayment(record)" />
                    </template>
                </template>
            </a-table>
            <div class="mt-4 text-right font-bold" v-if="selectedReg">
                សរុបបង់រួច: <span class="text-blue-600">${{ selectedReg.final_fee - selectedReg.balance }}</span> / តម្លៃសរុប: ${{ selectedReg.final_fee }}
            </div>
        </a-modal>

        <!-- Enrollment Selection Modal -->
        <a-modal v-model:open="enrollVisible" title="ជ្រើសរើសថ្នាក់សិក្សា (Select Class)" @ok="submitEnrollment" :confirmLoading="loadingEnroll" width="650px">
            <div class="mb-4" v-if="selectedRegEnroll">
                <div class="p-3 bg-blue-50 border border-blue-100 rounded mb-4">
                    <div class="flex justify-between">
                        <span>ឆ្នាំសិក្សា: <strong>{{ selectedRegEnroll.academic_year?.name }}</strong></span>
                        <span>ជំនាញ: <strong>{{ selectedRegEnroll.major_degree_level?.major?.name }}</strong></span>
                    </div>
                </div>

                <a-form layout="vertical">
                    <a-form-item label="រើសថ្នាក់ដែលត្រូវចូលរៀន (Available Classes)">
                        <a-select v-model:value="enrollForm.curriculum_id" placeholder="-- សូមជ្រើសរើសថ្នាក់ --" size="large" style="width: 100%">
                            <a-select-option v-for="cls in availableClasses" :key="cls.id" :value="cls.id">
                                <div class="flex flex-col">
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
        <a-modal v-model:open="enrollDetailVisible" title="ព័ត៌មានថ្នាក់សិក្សា" :footer="null" width="500px">
            <div v-if="selectedEnroll" class="detail-container">
                <div class="p-4">
                    <a-table 
                        :data-source="[
                            { key: 'name', label: 'ឈ្មោះថ្នាក់', value: selectedEnroll.curriculum?.name, isBold: true },
                            { key: 'ay', label: 'ឆ្នាំសិក្សា', value: selectedEnroll.academic_year?.name },
                            { key: 'shift', label: 'វេនសិក្សា', value: selectedEnroll.curriculum?.study_shift?.name, isTag: true },
                            { key: 'sem', label: 'ឆមាស', value: selectedEnroll.semester?.name },
                            { key: 'status', label: 'ស្ថានភាព', isStatus: true }
                        ]"
                        :columns="[
                            { dataIndex: 'label', key: 'label', width: '150px' },
                            { dataIndex: 'value', key: 'value' }
                        ]"
                        :pagination="false"
                        :showHeader="false"
                        bordered
                        size="middle"
                    >
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'label'">
                                <span class="text-gray-500">{{ record.label }}</span>
                            </template>
                            <template v-else-if="column.key === 'value'">
                                <template v-if="record.isStatus">
                                    <a-select v-model:value="selectedEnroll.status" size="small" style="width: 100%" @change="updateEnrollmentStatus(selectedEnroll)">
                                        <a-select-option value="pending">⏳ Pending</a-select-option>
                                        <a-select-option value="registered">🖊️ Registered</a-select-option>
                                        <a-select-option value="active">✅ Active</a-select-option>
                                        <a-select-option value="graduated">🎓 Graduated</a-select-option>
                                        <a-select-option value="dropped">❌ Dropped</a-select-option>
                                        <a-select-option value="suspended">⛔ Suspended</a-select-option>
                                    </a-select>
                                </template>
                                <template v-else-if="record.isTag">
                                    <a-tag color="blue">{{ record.value || 'N/A' }}</a-tag>
                                </template>
                                <template v-else-if="record.isBold">
                                    <span class="font-bold text-blue-700">{{ record.value }}</span>
                                </template>
                                <template v-else>
                                    {{ record.value }}
                                </template>
                            </template>
                        </template>
                    </a-table>
                    
                    <div class="mt-6 flex justify-between gap-3 p-2 bg-gray-50 rounded-lg">
                        <a-button type="primary" @click="goToCurriculum(selectedEnroll.curriculum_id)">
                            <EyeOutlined /> មើលព័ត៌មានលម្អិតថ្នាក់
                        </a-button>
                        
                        <a-popconfirm title="តើអ្នកចង់ដកសិស្សចេញពីថ្នាក់នេះមែនទេ?" @confirm="removeEnrollment(selectedEnroll.id)">
                            <a-button danger ghost>
                                <DeleteOutlined /> ដកថ្នាក់ចេញ
                            </a-button>
                        </a-popconfirm>
                    </div>
                </div>
            </div>
        </a-modal>


</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { 
    PlusOutlined, 
    DeleteOutlined, 
    DollarOutlined, 
    EyeOutlined, 
    InfoCircleOutlined, 
    UploadOutlined 
} from '@ant-design/icons-vue'

const props = defineProps({
    history: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    studentId: { type: Number, required: true }
})

const emit = defineEmits(['refresh', 'open-payment'])

const historyColumns = [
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
        title: 'Fee', 
        key: 'fee',
        customCell: (record) => ({ rowSpan: record._span })
    },
    { 
        title: 'Status', 
        key: 'status',
        customCell: (record) => ({ rowSpan: record._span })
    },
    { 
        title: 'Remarks', 
        key: 'remarks',
        customCell: (record) => ({ rowSpan: record._span })
    },
    { 
        title: '', 
        key: 'action',
        customCell: (record) => ({ rowSpan: record._span })
    }
]


const paymentColumns = [
    { title: 'កាលបរិច្ឆេទ', dataIndex: 'payment_date', key: 'date' },
    { title: 'ចំនួនទឹកប្រាក់', key: 'amount' },
    { title: 'វិធីសាស្ត្រ', dataIndex: 'payment_method', key: 'method' },
    { title: 'លេខយោង', dataIndex: 'transaction_ref', key: 'ref' },
    { title: 'វិក្កយបត្រ', key: 'receipt' },
    { title: 'ស្ថានភាព', key: 'verify' },
    { title: 'ចំណាំ', dataIndex: 'remarks', key: 'remarks' }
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

const historyVisible = ref(false)
const detailVisible = ref(false)
const enrollVisible = ref(false)
const enrollDetailVisible = ref(false)
const loadingEnroll = ref(false)

const selectedReg = ref(null)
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

const showPaymentHistory = (record) => {
    selectedReg.value = record
    historyVisible.value = true
}

const savePayment = async (record) => {
    try {
        await axios.post(`/educational/api/payments/${record.id}`, {
            payment_method: record.payment_method,
            transaction_ref: record.transaction_ref,
            remarks: record.remarks,
            verify_status: record.verify_status
        })
        message.success('រក្សាទុកជោគជ័យ!')
        emit('refresh')
    } catch (e) {
        message.error('បរាជ័យក្នុងការរក្សាទុក')
    }
}

const uploadNewReceipt = async (file, record) => {
    const formData = new FormData()
    formData.append('receipt_image', file)
    try {
        await axios.post(`/educational/api/payments/${record.id}`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        message.success('បានអាប់ឡូតរូបភាពរួចរាល់!')
        emit('refresh')
    } catch (e) {
        message.error('បរាជ័យក្នុងការអាប់ឡូត')
    }
    return false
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
        await axios.post('/educational/api/enroll-student', {
            registration_id: selectedRegEnroll.value.id,
            curriculum_id: enrollForm.curriculum_id
        })
        message.success('បានបញ្ចូលចូលរៀនជោគជ័យ!')
        enrollVisible.value = false
        emit('refresh')
    } catch (e) {
        message.error('បរាជ័យក្នុងការបញ្ចូលចូលរៀន')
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
        await axios.put(`/educational/student-enrollments/${en.id}/status`, { status: en.status })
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
        await axios.delete(`/educational/api/enrollments/${id}`)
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

const updateReg = async (record) => {
    try {
        await axios.put(`/educational/api/registrations/${record.id}`, {
            status: record.status,
            remarks: record.remarks
        })
        message.success('បានធ្វើបច្ចុប្បន្នភាព!')
    } catch (e) {
        message.error('បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព')
    }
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

const formatNumber = (num) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(num || 0)
}
</script>

