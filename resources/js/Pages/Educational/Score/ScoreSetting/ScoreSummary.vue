<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useForm, Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    TableOutlined, 
    SyncOutlined, 
    SearchOutlined,
    UserOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    FilePdfOutlined,
    ReloadOutlined,
    InfoCircleOutlined,
} from '@ant-design/icons-vue';
import { message, Modal } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';

const { t } = useI18n();

const props = defineProps({
    summaries: Object,
    subjectSummaries: Object,
    subjects: Array,
    academicYears: Array,
    semesters: Array,
    filters: Object,
    dropdowns: Object,
    grade_settings: Array,
});

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
    year_level: props.filters.year_level ? String(props.filters.year_level) : null,
    search: props.filters.search ?? ''
});

const isLoading = ref(false);
const detailModal = reactive({
    visible: false,
    loading: false,
    student: null,
    subject: null,
    data: []
});

const handleSearch = (selectedKeys, confirm) => {
    if (confirm) confirm();
    if (Array.isArray(selectedKeys)) filters.search = selectedKeys[0];

    isLoading.value = true;
    router.get(route('educational.scores.settings.summaries.index'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isLoading.value = false)
    });
};

const handleReset = (clearFilters, confirm) => {
    clearFilters({ confirm: true });
    filters.search = '';
    handleSearch();
};

const handleYearChange = () => {
    filters.semester_id = null;
    handleSearch();
};

const showDetail = async (record, subject) => {
    detailModal.student = record.student_enrollment.student;
    detailModal.subject = subject;
    detailModal.visible = true;
    detailModal.loading = true;
    detailModal.data = [];

    try {
        const response = await axios.get(route('educational.scores.settings.summaries.detail'), {
            params: {
                student_enrollment_id: record.student_enrollment_id,
                semester_id: record.semester_id,
                subject_id: subject.id
            }
        });
        if (response.data.success) {
            detailModal.data = response.data.data;
        }
    } catch (error) {
        message.error('មិនអាចទាញយកព័ត៌មានលម្អិតបានទេ');
    } finally {
        detailModal.loading = false;
    }
};

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams();
    if (filters.academic_year_id) params.append('academic_year_id', filters.academic_year_id);
    if (filters.semester_id) params.append('semester_id', filters.semester_id);
    if (filters.search) params.append('search', filters.search);
    return route('educational.scores.settings.summaries.pdf') + '?' + params.toString();
});

const downloadPdf = () => {
    window.open(exportPdfUrl.value, '_blank');
};

const triggerRecalculate = () => {
    if (!filters.academic_year_id) {
        message.warning('សូមជ្រើសរើសឆ្នាំសិក្សាសិន');
        return;
    }

    Modal.confirm({
        title: 'គណនាសង្ខេបពិន្ទុឡើងវិញ?',
        icon: null,
        content: 'វានឹងធ្វើការគណនា GPA និងមធ្យមភាគសម្រាប់សិស្សទាំងអស់ក្នុងឆ្នាំសិក្សាដែលបានជ្រើសរើស។',
        okText: 'គណនាឥឡូវនេះ',
        cancelText: 'បោះបង់',
        onOk() {
            router.post(route('educational.scores.settings.summaries.recalculate'), {
                academic_year_id: filters.academic_year_id,
                semester_id: filters.semester_id
            }, {
                onSuccess: () => message.success('ការគណនាបានចាប់ផ្ដើមដោយជោគជ័យ')
            });
        }
    });
};

