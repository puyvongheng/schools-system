<script setup>
import { ref, reactive } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { message, Modal, Tag, Space, Button, Table, Form, Select, Input, Typography } from 'ant-design-vue'
import { PlusOutlined, DeleteOutlined, EditOutlined, SafetyCertificateOutlined } from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

const props = defineProps({
    studentId: [Number, String],
    scholarships: Array,    // Student's assigned scholarships
    allScholarships: Array, // List of available scholarships
    majorDegreeLevels: Array // List of all major degree levels
})

const columns = [
    { title: t('scholarship_name'), key: 'name', dataIndex: ['scholarship', 'name'] },
    { title: t('major_degree_level'), key: 'major' },
    { title: t('discount'), key: 'discount', align: 'center' },
    { title: t('admin_fee'), key: 'admin_fee', align: 'center' },
    { title: t('status'), key: 'status', align: 'center' },
    { title: t('remark'), dataIndex: 'remark', key: 'remark' },
    { title: t('action'), key: 'action', align: 'center', width: 100 },
]

const modalVisible = ref(false)
const modalMode = ref('add') // 'add' or 'edit'
const selectedAssignment = ref(null)

const form = useForm({
    scholarship_id: null,
    major_degree_level_id: null,
    status: 'active',
    remark: '',
})

const openAddModal = () => {
    modalMode.value = 'add'
    form.reset()
    modalVisible.value = true
}

const openEditModal = (record) => {
    modalMode.value = 'edit'
    selectedAssignment.value = record
    form.scholarship_id = record.scholarship_id
    form.major_degree_level_id = record.major_degree_level_id
    form.status = record.status
    form.remark = record.remark
    modalVisible.value = true
}

const submitForm = () => {
    if (modalMode.value === 'add') {
        form.post(route('educational.student-scholarships.store', props.studentId), {
            onSuccess: () => {
                modalVisible.value = false
                form.reset()
            }
        })
    } else {
        form.put(route('educational.student-scholarships.update', selectedAssignment.value.id), {
            onSuccess: () => {
                modalVisible.value = false
                form.reset()
            }
        })
    }
}

const removeScholarship = (record) => {
    Modal.confirm({
        title: t('confirm_delete'),
        content: t('msg_confirm_remove_scholarship'),
        okText: t('delete'),
        okType: 'danger',
        cancelText: t('cancel'),
        onOk() {
            form.delete(route('educational.student-scholarships.destroy', record.id), {
                onSuccess: () => message.success(t('msg_op_success'))
            })
        }
    })
}

const getStatusColor = (status) => {
    switch (status) {
        case 'active': return 'success'
        case 'pending': return 'warning'
        case 'expired': return 'default'
        case 'suspended': return 'error'
        default: return 'processing'
    }
}
</script>

<template>
    <div class="scholarship-manager">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <Typography.Title :level="5" style="margin: 0;">
                <SafetyCertificateOutlined /> {{ t('scholarships') }}
            </Typography.Title>
            <Button type="primary" size="small" @click="openAddModal">
                <template #icon><PlusOutlined /></template>
                {{ t('assign_scholarship') }}
            </Button>
        </div>

        <Table :dataSource="scholarships" :columns="columns" size="middle" :pagination="false"
                    :scroll="{ x: 'max-content' }"

        >
            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'major'">
                    <span v-if="record.major_degree_level">
                        {{ record.major_degree_level.major?.name }} ({{ record.major_degree_level.degree_level?.name }})
                    </span>
                    <i v-else class="text-gray-400">{{ t('all_majors') }}</i>
                </template>
                <template v-if="column.key === 'discount'">
                    <Tag color="blue">{{ record.scholarship?.discount_percent }}%</Tag>
                </template>
                <template v-if="column.key === 'admin_fee'">
                    <span v-if="record.scholarship?.admin_fee > 0" class="text-orange-600 font-medium">
                        ${{ record.scholarship?.admin_fee }}
                    </span>
                    <span v-else class="text-gray-400">-</span>
                </template>
                <template v-if="column.key === 'status'">
                    <Tag :color="getStatusColor(record.status)">{{ t(record.status) }}</Tag>
                </template>
                <template v-if="column.key === 'action'">
                    <Space>
                        <Button type="text" size="small" @click="openEditModal(record)">
                            <template #icon><EditOutlined /></template>
                        </Button>
                        <Button type="text" danger size="small" @click="removeScholarship(record)">
                            <template #icon><DeleteOutlined /></template>
                        </Button>
                    </Space>
                </template>
            </template>
        </Table>

        <Modal
            v-model:open="modalVisible"
            :title="modalMode === 'add' ? t('assign_scholarship') : t('edit_scholarship_assignment')"
            @ok="submitForm"
            :confirmLoading="form.processing"
        >
            <Form layout="vertical">
                <Form.Item v-if="modalMode === 'add'" :label="t('select_scholarship')" required>
                    <Select v-model:value="form.scholarship_id" style="width: 100%" :placeholder="t('select_scholarship_ph')">
                        <Select.Option v-for="s in allScholarships" :key="s.id" :value="s.id">
                            {{ s.name }} ({{ s.discount_percent }}%) {{ s.admin_fee > 0 ? `- Admin Fee: $${s.admin_fee}` : '' }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item :label="t('major_degree_level')">
                    <Select v-model:value="form.major_degree_level_id" style="width: 100%" :placeholder="t('select_major_ph')" allow-clear>
                        <Select.Option v-for="m in majorDegreeLevels" :key="m.id" :value="m.id">
                            {{ m.major?.name }} ({{ m.degree_level?.name }})
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item v-if="modalMode === 'edit'" :label="t('scholarship')">
                    <Input :value="selectedAssignment?.scholarship?.name" disabled />
                </Form.Item>

                <Form.Item :label="t('status')" required>
                    <Select v-model:value="form.status" style="width: 100%">
                        <Select.Option value="active">{{ t('active') }}</Select.Option>
                        <Select.Option value="pending">{{ t('pending') }}</Select.Option>
                        <Select.Option value="suspended">{{ t('suspended') }}</Select.Option>
                        <Select.Option value="expired">{{ t('expired') }}</Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item :label="t('remark')">
                    <Input.TextArea v-model:value="form.remark" :rows="3" :placeholder="t('ph_enter_remark')" />
                </Form.Item>
            </Form>
        </Modal>
    </div>
</template>






