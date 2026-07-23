<template>
    <div>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 16px; flex-wrap: wrap;">
            <a-input-search
                v-model:value="searchQuery"
                :placeholder="t('search_student_ph') || 'ស្វែងរកសិស្ស...'"
                style="width: 250px"
                allow-clear
            />
            <BtnCreate :text="t('batch_enrollment')" @click="openBatchModal" />
        </div>

        <a-table 
            :data-source="filteredStudentsList" 
            :columns="columns" 
            :pagination="{ pageSize: 10, showSizeChanger: true, showLessItems: true, showTotal: (total, range) => `${range[0]}-${range[1]} / ${total}` }"
            size="middle"
            :scroll="{ x: 'max-content' }"
        >
            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'avatar'">
                    <AvatarTable 
                        :avatar="record.user_information?.avatar" 
                        :first-name="record.user_information?.first_name"
                        fallback-char="S"
                    />
                </template>
                 <template v-if="column.key === 'code'">
                    <a-typography-text class="!text-[13px] font-semibold">{{ record.code }}</a-typography-text>
                </template>
                 <template v-if="column.key === 'first_name'">
                    <a-typography-text class="!text-[13px]">{{ record.user_information?.first_name }}</a-typography-text>
                </template>
                 <template v-if="column.key === 'last_name'">
                    <a-typography-text class="!text-[13px]">{{ record.user_information?.last_name }}</a-typography-text>
                </template>
                <template v-if="column.key === 'dob'">
                    {{ formatDob(record.user_information?.dob) }}
                </template>
                <template v-if="column.key === 'action'">
                    <BtnView :href="`/educational/students/${record.id}`" />
                </template>
            </template>
        </a-table>

        <!-- ─── Batch Enrollment Modal ───────────────────────── -->
        <a-modal
            v-model:visible="batchModalVisible"
            :title="`${t('batch_enrollment')} - ${curriculum.name}`"
            width="800px"
            @ok="submitBatchEnrollment"
            :confirm-loading="batchSubmitting"
            :ok-text="t('enroll_to_class')"
            :cancel-text="t('cancel')"
            destroy-on-close
        >
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 16px; flex-wrap: wrap;">
                <a-input-search
                    v-model:value="batchSearchQuery"
                    :placeholder="t('search_student_ph') || 'ស្វែងរកសិស្ស...'"
                    style="width: 250px"
                    allow-clear
                    @search="val => fetchEligibleStudents(1, val, eligiblePagination.per_page)"
                    @change="e => { if (!e.target.value) fetchEligibleStudents(1, '', eligiblePagination.per_page) }"
                />
                <div class="text-gray-500 italic text-sm">
                    {{ t('batch_enrollment_hint') }}
                </div>
            </div>

            <a-table 
                :row-selection="{ selectedRowKeys: selectedStudentIds, onChange: onBatchSelectChange }"
                :data-source="eligibleStudents" 
                :columns="eligibleColumns" 
                :loading="batchLoading"
                :pagination="{
                    total: eligiblePagination.total,
                    current: eligiblePagination.current_page,
                    pageSize: eligiblePagination.per_page,
                    showSizeChanger: true,
                    showLessItems: true,
                    showTotal: (total, range) => `${range[0]}-${range[1]} / ${total}`
                }"
                @change="handleBatchTableChange"
                size="small"
                row-key="student_id"
                :scroll="{ y: 400 }"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'student'">
                        <a-space>
                            <a-avatar :src="record.avatar" :size="32" style="background-color: #f0f5ff; color: #1890ff;">
                                {{ record.name?.charAt(0) || 'S' }}
                            </a-avatar>
                             <div>
                                <a-typography-text class="!text-[13px] !block">{{ record.name }}</a-typography-text>
                                <a-typography-text type="secondary" class="!text-[11px]">{{ record.code }}</a-typography-text>
                            </div>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </a-modal>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { UsergroupAddOutlined, UserOutlined } from '@ant-design/icons-vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import BtnView from '@/Pages/components/buttons/BtnView.vue'

const { t } = useI18n()
const props = defineProps({
    curriculum: { type: Object, required: true },
    students: { type: Array, default: () => [] }
})

