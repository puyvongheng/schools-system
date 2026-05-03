<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Head } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    TrophyOutlined, 
    SearchOutlined,
    BookOutlined,
    CalendarOutlined,
    TeamOutlined,
    FilterOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    curriculum: Object,
    subjects: Array,
    periods: Array,
    scoreTypes: Array,
    ranking: Array,
    filters: Object
})

const filters = reactive({
    subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : (props.subjects[0]?.id || null),
    score_period_id: props.filters.score_period_id ? Number(props.filters.score_period_id) : (props.periods[0]?.id || null),
    search: props.filters.search || ''
})

const handleSearch = () => {
    router.get(route('student.leader.scores'), filters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

watch([() => filters.subject_id, () => filters.score_period_id], () => {
    handleSearch()
})

const columns = computed(() => {
    const baseCols = [
        { title: '#', key: 'rank', align: 'center', width: 60, fixed: 'left' },
        { title: t('student'), key: 'student', fixed: 'left', width: 250 },
        { title: t('id'), dataIndex: 'code', key: 'code', width: 120 },
    ]

    const typeCols = props.scoreTypes.map(type => ({
        title: type.name,
        key: `type_${type.id}`,
        align: 'center',
        width: 100
    }))

    return [
        ...baseCols,
        ...typeCols,
        { title: t('total'), dataIndex: 'total', key: 'total', align: 'center', width: 100, fixed: 'right' }
    ]
})

const currentSubject = computed(() => 
    props.subjects.find(s => s.id === filters.subject_id)
)
</script>

<template>
    <Head :title="t('class_scores') || 'ពិន្ទុក្នុងថ្នាក់'" />
    <AuthenticatedLayout :header-title="t('class_scores') || 'លទ្ធផលសិក្សាក្នុងថ្នាក់'">
        <PageHeader 
            :title="t('class_scores') || 'ពិនិត្យពិន្ទុមិត្តរួមថ្នាក់'" 
            :sub-title="curriculum.name"
        >
            <template #title>
                <div class="d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <TrophyOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('class_scores') || 'ពិន្ទុក្នុងថ្នាក់' }}</h2>
                        <div class="text-xs text-muted">{{ curriculum.major_degree_level?.major?.name }}</div>
                    </div>
                </div>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <!-- Filters -->
            <a-card :bordered="false" class="filter-card mb-4">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="filter-label"><BookOutlined /> {{ t('subject') }}</label>
                        <a-select
                            v-model:value="filters.subject_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_subject')"
                            show-search
                            :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0"
                        >
                            <a-select-option v-for="s in subjects" :key="s.id" :value="s.id" :label="s.name">
                                {{ s.name }} ({{ s.code }})
                            </a-select-option>
                        </a-select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="filter-label"><CalendarOutlined /> {{ t('period') }}</label>
                        <a-select
                            v-model:value="filters.score_period_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_period')"
                        >
                            <a-select-option v-for="p in periods" :key="p.id" :value="p.id">
                                {{ p.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="filter-label"><SearchOutlined /> {{ t('search_student') || 'ស្វែងរកសិស្ស' }}</label>
                        <a-input-search
                            v-model:value="filters.search"
                            size="large"
                            :placeholder="t('search_placeholder') || 'ឈ្មោះ ឬ អត្តលេខ...'"
                            @search="handleSearch"
                        />
                    </div>
                </div>
            </a-card>

            <!-- Table -->
            <a-card :bordered="false" class="table-card">
                <div v-if="!filters.subject_id" class="empty-state py-5 text-center">
                    <div class="empty-icon mb-3">
                        <FilterOutlined />
                    </div>
                    <h4>{{ t('select_subject_to_view') || 'សូមជ្រើសរើសមុខវិជ្ជាដើម្បីមើលពិន្ទុ' }}</h4>
                </div>

                <a-table 
                    v-else
                    :columns="columns" 
                    :data-source="ranking" 
                    :pagination="false"
                    :scroll="{ x: 800 }"
                    class="score-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'rank'">
                            <div class="rank-badge" :class="{'top-rank': record.rank <= 3}">
                                {{ record.rank }}
                            </div>
                        </template>

                        <template v-if="column.key === 'student'">
                            <div class="d-flex align-items-center gap-3">
                                <AvatarTable 
                                    :avatar="record.avatar" 
                                    :firstName="record.latin_name" 
                                    :size="32"
                                />
                                <div>
                                    <div class="font-bold text-sm">{{ record.khmer_name }}</div>
                                    <div class="text-xs text-muted">{{ record.latin_name }}</div>
                                </div>
                            </div>
                        </template>

                        <template v-if="column.key.startsWith('type_')">
                            <span :class="record[column.key]?.is_passing ? 'text-success' : 'text-danger'">
                                {{ record[column.key]?.value || 0 }}
                            </span>
                        </template>

                        <template v-if="column.key === 'total'">
                            <span class="font-bold text-primary">{{ record.total }}</span>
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

.filter-card, .table-card {
    border-radius: 20px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.04);
}

.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: v-bind('token.colorTextDescription');
}

.rank-badge {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: v-bind('token.colorFillAlter');
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 12px;
}

.top-rank {
    background: v-bind('token.colorPrimary');
    color: white;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }

.score-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-weight: 700;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 0.5px;
}

.empty-state {
    color: v-bind('token.colorTextDisabled');
}

.empty-icon {
    font-size: 48px;
    opacity: 0.2;
}
</style>
