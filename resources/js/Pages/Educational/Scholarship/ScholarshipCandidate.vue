<script setup>
import { ref, reactive, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { 
    Button, Table, Tag, Modal, Form, Input, Select, 
    DatePicker, Space, Typography, Card, InputNumber,
    Tooltip, Popconfirm, message, Badge, Row, Col, Checkbox, Popover
} from 'ant-design-vue'
import { 
    PlusOutlined, SearchOutlined, EditOutlined, 
    DeleteOutlined, UserOutlined, PhoneOutlined,
    IdcardOutlined, CalendarOutlined, CheckCircleOutlined,
    WarningOutlined, GlobalOutlined, SettingOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import Layout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { usePermission } from '@/Pages/Permissions/usePermission'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

const { hasPermission } = usePermission()

defineOptions({ layout: Layout })

const props = defineProps({
    candidates: Object,
    scholarships: Array,
    majorDegreeLevels: Array,
    filters: Object
})

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams();
    if (props.filters?.search) params.append('search', props.filters.search);
    if (props.filters?.is_claimed !== undefined && props.filters?.is_claimed !== null)
        params.append('is_claimed', props.filters.is_claimed);
    return `/educational/scholarships/candidates/export-pdf?${params.toString()}`;
});

const allColumns = [
    { title: 'បេក្ខជន (សរុប)', key: 'candidate', customFilterDropdown: true },
    { title: 'នាមត្រកូល (Khmer)', dataIndex: 'last_name', key: 'last_name' },
    { title: 'នាមខ្លួន (Khmer)', dataIndex: 'first_name', key: 'first_name' },
    { title: 'Family Name (Latin)', dataIndex: 'latin_last_name', key: 'latin_last_name' },
    { title: 'Given Name (Latin)', dataIndex: 'latin_first_name', key: 'latin_first_name' },
    { title: 'ភេទ', key: 'gender' },
    { title: 'ថ្ងៃខែឆ្នាំកំណើត', key: 'dob' },
    { title: 'លេខទូរស័ព្ទ', dataIndex: 'phone', key: 'phone' },
    { title: 'ប្រភេទអាហារូបករណ៍', key: 'scholarship' },
    { title: 'ជំនាញសិក្សា', key: 'major' },
    { title: 'ស្ថានភាព', key: 'status', align: 'center', customFilterDropdown: true },
    { title: 'កម្មភាព', key: 'action', align: 'center', width: 120 },
]

const columnOptions = allColumns.map(c => ({ label: c.title, value: c.key }))
const selectedColumns = ref(['candidate', 'phone', 'scholarship', 'status', ...(hasPermission(['academic.scholarships.edit', 'academic.scholarships.delete']) ? ['action'] : [])])

const columns = computed(() => {
    return allColumns.filter(c => selectedColumns.value.includes(c.key))
})

const modalVisible = ref(false)
const modalMode = ref('add')
const selectedId = ref(null)

const form = useForm({
    first_name: '',
    last_name: '',
    latin_first_name: '',
    latin_last_name: '',
    gender: 'male',
    dob: null,
    phone: '',
    scholarship_id: null,
    major_degree_level_id: null,
})

const openAddModal = () => {
    modalMode.value = 'add'
    form.reset()
    modalVisible.value = true
}

const openEditModal = (record) => {
    modalMode.value = 'edit'
    selectedId.value = record.id
    form.first_name = record.first_name
    form.last_name = record.last_name
    form.latin_first_name = record.latin_first_name
    form.latin_last_name = record.latin_last_name
    form.gender = record.gender
    form.dob = record.dob ? dayjs(record.dob) : null
    form.phone = record.phone
    form.scholarship_id = record.scholarship_id
    form.major_degree_level_id = record.major_degree_level_id
    modalVisible.value = true
}

const submitForm = () => {
    if (modalMode.value === 'add') {
        form.post(route('educational.scholarships.candidates.store'), {
            onSuccess: () => {
                modalVisible.value = false
                message.success('បានបន្ថែមបេក្ខជនដោយជោគជ័យ')
            }
        })
    } else {
        form.put(route('educational.scholarships.candidates.update', selectedId.value), {
            onSuccess: () => {
                modalVisible.value = false
                message.success('បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ')
            }
        })
    }
}

const deleteCandidate = (id) => {
    router.delete(route('educational.scholarships.candidates.destroy', id), {
        onSuccess: () => message.success('បានលុបទិន្នន័យរួចរាល់')
    })
}

const handleTableChange = (pagination) => {
    router.get(route('educational.scholarships.candidates.index'), {
        page: pagination.current,
        search: props.filters.search,
        is_claimed: props.filters.is_claimed
    }, { preserveState: true })
}

const search = ref(props.filters.search || '')
const handleSearch = () => {
    router.get(route('educational.scholarships.candidates.index'), {
        search: search.value,
        is_claimed: props.filters.is_claimed
    }, { preserveState: true })
}
</script>

