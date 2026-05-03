<script setup>
import { reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    BookOutlined,
    AppstoreOutlined,
    SearchOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    scores: Array,
    classes: Array,
    activeClass: Object,
    filters: Object
})

const filters = reactive({
    curriculum_subject_id: props.filters.curriculum_subject_id ? Number(props.filters.curriculum_subject_id) : (props.classes[0]?.id || null)
})

const handleFilter = () => {
    router.get(route('teachers.students.score'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.curriculum_subject_id, handleFilter)

const columns = [
    { title: t('student'), key: 'student', width: 250 },
    { title: t('period'), dataIndex: ['score_period', 'name'], key: 'period', width: 150 },
    { title: t('score'), dataIndex: 'score_value', key: 'score', align: 'center', width: 100 },
    { title: t('remarks'), dataIndex: 'remarks', key: 'remarks' }
]
</script>

<template>
    <Head :title="t('student_scores') || 'Student Scores'" />
    <AuthenticatedLayout :header-title="t('student_scores') || 'Student Scores'">
        <PageHeader 
            :title="t('score_management') || 'Score Management'" 
            :sub-title="activeClass ? `${activeClass.curriculum?.major_degree_level?.major?.name} - ${activeClass.subject?.name}` : ''"
        >
            <template #title>
                <div class="d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <BookOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('student_scores') || 'Student Scores' }}</h2>
                    </div>
                </div>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <a-card :bordered="false" class="filter-card mb-4 shadow-sm rounded-4">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-6">
                        <label class="filter-label"><AppstoreOutlined /> {{ t('select_class_subject') || 'Select Class & Subject' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_subject_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_a_class') || 'Select a class'"
                        >
                            <a-select-option v-for="c in classes" :key="c.id" :value="c.id">
                                {{ c.curriculum?.major_degree_level?.major?.name }} (Y{{ c.curriculum?.year_level }}) - {{ c.subject?.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </div>
            </a-card>

            <a-card :bordered="false" class="table-card shadow-sm rounded-4">
                <div v-if="!activeClass" class="text-center py-5">
                    <a-empty :description="t('no_class_selected') || 'Please select a class to view scores'" />
                </div>
                <a-table 
                    v-else
                    :columns="columns" 
                    :data-source="scores" 
                    :pagination="{ pageSize: 15 }"
                    :scroll="{ x: 800 }"
                    class="portal-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="d-flex align-items-center gap-3">
                                <AvatarTable 
                                    :src="record.student?.user_information?.avatar" 
                                    :name="record.student?.user_information?.full_name"
                                />
                                <div>
                                    <div class="font-bold text-heading">{{ record.student?.user_information?.full_name }}</div>
                                    <div class="text-xs text-muted">{{ record.student?.code }}</div>
                                </div>
                            </div>
                        </template>

                        <template v-if="column.key === 'score'">
                            <span class="fs-5 fw-bold" :style="{ color: record.score_value < 50 ? token.colorError : token.colorSuccess }">
                                {{ record.score_value }}
                            </span>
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
    background: linear-gradient(135deg, v-bind('token.colorSuccess'), v-bind('token.colorSuccessActive'));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px v-bind('token.colorSuccess + "40"');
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
