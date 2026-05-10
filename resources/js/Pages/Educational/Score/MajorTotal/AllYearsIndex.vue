<script setup>
import { ref, reactive, computed, watch, h } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Link } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import {
    ReloadOutlined,
    SearchOutlined,
    TrophyOutlined,
    TableOutlined,
    InfoCircleOutlined,
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    dropdowns: Object,
    filters: Object,
    grade_settings: Array,
})

const localStudents = ref([...props.data])
const isLoading = ref(false)

const filters = reactive({
    generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    search: props.filters.search ?? '',
})

watch(() => props.data, v => (localStudents.value = [...v]))

const isFilterComplete = computed(() => {
    return filters.major_degree_level_id
})

const columns = computed(() => {
    return [
        { title: '#', key: 'rowNo', align: 'center', fixed: 'left' },
        { title: t('avatar'), key: 'avatar', align: 'center', fixed: 'left' },
        { title: t('code'), dataIndex: 'code', key: 'code', fixed: 'left', sorter: true },
        { title: t('student_name'), key: 'name', fixed: 'left', sorter: true },
        { title: t('gender') || 'Sex', dataIndex: 'gender', key: 'gender', align: 'center' },
        { title: t('dob') || 'DOB', dataIndex: 'dob', key: 'dob', align: 'center' },
        { title: t('year_level') + ' 1', key: 'year_1', align: 'center' },
        { title: t('year_level') + ' 2', key: 'year_2', align: 'center' },
        { title: t('year_level') + ' 3', key: 'year_3', align: 'center' },
        { title: t('year_level') + ' 4', key: 'year_4', align: 'center' },
        { title: t('final_average') || 'Final Avg', key: 'total_avg', dataIndex: 'total_avg', align: 'center', sorter: true, fixed: 'right' },
        { title: t('final_grade') || 'Final Grade', key: 'final_grade', align: 'center', fixed: 'right' },
        { title: t('rank'), key: 'rank', dataIndex: 'rank', align: 'center', sorter: true, fixed: 'right' },
    ]
})

const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.major-total.all-years'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isLoading.value = false),
    })
}

