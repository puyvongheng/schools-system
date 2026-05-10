<template>
    <AuthenticatedLayout :header-title="t('auto_promotion')">
        <a-page-header
            :title="t('auto_promotion')"
            style="padding: 0 0 16px 0"
        >
            <template #subTitle>
                <span class="text-xs text-gray-500 italic">ប្រព័ន្ធដឹកនាំការឡើងថ្នាក់ដោយស្វ័យប្រវត្តិ (Smart Auto-Promotion Engine)</span>
            </template>
            <template #extra>
                <a-button 
                    type="primary" 
                    size="large"
                    background="linear-gradient(135deg, #1890ff 0%, #096dd9 100%)"
                    :disabled="!filters.academic_year_id || !filters.semester_id || !students.length || jobStatus.status === 'processing'"
                    @click="confirmVisible = true"
                >
                    <template #icon><ThunderboltOutlined /></template>
                    ឡើងថ្នាក់សិស្សទាំងអស់ (Promote All Students)
                </a-button>
            </template>
        </a-page-header>

        <!-- ── Progress Display ── -->
        <a-card v-if="jobStatus.status === 'processing' || jobStatus.status === 'completed'" class="mb-4 border-blue-500 bg-blue-50">
            <div class="flex flex-col gap-2">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-blue-800">
                        <LoadingOutlined v-if="jobStatus.status === 'processing'" class="mr-2" />
                        {{ jobStatus.status === 'processing' ? 'កំពុងរុញសិស្សឡើងថ្នាក់...' : 'ការឡើងថ្នាក់ត្រូវបានបញ្ចប់!' }}
                    </span>
                    <span class="text-blue-600 font-bold">{{ jobStatus.percent }}%</span>
                </div>
                <a-progress 
                    :percent="jobStatus.percent" 
                    :status="jobStatus.status === 'processing' ? 'active' : 'success'" 
                    :stroke-color="{ '0%': '#108ee9', '100%': '#87d068' }"
                />
                <div class="text-[10px] text-blue-400">
                    បានសន្សំ: {{ jobStatus.processed }} / {{ jobStatus.total }} នាក់
                </div>
            </div>
        </a-card>

        <!-- ── Filter Bar ── -->
        <a-card class="mb-4 shadow-sm border-blue-50">
            <template #title>
                <span class="text-sm font-bold text-blue-600">
                    <SearchOutlined class="mr-1" /> ជ្រើសរើសឆ្នាំសិក្សា និងឆមាស ដែលត្រូវឱ្យឡើងថ្នាក់
                </span>
            </template>
            <a-form layout="vertical">
                <a-row :gutter="[16, 16]" align="bottom">
                    <a-col :xs="24" :sm="12" :md="10">
                        <a-form-item :label="t('source_academic_year')">
                            <a-select 
                                v-model:value="filters.academic_year_id" 
                                :options="academicYearOptions" 
                                size="large"
                                placeholder="-- ជ្រើសរើសឆ្នាំសិក្សាបច្ចុប្បន្ន --"
                                @change="reload" 
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="10">
                        <a-form-item :label="t('source_semester')">
                            <a-select 
                                v-model:value="filters.semester_id" 
                                :options="semesterOptions" 
                                size="large"
                                placeholder="-- ជ្រើសរើសឆមាសបច្ចុប្បន្ន --"
                                @change="reload" 
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :md="4">
                        <a-button danger block size="large" @click="resetFilters">
                            <template #icon><RedoOutlined /></template>
                            Reset
                        </a-button>
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <!-- ── Summary Statistics ── -->
        <div v-if="students.length" class="mb-4 grid grid-cols-1 md:grid-cols-3 gap-4">
            <a-card size="small" class="border-l-4 border-l-blue-500 shadow-sm">
                <div class="flex justify-between items-center">
                    <span class="text-gray-500 text-xs text-uppercase font-bold">សិស្សសរុប (Total)</span>
                    <span class="text-xl font-bold">{{ students.length }}</span>
                </div>
            </a-card>
            <a-card size="small" class="border-l-4 border-l-green-500 shadow-sm">
                <div class="flex justify-between items-center">
                    <span class="text-gray-500 text-xs text-uppercase font-bold">អាចឡើងថ្នាក់បាន (Ready)</span>
                    <span class="text-xl font-bold text-green-600">{{ students.filter(s => s.next_step).length }}</span>
                </div>
            </a-card>
            <a-card size="small" class="border-l-4 border-l-red-500 shadow-sm">
                <div class="flex justify-between items-center">
                    <span class="text-gray-500 text-xs text-uppercase font-bold">ខ្វះថ្នាក់គោលដៅ (No Class)</span>
                    <span class="text-xl font-bold text-red-600">{{ students.filter(s => !s.next_step).length }}</span>
                </div>
            </a-card>
        </div>

        <!-- ── Student List (View Only) ── -->
        <a-card :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm">
            <a-table
                :columns="columns"
                :data-source="students"
                row-key="id"
                size="middle"
                :pagination="{ pageSize: 50 }"
                bordered
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'avatar'">
                        <a-avatar :size="40" :src="record.user_information?.avatar ? `/storage/${record.user_information.avatar}` : null" class="border border-gray-100 shadow-sm">
                            {{ record.user_information?.first_name?.charAt(0) }}
                        </a-avatar>
                    </template>
                    <template v-if="column.key === 'name'">
                        <div class="flex flex-col">
                            <span class="font-bold text-gray-800">{{ record.user_information?.full_name_kh || record.user_information?.full_latin_name }}</span>
                            <div class="flex items-center gap-2">
                                <a-tag color="blue" class="m-0 text-[10px]">{{ record.code }}</a-tag>
                                <span class="text-[10px] text-gray-400 capitalize">{{ record.user_information?.gender }}</span>
                            </div>
                        </div>
                    </template>
                    <template v-if="column.key === 'current_class'">
                        <div v-if="record.enrollments?.length" class="flex flex-col bg-gray-50 p-1 px-2 rounded border border-gray-100">
                             <span class="text-xs font-bold text-blue-700">{{ record.enrollments[0]?.curriculum?.major_degree_level?.major?.name }}</span>
                             <div class="flex items-center gap-2 text-[10px] text-gray-500">
                                <span>ឆ្នាំទី {{ record.enrollments[0]?.curriculum?.year_level }}</span>
                                <span class="text-gray-300">|</span>
                                <span>វេន: {{ record.enrollments[0]?.curriculum?.study_shift?.name }}</span>
                             </div>
                        </div>
                    </template>
                    <template v-if="column.key === 'next_step'">
                        <div v-if="record.next_step" class="flex items-center gap-2 bg-green-50 p-1 px-2 rounded border border-green-100">
                             <div class="flex flex-col flex-1">
                                <span class="text-xs font-bold text-green-700">{{ record.next_step?.name }}</span>
                                <span class="text-[10px] text-green-600">ឆមាសទី {{ record.next_step?.semester_id }} | ឆ្នាំទី {{ record.next_step?.year_level }}</span>
                             </div>
                             <ArrowRightOutlined class="text-green-400" />
                        </div>
                        <div v-else class="flex items-center gap-2 text-red-500 italic text-xs font-bold">
                            <AlertOutlined /> Missing Target Class
                        </div>
                    </template>
                </template>
            </a-table>
            
            <div v-if="!students.length && filters.academic_year_id" class="p-24 text-center">
                <a-empty :description="t('no_students_found_for_promotion')" />
            </div>
            <div v-if="!filters.academic_year_id" class="p-24 text-center text-gray-400 flex flex-col items-center gap-2">
                <SearchOutlined class="text-4xl opacity-20" />
                <span>សូមជ្រើសរើស **ឆ្នាំសិក្សា** និង **ឆមាស** ដើម្បីចាប់ផ្តើម</span>
            </div>
        </a-card>

        <!-- ── Confirmation Modal ── -->
        <a-modal
            v-model:open="confirmVisible"
            title="បញ្ជាក់ការឡើងថ្នាក់សិស្សទាំងអស់"
            @ok="submitPromotion"
            :confirm-loading="isPromoting"
            width="550px"
            ok-text="យល់ព្រមរុញឡើងថ្នាក់ (Proceed)"
            cancel-text="បោះបង់"
        >
            <div class="py-4 flex flex-col gap-4">
                <div class="flex items-center gap-4 p-4 bg-orange-50 border border-orange-100 rounded-lg">
                    <div class="bg-orange-500 p-3 rounded-full text-white text-xl shadow-lg animate-pulse">
                        <ThunderboltOutlined />
                    </div>
                    <div>
                        <h4 class="m-0 font-bold text-orange-900 text-lg">បេសកកម្មឡើងថ្នាក់ទ្រង់ទ្រាយធំ!</h4>
                        <p class="m-0 text-xs text-orange-800 font-medium">សិស្សទាំងអស់ក្នុងឆមាសដែលបានរើស នឹងត្រូវបានឡើងថ្នាក់ដោយស្វ័យប្រវត្តិ។</p>
                    </div>
                </div>

                <a-alert
                    v-if="students.filter(s => !s.next_step).length > 0"
                    type="warning"
                    show-icon
                    :message="`មានសិស្ស ${students.filter(s => !s.next_step).length} នាក់ ដែលនឹងមិនត្រូវបានឡើងថ្នាក់ឡើយ ដោយសារមិនទាន់មានបង្កើតថ្នាក់បន្តសម្រាប់ជំនាញរបស់ពួកគេ។`"
                    class="my-2"
                />

                <div class="text-sm text-gray-700 bg-white p-4 rounded border border-gray-200 shadow-inner">
                    <p class="mb-3 font-bold text-gray-900 border-b pb-1">សកម្មភាពដែលនឹងត្រូវអនុវត្ត:</p>
                    <div class="space-y-3">
                        <div class="flex gap-2">
                            <div class="w-2 h-2 rounded-full bg-blue-500 mt-1.5 opacity-50"></div>
                            <p class="mb-0 text-xs"><strong>ប្តូរឆមាស:</strong> សិស្សឆ្នាំទី ១ ឆមាស ១ នឹងត្រូវបន្ថែមការចូលរៀនទៅ ឆមាស ២ ។</p>
                        </div>
                        <div class="flex gap-2">
                            <div class="w-2 h-2 rounded-full bg-blue-500 mt-1.5 opacity-50"></div>
                            <p class="mb-0 text-xs"><strong>ឡើងឆ្នាំថ្មី:</strong> សិស្សឆ្នាំទី ១ ឆមាស ២ នឹងត្រូវចុះឈ្មោះចូល **កញ្ចប់ឆ្នាំសិក្សាថ្មី** និងចូលរៀនឆ្នាំទី ២ ឆមាស ១ ។</p>
                        </div>
                    </div>
                </div>

                <p class="text-[11px] text-red-500 font-bold italic">
                    * សកម្មភាពនេះមិនអាចផ្លាស់ប្តូរវិញបានដោយងាយស្រួលឡើយ។ សូមប្រាកដថាអ្នកបានពិនិត្យបញ្ជីឈ្មោះច្បាស់លាស់។
                </p>
            </div>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, onUnmounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { 
    ThunderboltOutlined, 
    SearchOutlined,
    RedoOutlined,
    ArrowRightOutlined,
    AlertOutlined,
    LoadingOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const { t } = useI18n()

const props = defineProps({
    students: { type: Array, default: () => [] },
    academicYears: Array,
    semesters: Array,
    filters: Object
})

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
})