<template>
    <PageHeader
        :title="t('scholarship_candidates') || 'បេក្ខជនអាហារូបករណ៍'"
        :sub-title="t('unregistered_candidates') || '(មិនទាន់ចុះឈ្មោះ)'"
    >
        <template #title>
            បេក្ខជនអាហារូបករណ៍
        </template>
        <template #extra>
            <a-space wrap>
                <Popover placement="bottomRight" trigger="click">
                    <template #content>
                        <Checkbox.Group v-model:value="selectedColumns" style="display: flex; flex-direction: column; gap: 8px;">
                            <Checkbox v-for="col in columnOptions" :key="col.value" :value="col.value">
                                {{ col.label }}
                            </Checkbox>
                        </Checkbox.Group>
                    </template>
                    <Button>
                        <template #icon><SettingOutlined /></template>
                        បង្ហាញជួរឈរ
                    </Button>
                </Popover>
              
                <PdfExporter :pdfUrl="exportPdfUrl">
                    <template #button-label><span>PDF</span></template>
                </PdfExporter>
                <BtnCreate @click="openAddModal" v-if="hasPermission('academic.scholarships.create')"/>

            </a-space>
        </template>
    </PageHeader>
    <div class="scholarship-candidates">



            <Table
                :columns="columns"
                :data-source="candidates.data"
                :pagination="{
                    total: candidates.total,
                    current: candidates.current_page,
                    pageSize: candidates.per_page
                }"
                @change="handleTableChange"
                row-key="id"
                :scroll="{ x: 'max-content' }"
            >
                <template #customFilterDropdown="{ confirm, clearFilters, column }">
                    <div style="padding: 12px" v-if="column.key === 'candidate'">
                        <Input
                            v-model:value="search"
                            placeholder="ស្វែងរកតាមឈ្មោះ, លេខទូរស័ព្ទ..."
                            style="width: 250px; margin-bottom: 12px; display: block"
                            @pressEnter="handleSearch(); confirm()"
                        />
                        <Space>
                            <Button type="primary" size="small" style="width: 90px; border-radius: 4px;" @click="handleSearch(); confirm()">
                                <template #icon><SearchOutlined /></template>
                                ស្វែងរក
                            </Button>
                            <Button size="small" style="width: 90px; border-radius: 4px;" @click="search = ''; handleSearch(); clearFilters(); confirm()">
                                សម្អាត
                            </Button>
                        </Space>
                    </div>
                    <div style="padding: 12px" v-if="column.key === 'status'">
                        <Select
                            v-model:value="props.filters.is_claimed"
                            placeholder="ស្ថានភាព Claim"
                            style="width: 180px; margin-bottom: 12px; display: block"
                            allow-clear
                        >
                            <Select.Option :value="0">មិនទាន់ Claim</Select.Option>
                            <Select.Option :value="1">បាន Claim រួច</Select.Option>
                        </Select>
                        <Space>
                            <Button type="primary" size="small" style="width: 90px; border-radius: 4px;" @click="handleSearch(); confirm()">
                                <template #icon><SearchOutlined /></template>
                                ស្វែងរក
                            </Button>
                            <Button size="small" style="width: 90px; border-radius: 4px;" @click="props.filters.is_claimed = null; handleSearch(); clearFilters(); confirm()">
                                សម្អាត
                            </Button>
                        </Space>
                    </div>
                </template>
                <template #customFilterIcon="{ filtered }">
                    <SearchOutlined :style="{ color: filtered ? '#1890ff' : '#bfbfbf', fontSize: '15px' }" />
                </template>
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'candidate'">
                        <div class="flex items-center gap-3">
                            <Badge status="processing" v-if="!record.is_claimed" />
                            <Badge status="success" v-else />
                            <div>
                                <div class="font-bold text-blue-700">{{ record.first_name }} {{ record.last_name }}</div>
                                <div class="text-xs text-gray-400 italic">{{ record.latin_first_name }} {{ record.latin_last_name }}</div>
                            </div>
                        </div>
                    </template>
                    <template v-if="column.key === 'scholarship'">
                        <span class="font-medium text-purple-600">{{ record.scholarship?.name }} <span v-if="record.scholarship?.discount_percent" class="text-xs text-purple-400">({{ record.scholarship.discount_percent }}%)</span></span>
                    </template>
                    <template v-if="column.key === 'gender'">
                        {{ record.gender === 'male' ? 'ប្រុស' : (record.gender === 'female' ? 'ស្រី' : 'ផ្សេងៗ') }}
                    </template>
                    <template v-if="column.key === 'dob'">
                        {{ record.dob ? dayjs(record.dob).format('DD/MM/YYYY') : '' }}
                    </template>
                    <template v-if="column.key === 'major'">
                        {{ record.major_degree_level?.major?.name }}
                    </template>
                    <template v-if="column.key === 'status'">
                        <Tag :color="record.is_claimed ? 'success' : 'warning'">
                            <template #icon>
                                <CheckCircleOutlined v-if="record.is_claimed" />
                                <WarningOutlined v-else />
                            </template>
                            {{ record.is_claimed ? 'បានចុះឈ្មោះសិក្សា' : 'មិនទាន់ចុះឈ្មោះ' }}
                        </Tag>
                    </template>
                     <template v-if="column.key === 'action'">
                        <Space v-if="hasPermission(['academic.scholarships.edit', 'academic.scholarships.delete'])">
                            <Tooltip title="កែប្រែ" v-if="hasPermission('academic.scholarships.edit')">
                                <BtnEdit @click="openEditModal(record)"/>
                            </Tooltip>
                            <Popconfirm
                                v-if="hasPermission('academic.scholarships.delete')"
                                title="តើអ្នកពិតជាចង់លុបមែនទេ?"
                                @confirm="deleteCandidate(record.id)"
                                ok-text="យល់ព្រម"
                                cancel-text="បោះបង់"
                            >
                                <BtnDelete />
                            </Popconfirm>
                        </Space>
                    </template>
                </template>
            </Table>

        <Modal
            v-model:open="modalVisible"
            :title="modalMode === 'add' ? 'បន្ថែមបេក្ខជនអាហារូបករណ៍' : 'កែប្រែទិន្នន័យបេក្ខជន'"
            width="750px"
            @ok="submitForm"
            :confirmLoading="form.processing"
            ok-text="រក្សាទុក"
            cancel-text="បោះបង់"
        >
            <Form layout="vertical" class="mt-4">
                <Row :gutter="16">
                    <Col :span="12">
                        <Form.Item label="នាមត្រកូល (Khmer)" required :help="form.errors.last_name" :validate-status="form.errors.last_name ? 'error' : ''">
                            <Input v-model:value="form.last_name" placeholder="ឧ. បាន" />
                        </Form.Item>
                    </Col>
                    <Col :span="12">
                        <Form.Item label="នាមខ្លួន (Khmer)" required :help="form.errors.first_name" :validate-status="form.errors.first_name ? 'error' : ''">
                            <Input v-model:value="form.first_name" placeholder="ឧ. សុខា" />
                        </Form.Item>
                    </Col>
                    <Col :span="12">
                        <Form.Item label="Family Name (Latin)" required :help="form.errors.latin_last_name" :validate-status="form.errors.latin_last_name ? 'error' : ''">
                            <Input v-model:value="form.latin_last_name" placeholder="e.g. BAN" />
                        </Form.Item>
                    </Col>
                    <Col :span="12">
                        <Form.Item label="Given Name (Latin)" required :help="form.errors.latin_first_name" :validate-status="form.errors.latin_first_name ? 'error' : ''">
                            <Input v-model:value="form.latin_first_name" placeholder="e.g. SOKHA" />
                        </Form.Item>
                    </Col>
                    <Col :span="8">
                        <Form.Item label="ភេទ" required>
                            <Select v-model:value="form.gender">
                                <Select.Option value="male">ប្រុស</Select.Option>
                                <Select.Option value="female">ស្រី</Select.Option>
                                <Select.Option value="other">ផ្សេងៗ</Select.Option>
                            </Select>
                        </Form.Item>
                    </Col>
                    <Col :span="16">
                        <Form.Item label="ថ្ងៃខែឆ្នាំកំណើត">
                            <DatePicker v-model:value="form.dob" style="width: 100%" placeholder="ជ្រើសរើសថ្ងៃកំណើត" />
                        </Form.Item>
                    </Col>
                    <Col :span="24">
                        <Form.Item label="លេខទូរស័ព្ទ">
                            <Input v-model:value="form.phone" placeholder="012 345 678" >
                                <template #prefix><PhoneOutlined /></template>
                            </Input>
                        </Form.Item>
                    </Col>
                </Row>

                <Typography.Title :level="5" class="mt-4 border-b pb-2">ព័ត៌មានអាហារូបករណ៍</Typography.Title>
                <Row :gutter="16" class="mt-4">
                    <Col :span="12">
                        <Form.Item label="ជ្រើសរើសប្រភេទអាហារូបករណ៍" required>
                            <Select v-model:value="form.scholarship_id" placeholder="ជ្រើសរើស...">
                                <Select.Option v-for="s in scholarships" :key="s.id" :value="s.id">{{ s.name }} ({{ s.discount_percent }}%)</Select.Option>
                            </Select>
                        </Form.Item>
                    </Col>
                    <Col :span="12">
                        <Form.Item label="ជំនាញសិក្សា">
                            <Select v-model:value="form.major_degree_level_id" placeholder="ជ្រើសរើសជំនាញ..." allow-clear>
                                <Select.Option v-for="m in majorDegreeLevels" :key="m.id" :value="m.id">
                                    {{ m.major?.name }} ({{ m.degree_level?.name }})
                                </Select.Option>
                            </Select>
                        </Form.Item>
                    </Col>
                </Row>
            </Form>
        </Modal>
    </div>
</template>








