<script setup>
import { reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    TeamOutlined,
    SearchOutlined,
    AppstoreOutlined,
    BookOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    students: Object,
    classes: Array,
    filters: Object
})

const filters = reactive({
    curriculum_id: props.filters.curriculum_id ? Number(props.filters.curriculum_id) : (props.classes[0]?.curriculum_id || null),
    search: props.filters.search || ''
})

const handleFilter = () => {
    router.get(route('teachers.students'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.curriculum_id, handleFilter)
watch(() => filters.search, handleFilter)

const columns = [
    { title: t('student'), key: 'student', width: 250 },
    { title: t('code'), dataIndex: 'code', key: 'code', width: 150 },
    { title: t('gender'), key: 'gender', align: 'center', width: 100 },
    { title: t('contact'), key: 'contact', width: 200 }
]
</script>

<template>
    <Head :title="t('student_list') || 'Student List'" />
    <AuthenticatedLayout :header-title="t('my_students') || 'My Students'">
        <PageHeader 
            :title="t('student_directory') || 'Student Directory'" 
            :sub-title="t('view_and_manage_students_in_your_classes') || 'View and manage students in your assigned classes'"
        >
            <template #title>
                <div class="d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <TeamOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('my_students') || 'My Students' }}</h2>
                    </div>
                </div>
            </template>
        </PageHeader>
        <div class="p-4 p-md-5">
            <a-card :bordered="false" class="filter-card mb-4 shadow-sm rounded-4">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="filter-label"><AppstoreOutlined /> {{ t('select_class') || 'Select Class' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_a_class') || 'Select a class'"
                        >
                            <a-select-option v-for="c in classes" :key="c.id" :value="c.curriculum_id">
                                {{ c.curriculum?.major_degree_level?.major?.name }} - {{ c.subject?.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                    <div class="col-12 col-md-7">
                        <label class="filter-label"><SearchOutlined /> {{ t('search_student') || 'Search Student' }}</label>
                        <a-input 
                            v-model:value="filters.search" 
                            size="large" 
                            :placeholder="t('search_placeholder_student') || 'Search by name or code...'"
                            allow-clear
                        >
                            <template #prefix><SearchOutlined class="text-muted" /></template>
                        </a-input>
                    </div>
                </div>
            </a-card>

            <a-card :bordered="false" class="table-card shadow-sm rounded-4">
                <a-table 
                    :columns="columns" 
                    :data-source="students.data" 
                    :pagination="{ 
                        total: students.total, 
                        current: students.current_page, 
                        pageSize: students.per_page,
                        onChange: (page) => router.get(route('teachers.students'), { ...filters, page }, { preserveState: true })
                    }"
                    :scroll="{ x: 800 }"
                    class="portal-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="d-flex align-items-center gap-3">
                                <AvatarTable 
                                    :avatar="record.user_information?.avatar" 
                                    :firstName="record.user_information?.full_name"
                                />
                                <div>
                                    <div class="font-bold text-heading">{{ record.user_information?.full_name }}</div>
                                    <div class="text-xs text-muted">{{ record.user_information?.latin_full_name }}</div>
                                </div>
                            </div>
                        </template>

                        <template v-if="column.key === 'gender'">
                            <a-tag :color="record.user_information?.gender === 'female' ? 'pink' : 'blue'" class="rounded-pill px-3">
                                {{ record.user_information?.gender === 'female' ? 'Female' : 'Male' }}
                            </a-tag>
                        </template>

                        <template v-if="column.key === 'contact'">
                            <div class="text-xs">
                                <div v-if="record.user_information?.phone"><i class="bi bi-telephone me-1"></i> {{ record.user_information.phone }}</div>
                                <div v-if="record.user_information?.email" class="text-muted"><i class="bi bi-envelope me-1"></i> {{ record.user_information.email }}</div>
                            </div>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.header-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, v-bind('token.colorPrimary'), v-bind('token.colorPrimaryActive'));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px v-bind('token.colorPrimary + "40"');
}

.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: v-bind('token.colorTextDescription');
}

.portal-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-weight: 700;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }
</style>
