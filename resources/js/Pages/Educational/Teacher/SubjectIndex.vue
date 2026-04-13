<template>
    <AuthenticatedLayout :header-title="t('teacher_subject_control')">
        <a-page-header
            :title="t('teacher_subject_control')"
            :sub-title="t('easily_assign_subjects_to_teachers')"
            style="padding: 0 0 16px 0;"
        />

        <a-card>
            <div class="mb-4 flex flex-wrap gap-4">
                <a-input-search
                    v-model:value="searchTerm"
                    :placeholder="t('search_teacher')"
                    style="width: 300px"
                    @search="handleSearch"
                />
            </div>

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
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'name'">
                        <a-avatar size="small" :src="record.user_information?.avatar ? `/storage/${record.user_information.avatar}` : null" class="mr-2">
                            {{ record.user_information?.first_name?.charAt(0) }}
                        </a-avatar>
                        {{ record.user_information?.last_name }} {{ record.user_information?.first_name }}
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
        </a-card>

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
import SubjectModal from './Partials/SubjectModal.vue'
import { PlusOutlined } from '@ant-design/icons-vue'

const { t } = useI18n()

const props = defineProps({
    teachers: Object,
    allSubjects: Array,
    filters: Object
})

const loading = ref(false)
const searchTerm = ref(props.filters.search || '')
const showModal = ref(false)
const selectedTeacher = ref(null)

const columns = [
    { title: t('code'), dataIndex: 'code', key: 'code', width: 120 },
    { title: t('teacher_name'), key: 'name' },
    { title: t('assigned_subjects'), key: 'subjects' },
]

const paginationConfig = computed(() => ({
    total: props.teachers.total,
    current: props.teachers.current_page,
    pageSize: props.teachers.per_page,
    showSizeChanger: true,
}))

const handleSearch = () => {
    router.get(route('teachers.subject.index'), { search: searchTerm.value }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => loading.value = true,
        onFinish: () => loading.value = false
    })
}

const handleTableChange = (pagination) => {
    router.get(route('teachers.subject.index'), {
        page: pagination.current,
        per_page: pagination.pageSize,
        search: searchTerm.value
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
