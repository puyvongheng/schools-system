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
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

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
        { title: '#', key: 'rowNo', width: 50, align: 'center', fixed: 'left' },
        { title: t('avatar'), key: 'avatar', width: 60, align: 'center', fixed: 'left' },
        { title: t('code'), dataIndex: 'code', key: 'code', width: 100, fixed: 'left', sorter: true },
        { title: t('student_name'), key: 'name', width: 220, fixed: 'left', sorter: true },
        { title: t('gender') || 'Sex', dataIndex: 'gender', key: 'gender', width: 80, align: 'center' },
        { title: t('dob') || 'DOB', dataIndex: 'dob', key: 'dob', width: 120, align: 'center' },
        { title: t('year_level') + ' 1', key: 'year_1', width: 100, align: 'center' },
        { title: t('year_level') + ' 2', key: 'year_2', width: 100, align: 'center' },
        { title: t('year_level') + ' 3', key: 'year_3', width: 100, align: 'center' },
        { title: t('year_level') + ' 4', key: 'year_4', width: 100, align: 'center' },
        { title: t('final_average') || 'Final Avg', key: 'total_avg', dataIndex: 'total_avg', width: 130, align: 'center', sorter: true, fixed: 'right' },
        { title: t('final_grade') || 'Final Grade', key: 'final_grade', width: 100, align: 'center', fixed: 'right' },
        { title: t('rank'), key: 'rank', dataIndex: 'rank', width: 80, align: 'center', sorter: true, fixed: 'right' },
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
        <a-page-header
            :title="t('multi_year_summary') || 'Multi-year Summary'"
            class="responsive-header"
            style="padding: 0 0 16px 0"
        >
            <template #extra>
                <a-space wrap>
                    <Link href="/educational/scores/settings/Grade Settings">
                        <a-button><TrophyOutlined /> {{ t('grade_settings') }}</a-button>
                    </Link>
                    <Link :href="route('educational.scores.major-total.index', filters)">
                        <a-button><TableOutlined /> {{ t('semester_summary') }}</a-button>
                    </Link>
                    <Link :href="route('educational.scores.major-total.yearly', filters)">
                        <a-button type="dashed">{{ t('annual_summary') }}</a-button>
                    </Link>
                </a-space>
            </template>
        </a-page-header>

        <a-card size="small" class="mb-4 shadow-sm border-none bg-white/60 backdrop-blur-md">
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

        <div v-if="!isFilterComplete" class="p-20 text-center bg-white rounded-lg shadow-sm border border-gray-100">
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
            :scroll="{ x: 'max-content' }"
            class="premium-table shadow-sm"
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
                    <a-tag :color="record.gender === 'ស្រី' || record.gender === 'Female' ? 'pink' : 'blue'" class="m-0 border-none font-bold">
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
                <div class="flex items-center gap-4 py-1">
                    <span class="text-xs font-bold text-gray-500 uppercase">{{ t('grade_settings') }}:</span>
                    <div class="flex flex-wrap gap-2">
                        <a-tag v-for="g in grade_settings" :key="g.id" :color="g.is_passing ? 'blue' : 'red'" class="border-none bg-gray-50">
                            <span class="font-bold">{{ g.grade }}:</span>
                            {{ Number(g.min_score) }}-{{ Number(g.max_score) }}%
                        </a-tag>
                    </div>
                </div>
            </template>
        </a-table>
    </AuthenticatedLayout>
</template>

<style scoped>
.responsive-header :deep(.ant-page-header-heading-title) {
    font-size: 1.25rem;
    font-weight: 800;
}
.premium-table :deep(.ant-table-thead > tr > th) {
    background-color: #f8fafc !important;
}
</style>
