<template>
    <AuthenticatedLayout :header-title="t('score_dashboard')">
        <a-card :bordered="false" class="shadow-sm">
            <template #title>
                <a-space direction="vertical" size="small">
                    <a-typography-title :level="2" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                        {{ t('score_dashboard_title') }}
                    </a-typography-title>
                    <a-typography-text type="secondary">
                        {{ t('score_dashboard_subtitle') }}
                    </a-typography-text>
                </a-space>
            </template>

            <template #extra>
                <a-tag v-if="classes.length > 0" color="blue" class="m-0 py-1 px-3 rounded-full text-base font-bold">
                    {{ t('total_n_classes', { count: classes.length }) }}
                </a-tag>
            </template>

            <a-form layout="vertical" class="mb-6">
                <a-row :gutter="[16, 16]" align="bottom">
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-form-item :label="t('academic_year_desc')" class="mb-0">
                            <a-select v-model:value="filters.academic_year_id" @change="reload" :placeholder="t('all')" allowClear class="w-full">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6">
                        <a-form-item :label="t('semester_desc')" class="mb-0">
                            <a-select v-model:value="filters.semester_id" @change="reload" :placeholder="t('all')" allowClear class="w-full">
                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="8">
                        <a-form-item :label="t('major_desc')" class="mb-0">
                            <a-select v-model:value="filters.major_id" @change="reload" :placeholder="t('all')" allowClear show-search class="w-full">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-button type="primary" block @click="reload" size="large">
                            <template #icon><SearchOutlined /></template>
                            {{ t('search') }}
                        </a-button>
                    </a-col>
                </a-row>
            </a-form>

            <a-row class="mb-6 bg-blue-50 p-4 rounded-lg border border-blue-100">
                <a-col :span="24">
                    <a-space :size="0" split>
                        <a-statistic :title="t('academic_year')" :value="dropdowns.academicYears.find(y => y.id === filters.academic_year_id)?.name || '...'" class="px-4">
                            <template #prefix><CalendarOutlined class="text-blue-500 mr-2" /></template>
                        </a-statistic>
                        <a-statistic :title="t('semester')" :value="dropdowns.semesters.find(s => s.id === filters.semester_id)?.name || '...'" class="px-4">
                            <template #prefix><BookOutlined class="text-blue-500 mr-2" /></template>
                        </a-statistic>
                        <a-statistic :title="t('major')" :value="dropdowns.majors.find(m => m.id === filters.major_id)?.name || '...'" class="px-4">
                            <template #prefix><AppstoreOutlined class="text-blue-500 mr-2" /></template>
                        </a-statistic>
                    </a-space>
                </a-col>
            </a-row>

            <a-row v-if="classes.length === 0">
                <a-col :span="24" class="py-20">
                    <a-empty :description="t('msg_no_classes_found')" />
                </a-col>
            </a-row>

            <a-row :gutter="[24, 24]" v-else>
                <a-col v-for="cls in classes" :key="cls.id" :xs="24" :sm="12" :lg="8">
                    <a-card hoverable @click="goToSummary(cls)" class="overflow-hidden border-gray-200">
                        <a-row justify="space-between" align="top" class="mb-4">
                            <a-col :span="16">
                                <a-tag :color="token.colorPrimary" class="mb-2 uppercase text-[10px] tracking-wider">{{ cls.academic_year_name }}</a-tag>
                                <div class="text-lg font-bold text-gray-800 leading-tight mb-1">
                                    {{ cls.major_name }}
                                </div>
                                <div class="text-xs text-gray-500 font-medium">
                                    {{ cls.semester_name }} • {{ cls.shift_name }}
                                </div>
                            </a-col>
                            <a-col :span="8" class="text-right">
                                <div class="font-moul text-xs text-orange-500 mb-1">{{ t('year_level') }} {{ cls.year_level }}</div>
                                <a-badge :count="cls.student_count + ' ' + t('student')" :number-style="{ backgroundColor: '#ecf2ff', color: token.colorPrimary, boxShadow: 'none' }" />
                            </a-col>
                        </a-row>

                        <a-divider class="my-3" />

                        <div class="mb-4 p-3 rounded-xl" :style="{ background: token.colorFillAlter }">
                            <div class="flex items-center gap-2 mb-3 text-xs font-bold text-gray-400">
                                <CrownFilled class="text-yellow-500" /> {{ t('top_3_students') }}
                            </div>
                            
                            <a-list v-if="cls.top_students?.length > 0" item-layout="horizontal" :data-source="cls.top_students" size="small" :split="false">
                                <template #renderItem="{ item, index }">
                                    <a-list-item class="px-0 py-1 border-none group">
                                        <a-list-item-meta>
                                            <template #avatar>
                                                <a-space>
                                                    <span class="text-lg">{{ index === 0 ? '🥇' : index === 1 ? '🥈' : '🥉' }}</span>
                                                    <a-avatar :src="item.avatar ? `/storage/${item.avatar}` : undefined">
                                                        {{ item.latin_last_name?.charAt(0) }}
                                                    </a-avatar>
                                                </a-space>
                                            </template>
                                            <template #title>
                                                <span class="text-xs font-bold">{{ item.latin_last_name }} {{ item.latin_first_name }}</span>
                                            </template>
                                            <template #description>
                                                <div class="text-[10px]">
                                                    <span class="text-blue-500 font-bold">AVG: {{ Math.round(item.avg_score || 0) }}</span>
                                                    <a-divider type="vertical" />
                                                    <span class="text-gray-400">GPA: {{ (item.avg_score / 25).toFixed(2) }}</span>
                                                </div>
                                            </template>
                                        </a-list-item-meta>
                                        <template #actions>
                                            <a-tooltip :title="t('certificate')">
                                                <a-button type="text" size="small" @click.stop="downloadCertificate(item, cls, index + 1)">
                                                    <template #icon><FileTextOutlined /></template>
                                                </a-button>
                                            </a-tooltip>
                                        </template>
                                    </a-list-item>
                                </template>
                            </a-list>
                            <div v-else class="py-4 text-center text-xs text-gray-400 italic">
                                <InfoCircleOutlined /> {{ t('msg_no_score_data_yet') }}
                            </div>
                        </div>

                        <a-row justify="space-between" align="middle" class="pt-2 border-t border-gray-100">
                            <a-col>
                                <span class="text-gray-400 text-xs">{{ t('click_to_view_summary') }}</span>
                            </a-col>
                            <a-col>
                                <a-typography-link class="font-bold flex items-center gap-1">
                                    {{ t('open_class') }} <ArrowRightOutlined />
                                </a-typography-link>
                            </a-col>
                        </a-row>
                    </a-card>
                </a-col>
            </a-row>
        </a-card>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'

const { t } = useI18n()
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    SearchOutlined, CrownFilled, ArrowRightOutlined, 
    FileTextOutlined, InfoCircleOutlined, BookOutlined,
    CalendarOutlined, AppstoreOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    classes: Array,
    dropdowns: Object,
    filters: Object
})

const filters = ref({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_id: props.filters.major_id ? Number(props.filters.major_id) : null,
})

const reload = () => {
    router.get(route('educational.scores.dashboard'), filters.value, {
        preserveState: true,
        replace: true
    })
}

const goToSummary = (cls) => {
    router.get(route('educational.scores.major-total.index'), {
        academic_year_id: cls.academic_year_id,
        semester_id: cls.semester_id,
        major_id: cls.major_id,
        year_level: cls.year_level,
        shift_id: cls.shift_id
    })
}

const downloadCertificate = (student, cls, rank) => {
    const url = route('educational.scores.certificate.pdf', {
        enrollment_id: student.enrollment_id,
        semester_id: cls.semester_id,
        rank: rank
    })
    window.open(url, '_blank')
}
</script>