const columns = computed(() => {
    const baseColumns = [
        { title: '#', key: 'index', },
        { title: t('rank') || 'Rank', dataIndex: 'rank', key: 'rank' , },
        { title: 'Avatar', key: 'avatar',  },
        { title: 'ID', key: 'id', },
        { title: t('code') || 'Code', key: 'code',  },
        { title: t('name') || 'Name', key: 'name',  customFilterDropdown: true },
        { title: t('gender') || 'Gender', key: 'gender', align: 'center' },
        { title: t('dob') || 'DOB', key: 'dob', align: 'center' },
        { title: t('phone') || 'Phone', key: 'phone', align: 'center' },
    ];

    // Dynamic Subject Columns
    const subjectColumns = props.subjects.map(sub => ({
        title: sub.name,
        key: `sub_${sub.id}`,
        width: 100,
        align: 'center',
        className: 'subject-column cursor-pointer hover:bg-blue-50'
    }));

    const footerColumns = [
        { title: t('total_score') || 'Total', dataIndex: 'total_score', key: 'total',  align: 'center' },
        { title: t('average') || 'Avg', dataIndex: 'average', key: 'avg',  align: 'center'},
        { title: 'GPA', dataIndex: 'gpa', key: 'gpa', align: 'center',  },
        { title: t('grade') || 'Grade', key: 'grade', align: 'center', fixed: 'right' },
    ];

    return [...baseColumns, ...subjectColumns, ...footerColumns];
});
</script>

