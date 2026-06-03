<template>
    <AuthenticatedLayout :header-title="t('teacher_subject_control')">
        <PageHeader :title="t('teacher_subject_control')" :sub-title="t('easily_assign_subjects_to_teachers')">
        </PageHeader>



            <a-table
                :columns="columns"
                :data-source="teachers.data"
                :pagination="paginationConfig"
                :loading="loading"
                @change="handleTableChange"
                bordered
                size="small"
                row-key="id"
            >
                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters }">
                    <div style="padding: 8px">
                        <a-input
                            :placeholder="t('search_teacher')"
                            :value="selectedKeys[0]"
                            style="width: 188px; margin-bottom: 8px; display: block"
                            @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                            @pressEnter="handleSearchCustom(selectedKeys, confirm)"
                        />
                        <a-space>
                            <a-button
                                type="primary"
                                size="small"
                                style="width: 90px"
                                @click="handleSearchCustom(selectedKeys, confirm)"
                            >
                                <template #icon><SearchOutlined /></template>
                                {{ t('search') }}
                            </a-button>
                            <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                                {{ t('reset') }}
                            </a-button>
                        </a-space>
                    </div>
                </template>

                <template #customFilterIcon="{ filtered }">
                    <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
                </template>

                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'avatar'">
                        <a-image
                            v-if="record.user_information?.avatar"
                            :src="`/storage/${record.user_information.avatar}`"
                            :width="46"
                            style="border-radius: 4px; aspect-ratio: 1/1; object-fit: cover;"
                        />
                        <a-avatar
                            v-else
                            shape="square"
                            :size="46"
                            style="background-color: #1890ff"
                        >
                            {{ record.user_information?.first_name?.charAt(0).toUpperCase() }}
                        </a-avatar>
                    </template>

                    <template v-if="column.key === 'name'">
                        <a-typography-text strong>
                            {{ record.user_information?.last_name }} {{ record.user_information?.first_name }}
                        </a-typography-text>
                    </template>

                    <template v-if="column.key === 'department'">
                        <a-tag v-if="record.department" color="blue" class="rounded-pill border-0">
                            {{ record.department.name }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'subjects'">
                        <a-space wrap>
                            <a-tag v-for="sub in record.subjects" :key="sub.id" color="blue">
                                {{ sub.name }}
                            </a-tag>
                            <a-button type="dashed" size="small" @click="openSubjectModal(record)">
                                <PlusOutlined /> {{ t('assign') }}
                            </a-button>
                        </a-space>
                    </template>
                </template>
            </a-table>

        <SubjectModal
            :open="showModal"
            :teacherId="selectedTeacher?.id"
            @close="showModal = false"
            @success="handleSuccess"
        />
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import SubjectModal from './SubjectModal.vue'
import { PlusOutlined, SearchOutlined } from '@ant-design/icons-vue'

const { t } = useI18n()

const props = defineProps({
    teachers: Object,
    allSubjects: Array,
    departments: Array,
    filters: Object
})

const loading = ref(false)
const searchTerm = ref(props.filters.search || '')
const showModal = ref(false)
const selectedTeacher = ref(null)

const columns = [
    { title: '', key: 'avatar', align: 'center', width: 60 },
    { title: 'ID', dataIndex: 'id', key: 'id', width: 70 },
    { title: t('code'), dataIndex: 'code', key: 'code', width: 120 },
    { 
        title: t('teacher_name'), 
        key: 'name',
        customFilterDropdown: true,
        filteredValue: props.filters.search ? [props.filters.search] : null,
    },
    {
        title: t('department') || 'Department',
        key: 'department',
        filters: props.departments.map(f => ({ text: f.name, value: f.id })),
        filteredValue: props.filters.departments_id ? [String(props.filters.departments_id)] : null,
        filterMultiple: false,
    },
    { title: t('assigned_subjects'), key: 'subjects' },
]

const paginationConfig = computed(() => ({
    total: props.teachers.total,
    current: props.teachers.current_page,
    pageSize: props.teachers.per_page,
    showSizeChanger: true,
}))

const handleSearchCustom = (selectedKeys, confirm) => {
    confirm()
    searchTerm.value = selectedKeys[0]
    handleSearch()
}

const handleReset = (clearFilters, confirm) => {
    clearFilters()
    confirm()
    searchTerm.value = ''
    handleSearch()
}

const handleSearch = () => {
    router.get(route('teachers.subject.index'), { 
        search: searchTerm.value,
        departments_id: props.filters.departments_id
    }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => loading.value = true,
        onFinish: () => loading.value = false
    })
}

const handleTableChange = (pagination, tableFilters) => {
    router.get(route('teachers.subject.index'), {
        page: pagination.current,
        per_page: pagination.pageSize,
        search: searchTerm.value,
        departments_id: tableFilters.department?.[0] ?? null
    }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => loading.value = true,
        onFinish: () => loading.value = false
    })
}

const openSubjectModal = (record) => {
    selectedTeacher.value = record
    showModal.value = true
}

const handleSuccess = () => {
    showModal.value = false
    router.reload({ only: ['teachers'] })
}
</script>