const searchQuery = ref('')

const filteredStudentsList = computed(() => {
    if (!searchQuery.value) return props.students
    const q = searchQuery.value.toLowerCase().trim()
    return props.students.filter(student => {
        const code = (student.code || '').toLowerCase()
        const firstName = (student.user_information?.first_name || '').toLowerCase()
        const lastName = (student.user_information?.last_name || '').toLowerCase()
        const fullName = `${lastName} ${firstName}`.toLowerCase()
        const fullNameReverse = `${firstName} ${lastName}`.toLowerCase()
        const khmerName = (student.user_information?.khmer_name || '').toLowerCase()
        
        return code.includes(q) || 
               firstName.includes(q) || 
               lastName.includes(q) || 
               fullName.includes(q) || 
               fullNameReverse.includes(q) || 
               khmerName.includes(q)
    })
})

// --- Batch Enrollment State ---
const batchModalVisible = ref(false)
const batchLoading = ref(false)
const batchSubmitting = ref(false)
const eligibleStudents = ref([])
const selectedStudentIds = ref([])

const eligibleColumns = [
    { title: t('student'), key: 'student' },
    { title: t('gender'), dataIndex: 'gender', key: 'gender', align: 'center', width: 80 },
    { title: t('dob'), dataIndex: 'dob', key: 'dob', align: 'center', width: 120 },
]

const batchSearchQuery = ref('')
const eligiblePagination = ref({ total: 0, current_page: 1, per_page: 10 })

const fetchEligibleStudents = async (page = 1, search = '', perPage = 10) => {
    batchLoading.value = true
    try {
        const response = await axios.get(`/educational/batch-enrollment/eligible/${props.curriculum.id}`, {
            params: { page, search, per_page: perPage }
        })
        if (response.data.success) {
            eligibleStudents.value = response.data.data
            eligiblePagination.value = response.data.pagination || { total: response.data.data.length, current_page: page, per_page: perPage }
        }
    } catch (error) {
        message.error(t('error_fetching_data'))
    } finally {
        batchLoading.value = false
    }
}

const openBatchModal = async () => {
    batchModalVisible.value = true
    selectedStudentIds.value = []
    batchSearchQuery.value = ''
    await fetchEligibleStudents(1, '')
}

const handleBatchTableChange = (pag) => {
    fetchEligibleStudents(pag.current, batchSearchQuery.value, pag.pageSize)
}

const onBatchSelectChange = (keys) => {
    selectedStudentIds.value = keys
}

const submitBatchEnrollment = async () => {
    if (selectedStudentIds.value.length === 0) {
        message.warning(t('please_select_students'))
        return
    }

    batchSubmitting.value = true
    try {
        const response = await axios.post('/educational/batch-enrollment/store', {
            curriculum_id: props.curriculum.id,
            student_ids: selectedStudentIds.value
        })

        if (response.data.success) {
            message.success(response.data.message)
            batchModalVisible.value = false
            // Refresh page data
            router.reload({ only: ['students'] })
        }
    } catch (error) {
        const msg = error.response?.data?.message || t('error')
        message.error(msg)
    } finally {
        batchSubmitting.value = false
    }
}

const columns = [
    { title: t('avatar'), key: 'avatar', width: 70, align: 'center' },
    { title: t('student_code') || 'Code', dataIndex: 'code', key: 'code', width: 100 },
    { title: t('first_name'), dataIndex: ['user_information', 'first_name'], key: 'first_name' },
    { title: t('last_name'), dataIndex: ['user_information', 'last_name'], key: 'last_name' },
    { title: t('gender'), dataIndex: ['user_information', 'gender'], key: 'gender', align: 'center', width: 80 },
    { title: t('dob'), key: 'dob', align: 'center', width: 120 },
    { title: t('phone'), dataIndex: ['user_information', 'phone'], key: 'phone' },
    { title: t('action'), key: 'action', width: 80, align: 'center' },
]

const formatDob = (dob) => {
    if (!dob) return 'N/A';
    try {
        const date = new Date(dob);
        return date.toLocaleDateString('km-KH', { day: '2-digit', month: '2-digit', year: 'numeric' });
    } catch (e) { return dob; }
}

</script>






