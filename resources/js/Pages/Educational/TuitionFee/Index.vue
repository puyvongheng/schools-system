<template>
    <AuthenticatedLayout :header-title="t('tuition_fees')">
        <a-page-header
            class="responsive-header"
            style="padding: 0 0 24px 0;"
        >
            <template #title>
                គ្រប់គ្រងតម្លៃសិក្សាគោល
            </template>
            <template #subTitle>
                Tuition Fees
            </template>
            <template #extra>
                <a-space wrap>
                    <a-button type="primary" @click="openCreate">
                        <template #icon><PlusOutlined /></template>
                        បន្ថែមតម្លៃសិក្សា
                    </a-button>
                    <a-button type="dashed" @click="openClone">
                        <template #icon><CopyOutlined /></template>
                        ចម្លងពីឆ្នាំចាស់
                    </a-button>

                    <a-tooltip title="កំណត់ហេតុសកម្មភាព">
                        <a-button @click="activityDrawer = true">
                            <template #icon><HistoryOutlined /></template>
                            សកម្មភាព
                        </a-button>
                    </a-tooltip>
                </a-space>
            </template>
        </a-page-header>

        <!-- 🔍 Filter Section -->
        <a-card class="mb-4 shadow-sm" :body-style="{ padding: '16px' }">
            <a-form layout="vertical">
                <a-row :gutter="[16, 16]" align="bottom">
                    <a-col :xs="24" :sm="12" :md="6" :lg="5">
                        <a-form-item label="ឆ្នាំសិក្សា" class="mb-0">
                            <a-select 
                                v-model:value="filterForm.academic_year_id" 
                                style="width: 100%" 
                                placeholder="ជ្រើសរើសឆ្នាំសិក្សា" 
                                allow-clear 
                                show-search
                                option-filter-prop="label"
                                @change="handleFilter"
                            >
                                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id" :label="year.name">
                                    {{ year.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6" :lg="5">
                        <a-form-item label="ជំនាញ" class="mb-0">
                            <a-select 
                                v-model:value="filterForm.major_id" 
                                style="width: 100%" 
                                placeholder="ជ្រើសរើសជំនាញ" 
                                allow-clear 
                                show-search
                                option-filter-prop="label"
                                @change="handleFilter"
                            >
                                <a-select-option v-for="major in majors" :key="major.id" :value="major.id" :label="major.name">
                                    {{ major.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="6" :lg="4">
                        <a-form-item label="កម្រិតសិក្សា" class="mb-0">
                            <a-select 
                                v-model:value="filterForm.degree_level_id" 
                                style="width: 100%" 
                                placeholder="ជ្រើសរើសកម្រិត" 
                                allow-clear 
                                show-search
                                option-filter-prop="label"
                                @change="handleFilter"
                            >
                                <a-select-option v-for="level in degreeLevels" :key="level.id" :value="level.id" :label="level.name">
                                    {{ level.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                        <a-form-item label="ឆ្នាំទី" class="mb-0">
                            <a-select 
                                v-model:value="filterForm.year_level" 
                                style="width: 100%" 
                                placeholder="ឆ្នាំទី" 
                                allow-clear 
                                @change="handleFilter"
                            >
                                <a-select-option v-for="n in 6" :key="n" :value="n">ឆ្នាំទី {{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="4" :lg="3">
                        <a-form-item label="បង្ហាញកម្មវិធីសិក្សា" class="mb-0">
                            <a-switch v-model:checked="showCurriculums" checked-children="បើក" un-checked-children="បិទ" />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12" :md="4" :lg="4">
                        <a-button @click="resetFilters" block>
                            <template #icon><ReloadOutlined /></template>
                            កំណត់ឡើងវិញ
                        </a-button>
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <!-- 📊 Table Section -->
        <a-table :data-source="tuitionFees.data" :loading="isLoading" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <a-table-column title="#" data-index="id" key="id" width="50px">
                <template #default="{ index }">{{ index + 1 }}</template>
            </a-table-column>
            
            <a-table-column title="ឆ្នាំសិក្សា" data-index="academic_year_id" key="academic_year_id" :sorter="true" :sort-order="filters.sortField === 'academic_year_id' && filters.sortOrder" :filters="academicYears.map(y => ({ text: y.name, value: y.id }))" :custom-cell="(record, index) => ({ rowSpan: getRowSpan('academic_year_id', index) })">
                <template #default="{ record }">{{ record.academic_year?.name }}</template>
            </a-table-column>
            
            <a-table-column title="ជំនាញ" data-index="major_id" key="major_id" :sorter="true" :sort-order="filters.sortField === 'major_id' && filters.sortOrder" :filters="majors.map(m => ({ text: m.name, value: m.id }))" :custom-cell="(record, index) => ({ rowSpan: getRowSpan('major_id', index) })">
                <template #default="{ record }">{{ record.major_degree_level?.major?.name }}</template>
            </a-table-column>
            
            <a-table-column title="កម្រិត" data-index="degree_level_id" key="degree_level_id" :sorter="true" :sort-order="filters.sortField === 'degree_level_id' && filters.sortOrder" :filters="degreeLevels.map(d => ({ text: d.name, value: d.id }))">
                <template #default="{ record }">{{ record.major_degree_level?.degree_level?.name }}</template>
            </a-table-column>
            
            <a-table-column title="ឆ្នាំទី" dataIndex="year_level" key="year_level" :sorter="true" :sort-order="filters.sortField === 'year_level' && filters.sortOrder" :filters="[1, 2, 3, 4, 5, 6].map(n => ({ text: 'ឆ្នាំទី ' + n, value: n }))" />
            
            <a-table-column v-if="showCurriculums" title="កម្មវិធីសិក្សាពាក់ព័ន្ធ" key="associated_curriculums">
                <template #default="{ record }">
                    <div v-if="record.curriculums && record.curriculums.length > 0">
                        <div v-for="(group, sem) in groupCurriculums(record.curriculums)" :key="sem" class="mb-2 last:mb-0 pb-1 border-b last:border-0 border-gray-100">
                            <div class="text-[10px] text-gray-400 font-bold uppercase mb-1">{{ sem }}</div>
                            <a-space wrap :size="[4, 4]">
                                <a-tag v-for="cur in group" :key="cur.id" color="cyan" class="m-0 text-[11px]">
                                    {{ cur.study_shift?.name_kh || cur.study_shift?.name || 'N/A' }}
                                </a-tag>
                            </a-space>
                        </div>
                    </div>
                    <span v-else class="text-gray-300 italic text-xs">មិនមាន</span>
                </template>
            </a-table-column>

            <a-table-column title="ចំនួនសិស្ស" key="students_count" align="center" :sorter="true" :sort-order="filters.sortField === 'students_count' && filters.sortOrder">
                <template #default="{ record }">
                    <a-tag color="blue" class="font-bold">
                        {{ record.students_count || 0 }} នាក់
                    </a-tag>
                </template>
            </a-table-column>

            <a-table-column title="តម្លៃសិក្សា" data-index="fee_amount" key="fee_amount" :sorter="true" :sort-order="filters.sortField === 'fee_amount' && filters.sortOrder">
                <template #default="{ record }">
                    <span class="text-blue-600 font-bold">${{ Number(record.fee_amount).toFixed(2) }}</span>
                </template>
            </a-table-column>

            <a-table-column title="សម្គាល់" dataIndex="description" key="description" :sorter="true" :sort-order="filters.sortField === 'description' && filters.sortOrder" />

            <a-table-column title="ស្ថានភាព" data-index="is_active" key="is_active" :sorter="true" :sort-order="filters.sortField === 'is_active' && filters.sortOrder">
                <template #default="{ record }">
                    <a-tag :color="record.is_active ? 'green' : 'red'">
                        {{ record.is_active ? 'សកម្ម' : 'អសកម្ម' }}
                    </a-tag>
                </template>
            </a-table-column>

            <a-table-column title="សកម្មភាព" key="actions">
                <template #default="{ record }">
                    <a-space>
                        <Link :href="route('educational.structure.tuition-fees.show', record.id)">
                            <BtnView/>
                        </Link>
                        <BtnEdit @click="editFee(record)"/>
                        <a-popconfirm title="តើអ្នកពិតជាចង់លុបទិន្នន័យនេះមែនទេ?" ok-text="បាទ/ចាស" cancel-text="ទេ" @confirm="deleteFee(record.id)">
                            <BtnDelete/>
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- 📄 Pagination -->
        <div class="mt-4 flex justify-end" v-if="tuitionFees.links">
            <a-pagination
                v-model:current="tuitionFees.current_page"
                :total="tuitionFees.total"
                :page-size="tuitionFees.per_page"
                @change="handlePageChange"
                show-less-items
            />
        </div>

        <!-- 📝 Create/Edit Modal -->
        <a-modal v-model:open="showModal" :title="isEdit ? 'កែប្រែតម្លៃសិក្សា' : 'បន្ថែមតម្លៃសិក្សានোর'" @ok="submitForm" :confirm-loading="form.processing" width="600px">
            <a-form layout="vertical">
                <a-row :gutter="[16, 8]">
                    <a-col :span="24" :md="12">
                        <a-form-item label="ឆ្នាំសិក្សា" required>
                            <a-select v-model:value="form.academic_year_id" placeholder="ជ្រើសរើសឆ្នាំសិក្សា">
                                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                                    {{ year.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item label="ជំនាញ និងកម្រិតសិក្សា (Program)" required>
                            <a-select v-model:value="form.major_degree_level_id" placeholder="ជ្រើសរើសជំនាញ និងកម្រិត">
                                <a-select-option v-for="mdl in majorDegreeLevels" :key="mdl.id" :value="mdl.id">
                                    {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24" :md="12">
                        <a-form-item label="ឆ្នាំទី (Year Level)" required>
                            <a-input-number v-model:value="form.year_level" :min="1" :max="6" style="width: 100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="24" :md="12">
                        <a-form-item label="តម្លៃសិក្សា ($)" required>
                            <a-input-number v-model:value="form.fee_amount" :min="0" :step="0.01" style="width: 100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item label="ការពណ៌នាបន្ថែម">
                            <a-textarea v-model:value="form.description" rows="3" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item>
                            <a-checkbox v-model:checked="form.is_active">សកម្ម</a-checkbox>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

        <!-- 🔄 Clone Modal -->
        <a-modal v-model:open="showCloneModal" title="ចម្លងទិន្នន័យពីឆ្នាំចាស់" @ok="submitCloneForm" :confirm-loading="cloneForm.processing" width="500px">
            <a-alert
                message="ចំណាំ"
                description="ការចម្លងនេះនឹងទាញយកទិន្នន័យ (ជំនាញ, កម្រិត, ឆ្នាំទី, តម្លៃ) ពីឆ្នាំសិក្សាចាស់ មកដាក់ក្នុងឆ្នាំសិក្សាថ្មី។"
                type="info"
                show-icon
                class="mb-4"
            />
            <a-form layout="vertical">
                <a-form-item label="ចម្លងពីឆ្នាំសិក្សាចាស់ (Source)" required>
                    <a-select v-model:value="cloneForm.from_academic_year_id" placeholder="ជ្រើសរើសឆ្នាំសិក្សាចាស់" @change="checkMissingFees">
                        <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                            {{ year.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                <div class="flex justify-center text-gray-400 my-2">
                    <ArrowDownOutlined />
                </div>
                <a-form-item label="ទៅកាន់ឆ្នាំសិក្សាថ្មី (Destination)" required>
                    <a-select v-model:value="cloneForm.to_academic_year_id" placeholder="ជ្រើសរើសឆ្នាំសិក្សាថ្មី" @change="checkMissingFees">
                        <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                            {{ year.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <!-- 📋 Preview Section -->
                <div v-if="isChecking" class="mt-4 text-center">
                    <a-spin /> <span class="ml-2">កំពុងត្រួតពិនិត្យទិន្នន័យ...</span>
                </div>
                <div v-else-if="missingFees.length > 0" class="mt-4">
                    <p class="font-bold mb-2">ទិន្នន័យដែលនឹងត្រូវចម្លង ({{ missingFees.length }} មុខ):</p>
                    <div class="max-h-40 overflow-y-auto border rounded p-2 bg-gray-50">
                        <div v-for="fee in missingFees" :key="fee.id" class="text-xs mb-1 border-bottom pb-1">
                            {{ fee.major_name }} - {{ fee.degree_level_name }} (ឆ្នាំទី {{ fee.year_level }}) : <span class="text-blue-600">${{ fee.fee_amount }}</span>
                        </div>
                    </div>
                </div>
                <div v-else-if="cloneForm.from_academic_year_id && cloneForm.to_academic_year_id && !isChecking" class="mt-4">
                    <a-empty description="មិនមានទិន្នន័យថ្មីសម្រាប់ចម្លងទេ" />
                </div>
            </a-form>
        </a-modal>

        <!-- ACTIVITY LOG DRAWER -->
        <a-drawer
            title="កំណត់ហេតុសកម្មភាព (Activity Log)"
            placement="right"
            width="min(100vw, 600px)"
            v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" description="មិនទាន់មានសកម្មភាពណាមួយត្រូវបានកត់ត្រាឡើយ។" />

            <a-timeline v-else>
                <a-timeline-item
                    v-for="act in activities"
                    :key="act.id"
                    :color="timelineColor(act.event)"
                >
                    <template #dot>
                        <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                    </template>

                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <a-tag :class="eventTagClass(act.event)" style="border-radius:4px; margin-bottom:4px; text-transform:capitalize;">
                                {{ act.event || 'action' }}
                            </a-tag>
                            <p style="margin:0; font-size:13px;">{{ act.description }}</p>
                            <p style="margin:2px 0 0; font-size:11px; color:#8c8c8c;">
                                ដោយ <strong>{{ act.causer_name }}</strong>
                            </p>

                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" style="margin-top:6px;">
                                <a-descriptions size="small" bordered :column="1" style="font-size:11px;">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >
                                        <span style="color:#ff4d4f; text-decoration:line-through; margin-right:4px;">
                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span style="color:#52c41a;">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </div>
                        <span style="font-size:11px; color:#8c8c8c; white-space:nowrap; margin-left:8px;">{{ act.created_at }}</span>
                    </div>
                </a-timeline-item>
            </a-timeline>
        </a-drawer>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    PlusOutlined, 
    EditOutlined, 
    DeleteOutlined, 
    EyeOutlined, 
    CopyOutlined, 
    ArrowDownOutlined,
    HistoryOutlined,
    PlusCircleOutlined,
    SwapOutlined,
    ReloadOutlined,
    SearchOutlined,
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';

const props = defineProps({
    tuitionFees: Object,
    majors: Array,
    degreeLevels: Array,
    majorDegreeLevels: Array,
    academicYears: Array,
    filters: Object,
    activities: { type: Array, default: () => [] },
});

const isLoading = ref(false);
const showModal = ref(false);
const showCloneModal = ref(false);
const activityDrawer = ref(false);
const showCurriculums = ref(false);
const isEdit = ref(false);
const editId = ref(false);
const missingFees = ref([]);
const isChecking = ref(false);

const t = (key) => key; // Dummy translation function if not provided globally

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const editIdParam = params.get('edit');
    if (editIdParam) {
        const feeToEdit = props.tuitionFees.data.find(f => f.id == editIdParam);
        if (feeToEdit) {
            editFee(feeToEdit);
        }
    }
});

const checkMissingFees = () => {
    if (!cloneForm.from_academic_year_id || !cloneForm.to_academic_year_id) return;
    
    isChecking.value = true;
    axios.post(route('educational.structure.tuition-fees.check-clone'), {
        from_academic_year_id: cloneForm.from_academic_year_id,
        to_academic_year_id: cloneForm.to_academic_year_id,
    })
    .then(response => {
        missingFees.value = response.data.missing;
    })
    .catch(error => {
        console.error(error);
        missingFees.value = [];
    })
    .finally(() => {
        isChecking.value = false;
    });
};

const filterForm = reactive({
    academic_year_id: props.filters.academic_year_id || null,
    major_id: props.filters.major_id || null,
    year_level: props.filters.year_level || null,
    degree_level_id: props.filters.degree_level_id || null,
    sortField: props.filters.sortField || null,
    sortOrder: props.filters.sortOrder || null,
});

const form = useForm({
    major_degree_level_id: null,
    academic_year_id: null,
    year_level: 1,
    fee_amount: 0,
    description: '',
    is_active: true,
});

const cloneForm = useForm({
    from_academic_year_id: null,
    to_academic_year_id: null,
});

const handleFilter = () => {
    isLoading.value = true;
    router.get(route('educational.structure.tuition-fees.index'), filterForm, {
        preserveState: true,
        onFinish: () => (isLoading.value = false),
    });
};

const resetFilters = () => {
    filterForm.academic_year_id = null;
    filterForm.major_id = null;
    filterForm.year_level = null;
    filterForm.degree_level_id = null;
    filterForm.sortField = null;
    filterForm.sortOrder = null;
    handleFilter();
};

const handleTableChange = (pagination, filters, sorter) => {
    filterForm.sortField = sorter.field;
    filterForm.sortOrder = sorter.order;
    
    // Sync table filters with our filterForm
    if (filters.academic_year_id) {
        filterForm.academic_year_id = filters.academic_year_id[0] || null;
    }
    if (filters.major_id) {
        filterForm.major_id = filters.major_id[0] || null;
    }
    if (filters.degree_level_id) {
        filterForm.degree_level_id = filters.degree_level_id[0] || null;
    }
    if (filters.year_level) {
        filterForm.year_level = filters.year_level[0] || null;
    }
    
    handleFilter();
};

const handlePageChange = (page) => {
    router.get(route('educational.structure.tuition-fees.index'), { ...filterForm, page }, {
        preserveState: true,
    });
};

const openCreate = () => {
    isEdit.value = false;
    form.reset();
    showModal.value = true;
};

const openClone = () => {
    cloneForm.reset();
    missingFees.value = [];
    showCloneModal.value = true;
};

const submitCloneForm = () => {
    cloneForm.post(route('educational.structure.tuition-fees.clone'), {
        onSuccess: () => {
            showCloneModal.value = false;
        },
        onError: () => {
            message.error('សូមពិនិត្យមើលទិន្នន័យឡើងវិញ');
        }
    });
};

const editFee = (fee) => {
    isEdit.value = true;
    editId.value = fee.id;
    form.major_degree_level_id = fee.major_degree_level_id;
    form.academic_year_id = fee.academic_year_id;
    form.year_level = fee.year_level;
    form.fee_amount = fee.fee_amount;
    form.description = fee.description;
    form.is_active = !!fee.is_active;
    showModal.value = true;
};

const submitForm = () => {
    if (isEdit.value) {
        form.put(route('educational.structure.tuition-fees.update', editId.value), {
            onSuccess: () => {
                showModal.value = false;
                message.success('បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
            },
        });
    } else {
        form.post(route('educational.structure.tuition-fees.store'), {
            onSuccess: () => {
                showModal.value = false;
                message.success('បានរក្សាទុកទិន្នន័យជោគជ័យ ✅');
            },
        });
    }
};

const deleteFee = (id) => {
    router.delete(route('educational.structure.tuition-fees.destroy', id), {
        onSuccess: () => message.success('បានលុបទិន្នន័យជោគជ័យ ✅'),
    });
};

// ── Table UI Helpers ──────────────────────────────────────
const getRowSpan = (column, index) => {
    const data = props.tuitionFees.data;
    if (!data || data.length === 0) return 1;

    const isSameAsPrev = (idx, col) => {
        if (idx === 0) return false;
        if (col === 'academic_year_id') {
            return data[idx].academic_year_id === data[idx - 1].academic_year_id;
        }
        if (col === 'major_id') {
            return (
                data[idx].academic_year_id === data[idx - 1].academic_year_id &&
                data[idx].major_degree_level?.major?.id === data[idx - 1].major_degree_level?.major?.id
            );
        }
        return false;
    };

    if (isSameAsPrev(index, column)) return 0;

    let span = 1;
    for (let i = index + 1; i < data.length; i++) {
        if (column === 'academic_year_id') {
            if (data[i].academic_year_id === data[index].academic_year_id) span++;
            else break;
        } else if (column === 'major_id') {
            if (
                data[i].academic_year_id === data[index].academic_year_id &&
                data[i].major_degree_level?.major?.id === data[index].major_degree_level?.major?.id
            ) {
                span++;
            } else break;
        } else {
            break;
        }
    }
    return span;
};

const groupCurriculums = (curriculums) => {
    if (!curriculums) return {};
    return curriculums.reduce((acc, cur) => {
        const sem = cur.semester?.name || 'ទូទៅ';
        if (!acc[sem]) acc[sem] = [];
        acc[sem].push(cur);
        return acc;
    }, {});
};

// ── Activity Log helpers ───────────────────────────────────
const timelineColor = (event) => {
    const map = { created: 'green', updated: 'blue', deleted: 'red' }
    return map[event] ?? 'gray'
}

const eventIcon = (event) => {
    const map = {
        created: PlusCircleOutlined,
        updated: EditOutlined,
        deleted: DeleteOutlined,
    }
    return map[event] ?? SwapOutlined
}

const eventTagClass = (event) => {
    const map = {
        created: 'activity-tag-created',
        updated: 'activity-tag-updated',
        deleted: 'activity-tag-deleted',
    }
    return map[event] ?? 'activity-tag-default'
}
</script>

<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }

@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>