<template>
    <Head :title="t('academic_summaries') || 'Academic Summaries'" />

    <AuthenticatedLayout :header-title="t('academic_summaries') || 'Academic Summaries'">
        <PageHeader
            :title="t('academic_summaries') || 'Academic Summaries'"
        >
            <template #extra>
                <a-space wrap>
                    <a-button @click="downloadPdf" :disabled="!summaries.data.length">
                        <template #icon><FilePdfOutlined /></template>
                        {{ t('export_pdf') }}
                    </a-button>
                    <a-button 
                        type="primary" 
                        danger
                        @click="triggerRecalculate" 
                        :disabled="!filters.academic_year_id"
                    >
                        <template #icon><SyncOutlined /></template>
                        {{ t('recalculate') || 'Recalculate' }}
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <!-- Filters -->
                     <a-form layout="vertical">

            <a-row :gutter="[12, 12]">
                <a-col :xs="24" :sm="12" :md="4" :lg="4">
                    <a-form-item :label="t('academic_year')">
                        <a-select 
                            v-model:value="filters.academic_year_id" 
                            :placeholder="t('academic_year')" 
                            style="width: 100%"
                            allow-clear
                            @change="handleSearch"
                        >
                            <a-select-option v-for="year in dropdowns.academicYears" :key="year.id" :value="year.id">
                                {{ year.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :xs="24" :sm="12" :md="4" :lg="4">
                    <a-form-item :label="t('semester')">
                        <a-select 
                            v-model:value="filters.semester_id" 
                            :placeholder="t('semester')" 
                            style="width: 100%"
                            allow-clear
                            :disabled="!filters.academic_year_id"
                            @change="handleSearch"
                        >
                            <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">
                                {{ s.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :xs="24" :sm="12" :md="4" :lg="4">
                    <a-form-item :label="t('generation')">
                        <a-select 
                            v-model:value="filters.generation_id" 
                            :placeholder="t('generation')" 
                            style="width: 100%"
                            allow-clear
                            @change="handleSearch"
                        >
                            <a-select-option v-for="g in dropdowns.generations" :key="g.id" :value="g.id">
                                {{ g.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :xs="24" :sm="12" :md="4" :lg="4">
                    <a-form-item :label="t('major')">
                        <a-select 
                            v-model:value="filters.major_degree_level_id" 
                            :placeholder="t('major')" 
                            style="width: 100%"
                            allow-clear
                            show-search
                            option-filter-prop="label"
                            @change="handleSearch"
                        >
                            <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id" :label="m.name">
                                {{ m.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :xs="12" :sm="6" :md="2" :lg="2">
                    <a-form-item :label="t('shift')">
                        <a-select 
                            v-model:value="filters.shift_id" 
                            :placeholder="t('shift')" 
                            style="width: 100%"
                            allow-clear
                            @change="handleSearch"
                        >
                            <a-select-option v-for="sh in dropdowns.shifts" :key="sh.id" :value="sh.id">
                                {{ sh.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :xs="12" :sm="6" :md="2" :lg="2">
                    <a-form-item :label="t('year')">
                        <a-select 
                            v-model:value="filters.year_level" 
                            :placeholder="t('year')" 
                            style="width: 100%"
                            allow-clear
                            @change="handleSearch"
                        >
                                <a-select-option v-for="n in 4" :key="n" :value="String(n)">{{ n }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
     
            </a-row>
                        </a-form>

            <br>


            <a-table 
                :columns="columns" 
                :data-source="summaries.data" 
                :row-key="record => record.id"
                :pagination="false"
                :loading="isLoading"
                bordered
                size="middle"
                :scroll="{ x: 1200, y: 600 }"
            >
                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                    <div style="padding: 8px">
                        <a-input
                            ref="searchInput"
                            :placeholder="t('search_student_ph') || 'Search Student...'"
                            :value="selectedKeys[0]"
                            style="width: 210px; margin-bottom: 8px; display: block"
                            @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                            @pressEnter="handleSearch(selectedKeys, confirm)"
                        />
                        <a-button
                            type="primary"
                            size="small"
                            style="width: 90px; margin-right: 8px"
                            @click="handleSearch(selectedKeys, confirm)"
                        >
                            <template #icon><SearchOutlined /></template>
                            {{ t('search') }}
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                            {{ t('reset') }}
                        </a-button>
                    </div>
                </template>

                <template #headerCell="{ column }">
                    <template v-if="column.key === 'name'">
                        <span style="color: #1890ff">{{ t('name') || 'Name' }}</span>
                    </template>
                </template>

                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'index'">
                        {{ (summaries.current_page - 1) * summaries.per_page + index + 1 }}
                    </template>

                    <template v-else-if="column.key === 'rank'">
                        <span class="font-bold text-blue-600">{{ record.rank ?? '—' }}</span>
                    </template>

                    <template v-else-if="column.key === 'avatar'">
                        <AvatarTable 
                            :avatar="record.student_enrollment.student.user_information.avatar" 
                            :first-name="record.student_enrollment.student.user_information.last_name"
                        />
                    </template>

                    <template v-else-if="column.key === 'id'">
                        <span class="text-xs text-gray-500">{{ record.student_enrollment.student.id }}</span>
                    </template>

                    <template v-else-if="column.key === 'code'">
                        <span class="text-[10px] font-mono text-blue-500">#{{ record.student_enrollment.student.code }}</span>
                    </template>

                    <template v-else-if="column.key === 'name'">
                         <div class="leading-tight">
                            <div class="font-bold text-gray-800 text-sm">
                                {{ record.student_enrollment.student.user_information.last_name }} {{ record.student_enrollment.student.user_information.first_name }}
                            </div>
                            <div class="text-[10px] text-gray-400 uppercase">
                                {{ record.student_enrollment.student.user_information.latin_last_name }} {{ record.student_enrollment.student.user_information.latin_first_name }}
                            </div>
                        </div>
                    </template>

                    <template v-else-if="column.key === 'gender'">
                        <span class="text-xs">{{ record.student_enrollment.student.user_information.gender }}</span>
                    </template>

                    <template v-else-if="column.key === 'dob'">
                        <span class="text-xs">{{ record.student_enrollment.student.user_information.date_of_birth || record.student_enrollment.student.user_information.dob }}</span>
                    </template>

                    <template v-else-if="column.key === 'phone'">
                        <span class="text-xs">{{ record.student_enrollment.student.user_information.phone }}</span>
                    </template>

                    <!-- Dynamic Subject Score Cells -->
                    <template v-else-if="column.key.startsWith('sub_')">
                        <div 
                            v-if="subjectSummaries[record.student_enrollment_id]"
                            @click="showDetail(record, subjects.find(s => `sub_${s.id}` === column.key))"
                            class="cursor-pointer"
                        >
                            <template v-for="subScore in subjectSummaries[record.student_enrollment_id]">
                                <div v-if="String(subScore.subject_id) === column.key.replace('sub_', '')" :key="subScore.id">
                                    <div :class="['font-bold', subScore.total_score < 50 ? 'text-red-500' : 'text-gray-700']">
                                        {{ parseFloat(subScore.total_score) }}
                                    </div>
                                    <div class="text-[10px] text-gray-400 font-bold uppercase">{{ subScore.grade }}</div>
                                </div>
                            </template>
                        </div>
                        <span v-else>—</span>
                    </template>

                    <template v-else-if="column.key === 'total'">
                        <span class="font-bold">{{ parseFloat(record.total_score) }}</span>
                    </template>

                    <template v-else-if="column.key === 'avg'">
                        <span class="font-bold text-gray-600">{{ parseFloat(record.average) }}</span>
                    </template>

                    <template v-else-if="column.key === 'gpa'">
                        <a-tag v-if="record.gpa" color="gold" class="font-bold m-0 border-none">{{ record.gpa }}</a-tag>
                        <span v-else>—</span>
                    </template>

                    <template v-else-if="column.key === 'grade'">
                        <a-tag 
                            v-if="record.grade"
                            :color="(record.grade !== 'F' && record.grade !== 'E') ? 'success' : 'error'" 
                            class="m-0 font-bold border-none px-2"
                        >
                            {{ record.grade }}
                        </a-tag>
                        <span v-else>—</span>
                    </template>
                </template>


                <template #footer v-if="grade_settings?.length">
                    <div class="p-3 border-top rounded-bottom">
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
                                        <span class="fw-medium" style="font-size: 11px;">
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

            <!-- Detail Modal -->
            <a-modal 
                v-model:visible="detailModal.visible" 
                :title="`លម្អិតពិន្ទុ៖ ${detailModal.subject?.name || ''}`"
                :footer="null"
                width="400px"
            >
                <div v-if="detailModal.student" class="mb-4 flex items-center gap-3 bg-gray-50 p-3 rounded-lg">
                    <AvatarTable 
                        :avatar="detailModal.student.user_information.avatar" 
                        :first-name="detailModal.student.user_information.last_name"
                        :size="40"
                    />
                    <div>
                        <div class="font-bold">{{ detailModal.student.user_information.last_name }} {{ detailModal.student.user_information.first_name }}</div>
                        <div class="text-xs text-blue-500 font-mono">#{{ detailModal.student.code }}</div>
                    </div>
                </div>

                <a-skeleton :loading="detailModal.loading" active>
                    <a-list :data-source="detailModal.data" size="small">
                        <template #renderItem="{ item }">
                            <a-list-item class="flex justify-between items-center">
                                <span class="text-gray-600 font-medium">{{ item.score_type?.name }}</span>
                                <a-tag :color="item.score < (item.score_type?.max_score / 2) ? 'red' : 'blue'" class="font-bold m-0">
                                    {{ parseFloat(item.score) }} / {{ parseFloat(item.score_type?.max_score) }}
                                </a-tag>
                            </a-list-item>
                        </template>
                        <template #footer>
                            <div class="flex justify-between items-center font-bold text-lg pt-2 border-t">
                                <span>សរុប៖</span>
                                <span class="text-blue-600">{{ detailModal.data.reduce((sum, item) => sum + parseFloat(item.score), 0) }}</span>
                            </div>
                        </template>
                    </a-list>
                </a-skeleton>
            </a-modal>

            <!-- Pagination -->
            <div class="mt-6 flex justify-between items-center">
                <span class="text-gray-500 text-xs">
                    {{ t('showing') }} {{ summaries.from }} {{ t('to') }} {{ summaries.to }} {{ t('of') }} {{ summaries.total }}
                </span>
                <a-pagination 
                    v-model:current="summaries.current_page"
                    :total="summaries.total"
                    :page-size="summaries.per_page"
                    @change="(page) => router.get(route('educational.scores.settings.summaries.index', { ...filters, page }))"
                    show-less-items
                    size="small"
                />
            </div>
    </AuthenticatedLayout>
</template>






