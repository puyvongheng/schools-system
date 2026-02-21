<template>
    <AuthenticatedLayout :header-title="$t('ផ្ទាំងគ្រប់គ្រងពិន្ទុ (Score Dashboard)')">
        <a-layout style="background: transparent; padding: 24px;">
            <a-card :bordered="false" class="shadow-sm">
                <!-- Header Section -->
                <template #title>
                    <a-space direction="vertical" size="small">
                        <a-typography-title :level="2" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                            ផ្ទាំងគ្រប់គ្រងពិន្ទុ
                        </a-typography-title>
                        <a-typography-text type="secondary">
                            ពិនិត្យមើលសេចក្តីសង្ខេបនៃលទ្ធផលសិក្សាតាមថ្នាក់ និងសិស្សឆ្នើម
                        </a-typography-text>
                    </a-space>
                </template>

                <template #extra>
                    <a-space>
                        <a-tag v-if="classes.length > 0" color="blue" class="m-0 py-1 px-3 rounded-full text-base font-bold">
                            សរុប: {{ classes.length }} ថ្នាក់
                        </a-tag>
                    </a-space>
                </template>



                <!-- Filters Section -->
                <a-card size="small" :bordered="false" class="mb-8" :style="{ background: token.colorFillAlter, borderRadius: '12px' }">
                    <a-form layout="vertical">
                        <a-row :gutter="[16, 16]" align="bottom">
                            <a-col :xs="24" :sm="8" :md="7">
                                <a-form-item label="ឆ្នាំសិក្សា (Year)" class="mb-0">
                                    <a-select v-model:value="filters.academic_year_id" @change="reload" placeholder="ទាំងអស់" allowClear class="w-full">
                                        <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="8" :md="7">
                                <a-form-item label="ឆមាស (Semester)" class="mb-0">
                                    <a-select v-model:value="filters.semester_id" @change="reload" placeholder="ទាំងអស់" allowClear class="w-full">
                                        <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="8" :md="7">
                                <a-form-item label="ជំនាញ (Major)" class="mb-0">
                                    <a-select v-model:value="filters.major_id" @change="reload" placeholder="ទាំងអស់" allowClear show-search class="w-full">
                                        <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="3">
                                <a-button type="primary" block @click="reload" class="search-btn">
                                    <template #icon><SearchOutlined /></template>
                                    ស្វែងរក
                                </a-button>
                            </a-col>
                        </a-row>
                    </a-form>
                </a-card>


                

                                    
                     <div class="mb-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆ្នាំសិក្សា: </span>
                                <span class="fw-bold">
                                     {{
                                            dropdowns.academicYears.find(
                                            y => y.id === filters.academic_year_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆមាស: </span>
                                <span class="fw-bold">
                                     {{
                                            dropdowns.semesters.find(
                                            y => y.id === filters.semester_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />
                                
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំនាញ: </span>
                                <span class="fw-bold">
                                     {{
                                            dropdowns.majors.find(
                                            y => y.id === filters.major_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />
                    
                    
                            </div>
                            
                        </div>



                <!-- Class Cards Grid -->
                <div v-if="classes.length === 0" class="py-20 text-center">
                    <a-empty description="មិនមានទិន្នន័យថ្នាក់រៀនតាមការស្វែងរកនេះទេ" />
                </div>

                <a-row :gutter="[24, 24]" v-else>
                    <a-col v-for="cls in classes" :key="`${cls.academic_year_id}-${cls.semester_id}-${cls.major_id}-${cls.year_level}-${cls.shift_id}`" 
                        :xs="24" :sm="12" :lg="8">
                        <a-card hoverable class="modern-class-card" @click="goToSummary(cls)">
                            <div class="card-header pb-4 mb-4 border-b border-gray-100 flex justify-between items-start">
                                <div class="flex-1">
                                    <a-tag :color="token.colorPrimary" class="mb-2 uppercase text-[10px] tracking-wider">{{ cls.academic_year_name }}</a-tag>
                                    <div class="text-lg font-bold text-gray-800 leading-tight mb-1 truncate-2">
                                        {{ cls.major_name }}
                                    </div>
                                    <div class="text-xs text-gray-500 font-medium">
                                        {{ cls.semester_name }} • {{ cls.shift_name }}
                                    </div>
                                </div>
                                <div class="text-right ml-2">
                                    <div class="font-moul text-xs text-orange-500 mb-1">ឆ្នាំទី {{ cls.year_level }}</div>
                                    <a-badge :count="cls.student_count + ' សិស្ស'" :number-style="{ backgroundColor: '#ecf2ff', color: token.colorPrimary, boxShadow: 'none' }" />
                                </div>
                            </div>

                            <!-- Top Students Hall of Fame -->
                            <div class="hall-of-fame mb-4 p-3 rounded-xl" :style="{ background: token.colorFillAlter }">
                                <div class="flex items-center gap-2 mb-3 text-xs font-bold text-gray-400">
                                    <CrownFilled class="text-yellow-500" /> សិស្សឆ្នើមទាំង ៣ (Top 3)
                                </div>
                                
                                <div v-if="cls.top_students?.length > 0" class="space-y-3">
                                    <div v-for="(student, idx) in cls.top_students" :key="student.enrollment_id" 
                                        class="flex items-center justify-between group-student">
                                        <div class="flex items-center gap-2">
                                            <div class="rank-icon-wrapper text-lg">
                                                {{ idx === 0 ? '🥇' : idx === 1 ? '🥈' : '🥉' }}
                                            </div>
                                            <a-avatar :src="student.avatar ? `/storage/${student.avatar}` : undefined" :size="32" class="bg-blue-100 shadow-sm">
                                                {{ student.latin_last_name.charAt(0) }}
                                            </a-avatar>
                                            <div class="student-info">
                                                <div class="text-xs font-bold text-gray-700 leading-none mb-1">
                                                    {{ student.latin_last_name }} {{ student.latin_first_name }}
                                                </div>
                                                <div class="text-[10px] flex gap-2">
                                                    <span class="text-blue-500 font-bold">AVG: {{ Math.round(student.avg_score || 0) }}</span>
                                                    <span class="text-gray-400">GPA: {{ (student.avg_score / 25).toFixed(2) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex gap-1 opacity-100 lg:opacity-0 group-student:opacity-100 transition-opacity">
                                            <a-tooltip title="ប័ណ្ណសរសើរ">
                                                <a-button type="link" size="small" @click.stop="downloadCertificate(student, cls, idx + 1)">
                                                    <template #icon><FileTextOutlined /></template>
                                                </a-button>
                                            </a-tooltip>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="py-4 text-center text-xs text-gray-400 italic">
                                    <InfoCircleOutlined /> មិនទាន់មានទិន្នន័យពិន្ទុ
                                </div>
                            </div>

                            <div class="card-footer pt-3 border-t border-gray-100 flex justify-between items-center text-xs">
                                <span class="text-gray-400">ចុចដើម្បីមើលសេចក្តីសង្ខេប</span>
                                <a-space class="text-blue-500 font-bold">
                                    <span>បើកថ្នាក់</span>
                                    <ArrowRightOutlined />
                                </a-space>
                            </div>
                        </a-card>
                    </a-col>
                </a-row>
            </a-card>
        </a-layout>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    SearchOutlined, CrownFilled, ArrowRightOutlined, 
    FileTextOutlined, InfoCircleOutlined, BookOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    classes: Array,
    dropdowns: Object,
    filters: Object
})

const activeTab = ref('overview')

onMounted(() => {
    AOS.init({ duration: 800, once: true })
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

<style scoped>
.font-moul { font-family: 'Moul', serif; }
.w-full { width: 100%; }

.shadow-sm {
    box-shadow: 0 4px 15px rgba(0,0,0,0.05) !important;
}

.search-btn {
    height: 38px;
    border-radius: 8px;
    font-weight: 600;
}

.modern-class-card {
    border-radius: 20px !important;
    border: 1px solid rgba(0,0,0,0.05) !important;
    transition: all 0.3s ease !important;
    overflow: hidden;
}

.modern-class-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.08) !important;
    border-color: v-bind('token.colorPrimary') !important;
}

.truncate-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    line-clamp: 2;
    overflow: hidden;
    height: 3rem;
}

.hall-of-fame {
    transition: all 0.3s ease;
}

.group-student:hover .rank-icon-wrapper {
    transform: scale(1.15);
}

.rank-icon-wrapper {
    transition: transform 0.2s ease;
}

:deep(.ant-card-body) {
    padding: 24px !important;
}

.modern-class-card :deep(.ant-badge-count) {
    font-weight: 700;
}
</style>
