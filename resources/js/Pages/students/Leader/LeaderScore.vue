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
    leadershipPositions: Array,
    subjects: Array,
    periods: Array,
    scoreTypes: Array,
    ranking: Array,
    filters: Object
})

const filters = reactive({
    curriculum_id: props.filters.curriculum_id ? Number(props.filters.curriculum_id) : props.curriculum.id,
    subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : (props.subjects[0]?.id || null),
    score_period_id: props.filters.score_period_id ? Number(props.filters.score_period_id) : (props.periods[0]?.id || null),
    search: props.filters.search || ''
})

const academicYears = computed(() => {
    const years = props.leadershipPositions.map(p => p.curriculum.academic_year)
    return Array.from(new Map(years.map(y => [y.id, y])).values())
})

const availableSemesters = computed(() => {
    const currentYearId = props.leadershipPositions.find(p => p.curriculum_id === filters.curriculum_id)?.curriculum?.academic_year_id
    return props.leadershipPositions
        .filter(p => p.curriculum.academic_year_id === currentYearId)
        .map(p => ({
            id: p.curriculum.id,
            name: p.curriculum.semester.name
        }))
})

const handleSearch = () => {
    router.get(route('student.leader.scores'), filters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

watch([() => filters.subject_id, () => filters.score_period_id, () => filters.curriculum_id], () => {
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
                <a-space size="middle" align="center">
                    <div class="header-icon">
                        <TrophyOutlined />
                    </div>
                    <div>
                        <a-typography-title :level="2" class="m-0 font-bold text-heading" style="margin: 0;">
                            {{ t('class_scores') || 'ពិន្ទុក្នុងថ្នាក់' }}
                        </a-typography-title>
                        <div class="text-xs text-muted">{{ curriculum.major_degree_level?.major?.name }}</div>
                    </div>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px 40px;">
            <!-- Filters -->
            <a-row :gutter="[24, 24]" class="mb-4" style="margin-bottom: 24px;">
                <a-col :xs="24" :md="6">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('academic_year') || 'ឆ្នាំសិក្សា' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_academic_year') || 'ជ្រើសរើសឆ្នាំសិក្សា'"
                        >
                            <a-select-option v-for="year in academicYears" :key="year.id" :value="props.leadershipPositions.find(p => p.curriculum.academic_year_id === year.id)?.curriculum_id">
                                {{ year.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
                <a-col :xs="24" :md="6">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('semester') || 'ឆមាស' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_semester') || 'ជ្រើសរើសឆមាស'"
                        >
                            <a-select-option v-for="sem in availableSemesters" :key="sem.id" :value="sem.id">
                                {{ sem.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
                <a-col :xs="24" :md="6">
                    <div class="filter-item">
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
                </a-col>
                <a-col :xs="24" :md="6">
                    <div class="filter-item">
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
                </a-col>
                <a-col :xs="24" :md="24">
                    <div class="filter-item">
                        <label class="filter-label"><SearchOutlined /> {{ t('search_student') || 'ស្វែងរកសិស្ស' }}</label>
                        <a-input-search
                            v-model:value="filters.search"
                            size="large"
                            :placeholder="t('search_placeholder') || 'ឈ្មោះ ឬ អត្តលេខ...'"
                            @search="handleSearch"
                            allow-clear
                            class="premium-search"
                        >
                            <template #prefix><SearchOutlined class="text-primary" /></template>
                        </a-input-search>
                    </div>
                </a-col>
            </a-row>

            <!-- Table -->
            <div v-if="!filters.subject_id" class="empty-state" style="padding: 80px 0; text-align: center;">
                <div class="empty-icon" style="margin-bottom: 16px;">
                    <FilterOutlined />
                </div>
                <a-typography-title :level="4" style="opacity: 0.5;">{{ t('select_subject_to_view') || 'សូមជ្រើសរើសមុខវិជ្ជាដើម្បីមើលពិន្ទុ' }}</a-typography-title>
            </div>

            <a-table 
                v-else
                :columns="columns" 
                :data-source="ranking" 
                :pagination="false"
                :scroll="{ x: 800 }"
                class="portal-table shadow-sm rounded-4 overflow-hidden"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'rank'">
                        <div class="rank-badge" :class="{'top-rank': record.rank <= 3}">
                            {{ record.rank }}
                        </div>
                    </template>

                    <template v-if="column.key === 'student'">
                        <div style="display: flex; align-items: center; gap: 12px; padding: 8px 16px;">
                            <AvatarTable 
                                :avatar="record.avatar" 
                                :firstName="record.latin_name" 
                                :size="36"
                            />
                            <div>
                                <div class="font-bold text-heading" style="font-size: 14px;">{{ record.khmer_name }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ record.latin_name }}</div>
                            </div>
                        </div>
                    </template>

                    <template v-if="column.key.startsWith('type_')">
                        <span :class="record[column.key]?.is_passing ? 'text-success' : 'text-danger'" style="font-weight: 600;">
                            {{ record[column.key]?.value || 0 }}
                        </span>
                    </template>

                    <template v-if="column.key === 'total'">
                        <span style="font-weight: 700; color: v-bind('token.colorPrimary'); font-size: 14px;">{{ record.total }}</span>
                    </template>
                </template>
            </a-table>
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

.portal-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-weight: 700;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 0.5px;
}

.portal-table :deep(.ant-table-tbody > tr > td) {
    padding: 12px 16px;
}

.premium-search :deep(.ant-input-affix-wrapper) {
    border-radius: 12px;
}

.empty-state {
    color: v-bind('token.colorTextDisabled');
}

.empty-icon {
    font-size: 64px;
    opacity: 0.2;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }
</style>






