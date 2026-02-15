<template>
    <AuthenticatedLayout header-title="ផ្ទាំងគ្រប់គ្រងពិន្ទុ (Score Dashboard)">
        <div class="p-6">
            <!-- Filter Bar -->
            <a-card class="mb-8 shadow-sm border-blue-100 bg-blue-50/30">
                <a-form layout="vertical">
                    <a-row :gutter="16" align="bottom">
                        <a-col :xs="24" :sm="8" :md="6">
                            <a-form-item label="ឆ្នាំសិក្សា (Year)" class="mb-0">
                                <a-select v-model:value="filters.academic_year_id" @change="reload" placeholder="ទាំងអស់" allowClear>
                                    <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                </a-select>
                            </a-form-item>
                        </a-col>
                        <a-col :xs="24" :sm="8" :md="6">
                            <a-form-item label="ឆមាស (Semester)" class="mb-0">
                                <a-select v-model:value="filters.semester_id" @change="reload" placeholder="ទាំងអស់" allowClear>
                                    <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                </a-select>
                            </a-form-item>
                        </a-col>
                        <a-col :xs="24" :sm="8" :md="8">
                            <a-form-item label="ជំនាញ (Major)" class="mb-0">
                                <a-select v-model:value="filters.major_id" @change="reload" placeholder="ទាំងអស់" allowClear show-search>
                                    <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                </a-select>
                            </a-form-item>
                        </a-col>
                        <a-col :xs="24" :md="4">
                            <div class="flex h-full items-end pb-1">
                                <a-button type="primary" block @click="reload">ស្វែងរក</a-button>
                            </div>
                        </a-col>
                    </a-row>
                </a-form>
            </a-card>

            <div class="mb-8 flex justify-between items-center">
                <div>
                    <h2 class="font-moul text-xl text-blue-900 mb-2">សូមជ្រើសរើសថ្នាក់ដែលត្រូវបញ្ចូលពិន្ទុ</h2>
                    <p class="text-gray-500">ជ្រើសរើសកាតខាងក្រោម ដើម្បីមើលបញ្ជីសិស្ស និងបញ្ចូលពិន្ទុតាមឆមាស</p>
                </div>
                <div v-if="classes.length > 0">
                    <a-tag color="blue" class="px-4 py-1 text-base rounded-full">សរុប: {{ classes.length }} ថ្នាក់</a-tag>
                </div>
            </div>

            <a-row :gutter="[24, 24]">
                <a-col v-for="cls in classes" :key="`${cls.academic_year_id}-${cls.semester_id}-${cls.major_id}-${cls.year_level}-${cls.shift_id}`" 
                    :xs="24" :sm="12" :md="12" :lg="8">
                    <a-card hoverable class="class-card group h-full flex flex-col" @click="goToSummary(cls)">
                        <template #cover>
                            <div class="card-gradient p-4 text-white relative overflow-hidden h-24 flex items-center">
                                <div class="relative z-10 w-full flex justify-between items-center">
                                    <div>
                                        <div class="text-[10px] uppercase tracking-widest opacity-80 font-mono">Academic Year {{ cls.academic_year_name }}</div>
                                        <div class="text-xl font-bold leading-tight">{{ cls.semester_name }}</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-moul text-xs opacity-80">ឆ្នាំទី {{ cls.year_level }}</div>
                                        <div class="text-[10px] opacity-70">{{ cls.shift_name }}</div>
                                    </div>
                                </div>
                                <div class="absolute -right-4 -bottom-4 opacity-10 group-hover:scale-125 transition-transform duration-500">
                                    <BookOutlined style="font-size: 80px" />
                                </div>
                            </div>
                        </template>
                        
                        <div class="p-4 flex-1 flex flex-col">
                            <div class="text-blue-900 font-bold text-base mb-4 group-hover:text-blue-600 transition-colors leading-tight min-h-[40px]">
                                {{ cls.major_name }}
                            </div>

                            <!-- Top 3 Students (Hall of Fame) -->
                            <div class="bg-gray-50 rounded-xl p-3 mb-4">
                                <div class="text-[10px] font-moul text-gray-400 mb-2 border-bottom flex items-center gap-1">
                                    <CrownOutlined class="text-orange-400" /> សិស្សឆ្នើមទាំង ៣ (Top 3)
                                </div>
                                <div v-if="cls.top_students && cls.top_students.length > 0" class="space-y-2">
                                    <div v-for="(student, idx) in cls.top_students" :key="student.enrollment_id" 
                                        class="flex items-center justify-between group/row">
                                        <div class="flex items-center gap-2">
                                            <span class="text-lg leading-none">
                                                {{ idx === 0 ? '🥇' : idx === 1 ? '🥈' : '🥉' }}
                                            </span>
                                            <a-avatar :src="student.avatar ? `/storage/${student.avatar}` : null" :size="20" class="bg-blue-100" />
                                            <div class="flex flex-col">
                                                <span class="text-xs font-semibold text-gray-700 truncate max-w-[120px]">
                                                    {{ student.latin_last_name }} {{ student.latin_first_name }}
                                                </span>
                                                <div class="flex items-center gap-2 text-[9px] text-gray-500">
                                                    <span class="font-bold">AVG: {{ Math.round(student.avg_score || 0) }}</span>
                                                    <span class="text-orange-500 font-bold">GPA: {{ (student.avg_score / 25).toFixed(2) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <a-tooltip title="មើលប័ណ្ណសរសើរ">
                                                <a-button type="text" size="small" class="p-0 text-blue-500 opacity-100 group-hover/row:opacity-100 transition-opacity" 
                                                    @click.stop="downloadCertificate(student, cls, idx + 1)">
                                                    <template #icon><EyeOutlined /></template>
                                                </a-button>
                                            </a-tooltip>
                                            <a-tooltip title="ទាញយក">
                                                <a-button type="text" size="small" class="p-0 text-green-500 opacity-100 group-hover/row:opacity-100 transition-opacity" 
                                                    @click.stop="downloadCertificate(student, cls, idx + 1)">
                                                    <template #icon><DownloadOutlined /></template>
                                                </a-button>
                                            </a-tooltip>
                                        </div>
                                    </div>
                                </div>
                                <div v-else class="py-2 text-center text-[10px] text-gray-400 italic">
                                    មិនទាន់មានពិន្ទុ
                                </div>
                            </div>

                            <div class="mt-auto flex justify-between items-center pt-3 border-t border-gray-100">
                                <a-tag color="blue" class="m-0 rounded-md">
                                    <TeamOutlined /> {{ cls.student_count }} សិស្ស
                                </a-tag>
                                <div class="flex items-center gap-2 text-blue-500 font-bold text-xs">
                                    <span>បើកថ្នាក់</span>
                                    <ArrowRightOutlined class="group-hover:translate-x-1 transition-transform" />
                                </div>
                            </div>
                        </div>
                    </a-card>
                </a-col>

                <a-col v-if="classes.length === 0" :span="24">
                    <div class="py-20 flex flex-col items-center justify-center bg-white rounded-3xl border-2 border-dashed border-gray-100">
                        <a-empty description="មិនមានទិន្នន័យថ្នាក់រៀនតាមការស្វែងរកនេះទេ" />
                    </div>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    BookOutlined, 
    TeamOutlined, 
    ArrowRightOutlined, 
    CrownOutlined,
    DownloadOutlined,
    EyeOutlined
} from '@ant-design/icons-vue'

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

<style scoped>
.font-moul {
    font-family: 'Moul', 'Khmer OS Muol Light', serif;
}

.class-card {
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 1px solid #f0f0f0;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.class-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 25px -5px rgba(0, 50, 150, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    border-color: #3b82f644;
}

.card-gradient {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #3b82f6 100%);
}

:deep(.ant-card-body) {
    padding: 0;
    height: 100%;
}
</style>