const resolveGradeInfo = (score) => {
    if (!props.grade_settings || score == null) return { grade: '—', is_passing: false }
    const s = Number(score)
    const g = props.grade_settings.find(gs => s >= Number(gs.min_score) && s <= Number(gs.max_score))
    return g || { grade: '—', is_passing: false }
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('multi_year_summary') || 'Multi-year Summary'">
        <PageHeader :title="t('multi_year_summary') || 'Multi-year Summary'">
            <template #extra>
                <Link href="/educational/scores/settings/Grade Settings">
                    <a-button><TrophyOutlined /> {{ t('grade_settings') }}</a-button>
                </Link>
                <Link :href="route('educational.scores.major-total.index', filters)">
                    <a-button><TableOutlined /> {{ t('semester_summary') }}</a-button>
                </Link>
                <Link :href="route('educational.scores.major-total.yearly', filters)">
                    <a-button type="dashed">{{ t('annual_summary') }}</a-button>
                </Link>
            </template>
        </PageHeader>

        <!-- Filter Bar -->
        <a-card class="mb-4 border-0 shadow-sm" :body-style="{ padding: '16px' }">
            <a-form layout="vertical">
                <a-row :gutter="[12, 0]">
                    <a-col :xs="24" :md="6">
                        <a-form-item :label="t('generation')">
                            <a-select v-model:value="filters.generation_id" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="g in dropdowns.generations" :key="g.id" :value="g.id">{{ g.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="10">
                        <a-form-item :label="t('major')">
                            <a-select v-model:value="filters.major_degree_level_id" show-search allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="8">
                        <a-form-item :label="t('search')">
                            <a-input v-model:value="filters.search" allow-clear @pressEnter="reload">
                                <template #prefix><SearchOutlined class="text-gray-300" /></template>
                            </a-input>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <div v-if="!isFilterComplete" class="py-20 text-center bg-white rounded-4 shadow-sm">
            <a-empty :description="t('msg_please_select_major') || 'Please select a Major to view results'" />
        </div>
        
        <a-table
            v-else
            :columns="columns"
            :data-source="localStudents"
            :loading="isLoading"
            :pagination="false"
            row-key="student_id"
            size="small"
            bordered
            :scroll="{ x: 'max-content', y: 'calc(100vh - 400px)' }"
            class="shadow-sm rounded-4 overflow-hidden"
        >
            <template #bodyCell="{ column, record, index }">
                <template v-if="column.key === 'rowNo'">
                    <span class="text-xs text-gray-400">{{ index + 1 }}</span>
                </template>

                <template v-if="column.key === 'avatar'">
                    <a-avatar :size="32" :src="record.avatar ? `/storage/${record.avatar}` : null" class="border border-gray-100 shadow-sm">
                        {{ record.khmer_name?.charAt(0) }}
                    </a-avatar>
                </template>

                <template v-if="column.key === 'name'">
                    <div class="flex flex-col leading-tight">
                        <small class="text-gray-400 uppercase text-[10px]">{{ record.latin_name }}</small>
                        <span class="font-bold text-sm">{{ record.khmer_name }}</span>
                    </div>
                </template>

                <template v-if="column.key === 'gender'">
                    <a-tag :color="record.gender === 'ស្រី' || record.gender === 'Female' ? 'pink' : 'blue'" size="small" class="m-0 border-none font-bold">
                        {{ record.gender }}
                    </a-tag>
                </template>

                <template v-if="column.key === 'dob'">
                    <span class="text-xs font-medium text-gray-600">
                         {{ record.dob ? new Date(record.dob).toLocaleDateString('en-GB') : '—' }}
                    </span>
                </template>

                <template v-if="column.key.startsWith('year_') && !column.key.endsWith('_grade')">
                    <div class="flex flex-col items-center">
                        <Link 
                            v-if="record[column.key] != null"
                            :href="route('educational.scores.major-total.yearly', { 
                                academic_year_id: record[column.key + '_ay_id'],
                                major_degree_level_id: filters.major_degree_level_id,
                                generation_id: filters.generation_id,
                                year_level: column.key.split('_')[1]
                            })"
                            class="hover:opacity-80 transition-opacity flex flex-col items-center"
                        >
                            <span class="font-bold text-blue-600">
                                {{ record[column.key] }}%
                            </span>
                            <a-tag 
                                v-if="record[column.key + '_grade']"
                                :color="resolveGradeInfo(record[column.key]).is_passing ? 'success' : 'error'"
                                size="small"
                                class="text-[9px] px-1 h-4 leading-3 mt-1 font-bold border-none"
                            >
                                {{ record[column.key + '_grade'] }}
                            </a-tag>
                        </Link>
                        <span v-else class="text-gray-300 text-xs">—</span>
                    </div>
                </template>

                <template v-if="column.key === 'total_avg'">
                    <a-typography-text strong :type="record.total_avg < 50 ? 'danger' : 'success'" class="text-lg">
                        {{ record.total_avg }}%
                    </a-typography-text>
                </template>

                <template v-if="column.key === 'final_grade'">
                    <a-tag 
                        :color="record.is_passing ? 'green' : 'red'"
                        class="m-0 font-bold px-3 py-1 text-sm rounded-md shadow-sm border-none"
                        :style="{ color: '#fff', backgroundColor: record.is_passing ? '#22c55e' : '#ef4444' }"
                    >
                        {{ record.final_grade }}
                    </a-tag>
                </template>

                <template v-if="column.key === 'rank'">
                    <a-tag :color="record.rank <= 3 ? 'gold' : 'blue'" class="m-0 font-black border-none">
                        #{{ record.rank }}
                    </a-tag>
                </template>
            </template>

                <template #footer v-if="grade_settings?.length">
                    <div class="p-3 border-top  rounded-bottom">
                        <div class="d-flex align-items-center gap-2 mb-2 text-muted">
                             <InfoCircleOutlined class="text-primary" />
                             <span class="fw-bold text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                                 ចំណាំ (Note) : Grade & Description
                             </span>
                        </div>
                        <a-row :gutter="[16, 8]">
                            <a-col v-for="g in grade_settings" :key="g.id" :xs="12" :sm="8" :md="4">
                                <div class="d-flex align-items-baseline gap-2">
                                    <span 
                                        class="fw-bolder" 
                                        :class="g.is_passing ? 'text-primary' : 'text-danger'"
                                        style="font-size: 14px; min-width: 25px;"
                                    >
                                        {{ g.grade }}
                                    </span>
                                    <div class="d-flex flex-column line-height-tight">
                                        <span class=" fw-medium" style="font-size: 11px;">
                                            {{ g.description }}
                                        </span>
                                        <span class="text-muted fst-italic" style="font-size: 10px;">
                                            ({{ Number(g.min_score) }}-{{ Number(g.max_score) }}%)
                                        </span>
                                    </div>
                                </div>
                            </a-col>
                        </a-row>
                    </div>
                </template>
        </a-table>
    </AuthenticatedLayout>
</template>