const confirmVisible = ref(false)
const isPromoting = ref(false)
const jobStatus = ref({ percent: 0, status: 'idle', processed: 0, total: 0 })
let progressInterval = null

const academicYearOptions = computed(() => props.academicYears?.map(ay => ({ value: ay.id, label: ay.name })))
const semesterOptions = computed(() => props.semesters?.map(s => ({ value: s.id, label: s.name })))

const columns = [
    { title: '', key: 'avatar', width: 60, align: 'center' },
    { title: t('student'), key: 'name', width: 250 },
    { title: 'ថ្នាក់បច្ចុប្បន្ន (Current Class)', key: 'current_class' },
    { title: 'ថ្នាក់បន្តស្វ័យព្រវត្តិតាមជំនាញ (Next Auto Step)', key: 'next_step' },
]

const reload = () => {
    router.get(route('educational.student-promotion.index'), filters, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
             // Check if there's a running job for these filters
             fetchProgress()
        }
    })
}

const resetFilters = () => {
    filters.academic_year_id = null
    filters.semester_id = null
    reload()
}

const fetchProgress = async () => {
    if (!filters.academic_year_id || !filters.semester_id) return

    try {
        const { data } = await axios.get(route('educational.student-promotion.progress'), { params: filters })
        jobStatus.value = data
        
        if (data.status === 'processing') {
            if (!progressInterval) {
                progressInterval = setInterval(fetchProgress, 2000)
            }
        } else {
            if (progressInterval) {
                clearInterval(progressInterval)
                progressInterval = null
            }
        }
    } catch (e) {
        console.error('Progress fetch failed')
    }
}

const submitPromotion = () => {
    isPromoting.value = true
    router.post(route('educational.student-promotion.promote'), {
        academic_year_id: filters.academic_year_id,
        semester_id: filters.semester_id
    }, {
        onSuccess: () => {
            message.success('ការងារឡើងថ្នាក់កំពុងដំណើរការ...')
            confirmVisible.value = false
            fetchProgress() // Start polling
        },
        onFinish: () => {
            isPromoting.value = false
        }
    })
}

onUnmounted(() => {
    if (progressInterval) clearInterval(progressInterval)
})

// Initial check
fetchProgress()
</script>

<style scoped>
:deep(.ant-table-thead > tr > th) {
    background-color: #f8fafc;
    color: #475569;
    font-weight: 800;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
</style>






