<template>
    <AuthenticatedLayout :header-title="t('teacher_teaching_time_control')">
        <PageHeader
            :title="t('teacher_teaching_time_control')"
            :sub-title="t('easily_assign_teaching_times_to_teachers')"
        >
            <template #extra>
                <a-input-search
                    v-model:value="searchTerm"
                    :placeholder="t('search_teacher')"
                    style="width: 300px"
                    @search="handleSearch"
                />
            </template>
        </PageHeader>

        <a-card>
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

                    <template v-if="column.key === 'teaching_times'">
                        <div class="flex flex-wrap gap-1">
                            <a-popover v-if="record.time_slots?.length > 0">
                                <template #content>
                                    <div v-for="slot in record.time_slots" :key="slot.id" class="mb-1">
                                        {{ slot.session_day }}: {{ slot.session_time_start }} - {{ slot.session_time_end }}
                                        <a-tag color="blue" class="ml-1">{{ slot.shift?.name_kh }}</a-tag>
                                    </div>
                                </template>
                                <a-badge :count="record.time_slots.length" :number-style="{ backgroundColor: '#52c41a' }">
                                    <a-button size="small" type="link">{{ t('view_details') }}</a-button>
                                </a-badge>
                            </a-popover>
                            <span v-else class="text-muted small">—</span>
                        </div>
                    </template>

                    <template v-if="column.key === 'actions'">
                        <a-button type="primary" size="small" @click="openTeachingTimeModal(record)">
                            <ClockCircleOutlined /> {{ t('configure_time') }}
                        </a-button>
                    </template>
                </template>
            </a-table>
        </a-card>

        <a-modal
            v-model:open="showModal"
            :title="t('configure_time_for') + ': ' + (selectedTeacher?.user_information?.full_name || '')"
            width="800px"
            :footer="null"
            destroy-on-close
        >
            <TeacherTeachingTimeSwitch
                v-if="selectedTeacher"
                :teacher-id="selectedTeacher.id"
            />
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import TeacherTeachingTimeSwitch from './TeacherTeachingTimeSwitch.vue'
import { ClockCircleOutlined } from '@ant-design/icons-vue'

const { t } = useI18n()

const props = defineProps({
    teachers: Object,
    timeSlots: Array,
    filters: Object
})

const loading = ref(false)
const searchTerm = ref(props.filters.search || '')
const showModal = ref(false)
const selectedTeacher = ref(null)

const columns = [
    { title: t('code'), dataIndex: 'code', key: 'code', width: 120 },
    { title: t('teacher_name'), key: 'name' },
    { title: t('teaching_times'), key: 'teaching_times' },
    { title: t('actions'), key: 'actions', align: 'center', width: 150 },
]

const paginationConfig = computed(() => ({
    total: props.teachers.total,
    current: props.teachers.current_page,
    pageSize: props.teachers.per_page,
    showSizeChanger: true,
}))

const handleSearch = () => {
    router.get(route('teachers.teaching-time.index'), { search: searchTerm.value }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => loading.value = true,
        onFinish: () => loading.value = false
    })
}

const handleTableChange = (pagination) => {
    router.get(route('teachers.teaching-time.index'), {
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

const openTeachingTimeModal = (record) => {
    selectedTeacher.value = record
    showModal.value = true
}
</script>
