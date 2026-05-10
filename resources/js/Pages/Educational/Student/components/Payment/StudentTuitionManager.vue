<template>
    <div class="p-6 min-h-screen" :style="{ backgroundColor: token.colorBgLayout }">
        <a-card class="shadow-sm rounded-xl overflow-hidden border-none" :body-style="{ backgroundColor: token.colorBgContainer }">
            <template #title>
                <div class="flex items-center gap-2 text-blue-900">
                    <CheckCircleOutlined class="text-xl" />
                    <span class="text-lg font-bold">ចុះឈ្មោះសិក្សា (Student Enrollment)</span>
                </div>
            </template>

            <a-form layout="vertical" :model="form" ref="formRef">
                <a-row :gutter="32">
                    <!-- Left Column: Curriculum Selection -->
                    <a-col :span="24" :lg="15">
                        <div v-if="studentScholarship" 
                             class="mb-6 p-4 border border-blue-100 rounded-xl flex justify-between items-center shadow-inner"
                             :style="{ background: `linear-gradient(to right, ${token.colorInfoBg}, ${token.colorInfoBgHover})` }">
                            <div class="flex items-center gap-3">
                                <div class="bg-blue-600 p-2 rounded-lg text-white">
                                    <i class="fa-solid fa-gift"></i>
                                </div>
                                <div>
                                    <div class="text-blue-900 font-bold text-base">អាហារូបករណ៍សកម្ម៖ {{ studentScholarship.name }}</div>
                                    <div class="text-xs text-blue-600 font-medium">បញ្ចុះតម្លៃ {{ studentScholarship.discount_percent }}% លើគ្រប់កម្មវិធីសិក្សា</div>
                                </div>
                            </div>
                            <div class="text-2xl font-black text-blue-600 italic">
                                {{ studentScholarship.discount_percent }}% OFF
                            </div>
                        </div>

                        <a-form-item label="ស្វែងរក និងជ្រើសរើសកម្មវិធីសិក្សា (Select Program)" required class="font-bold">
                            <a-select v-model:value="form.curriculum_id" show-search allowClear :loading="loadingCurriculums"
                                placeholder="ស្វែងរកតាម ជំនាញ, កម្រិត ឬឆមាស..." @change="onSelectCurriculum"
                                option-filter-prop="label" class="h-12 flex items-center">
                                <a-select-option v-for="c in curriculums" :key="c.id" :value="c.id"
                                    :label="`${c.major_degree_level?.major?.name} - ${c.semester?.name}`">
                                    <div class="flex justify-between py-1">
                                        <div class="font-bold text-gray-800">{{ c.major_degree_level?.major?.name }} ({{ c.semester?.name }})</div>
                                        <a-tag color="blue" size="small">ឆ្នាំទី {{ c.year_level }}</a-tag>
                                    </div>
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                        <div v-if="selectedCurriculum" class="mt-6 animation-fade-in" >
                            <a-card size="small" class="border-dashed border-2 rounded-xl" :style="{ borderColor: token.colorBorderSecondary }">
                                <a-descriptions title="ព័ត៌មានកម្មវិធីសិក្សា" :column="2" layout="vertical" size="small">
                                    <a-descriptions-item label="កម្រិត/ជំនាញ">
                                        <div class="font-bold text-gray-800">{{ selectedCurriculum.major_degree_level?.degree_level?.name }} - {{ selectedCurriculum.major_degree_level?.major?.name }}</div>
                                    </a-descriptions-item>
                                    <a-descriptions-item label="ឆ្នាំសិក្សា/ឆមាស">
                                        <div class="font-bold text-gray-800">{{ selectedCurriculum.academic_year?.name }} - {{ selectedCurriculum.semester?.name }}</div>
                                    </a-descriptions-item>
                                    <a-descriptions-item label="ឆ្នាំទី">
                                        <a-tag color="cyan">ឆ្នាំទី {{ selectedCurriculum.year_level }}</a-tag>
                                    </a-descriptions-item>
                                    <a-descriptions-item label="វេនសិក្សា">
                                        <a-tag color="purple" v-if="selectedCurriculum.study_shift">{{ selectedCurriculum.study_shift.name }}</a-tag>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </a-card>
                        </div>
                    </a-col>

                    <!-- Right Column: Billing Summary -->
                    <a-col :span="24" :lg="9">
                        <a-card class="border-2 rounded-2xl shadow-md sticky top-4" 
                                :style="{ borderColor: token.colorInfoBg, backgroundColor: token.colorBgContainer }">
                            <h3 class="text-center font-bold text-gray-700 uppercase tracking-wider text-sm mb-6 border-b pb-4 mt-0"
                                :style="{ borderBottomColor: token.colorBorderSecondary }">Billing Summary</h3>
                            
                            <div class="space-y-4">
                                <div class="flex justify-between items-center text-gray-500">
                                    <span>តម្លៃសិក្សាគោល (Annual Fee)</span>
                                    <div v-if="loadingFee" class="flex items-center gap-2"><a-spin size="small" /> <span class="text-[10px]">Fetching...</span></div>
                                    <span v-else class="font-bold text-gray-800 text-lg">{{ formatCurrency(form.amount_due) }}</span>
                                </div>
                                
                                <div class="flex justify-between items-center text-orange-600">
                                    <span class="flex items-center gap-1">អាហារូបករណ៍ (Discount {{ form.discount_percent }}%)</span>
                                    <span class="font-bold text-lg">-{{ formatCurrency(calculatedDiscount) }}</span>
                                </div>

                                <div class="pt-4 mt-4 border-t-2" :style="{ borderTopColor: token.colorBgLayout }">
                                    <div class="text-white p-5 rounded-2xl text-center shadow-lg transform scale-105"
                                         :style="{ backgroundColor: token.colorPrimaryTextActive }">
                                        <div class="text-[10px] uppercase opacity-70 font-bold tracking-widest mb-1">Total Year Net Payable</div>
                                        <div class="text-4xl font-black">{{ formatCurrency(calculatedNetTotal) }}</div>
                                    </div>
                                </div>

                                <div class="mt-8 pt-4 space-y-4">
                                    <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">ព័ត៌មានបង់ប្រាក់ Payment Info</h4>
                                    
                                    <a-form-item label="ទឹកប្រាក់បង់លើកដំបូង ($)" required class="mb-2 font-bold uppercase text-xs">
                                        <a-input-number v-model:value="form.amount_paid" :min="0" :max="calculatedNetTotal"
                                            style="width: 100%" placeholder="$0.00" class="h-12 text-xl flex items-center font-mono" />
                                    </a-form-item>

                                    <a-form-item label="លេខយោង ឬលេខប្រតិបត្តិការ (Transaction Ref)" class="mb-2 font-bold uppercase text-xs">
                                        <a-input v-model:value="form.transaction_ref" placeholder="ABA123456..." class="h-10" />
                                    </a-form-item>

                                    <a-form-item label="រូបភាពវិក្កយបត្រ (Receipt Photo)" class="mb-2 font-bold uppercase text-xs">
                                        <a-upload
                                            :max-count="1"
                                            :before-upload="beforeUpload"
                                            @remove="form.receipt_image = null"
                                            class="w-full"
                                        >
                                            <a-button block class="h-10 flex items-center justify-center gap-2">
                                                <UploadOutlined /> ជ្រើសរើសរូបថត
                                            </a-button>
                                        </a-upload>
                                    </a-form-item>
                                    
                                    <a-button type="primary" size="large" block :loading="loading" @click="submitAll" 
                                              class="mt-6 h-14 text-lg font-black rounded-xl shadow-xl uppercase tracking-widest bg-blue-600 border-none hover:bg-blue-700">
                                        ចុះឈ្មោះ និងបញ្ជូនទិន្នន័យ
                                    </a-button>
                                </div>
                            </div>
                        </a-card>
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <!-- 🎉 Success Modal -->
        <a-modal v-model:open="showResultModal" :footer="null" :closable="true" centered width="500px">
            <a-result status="success" title="ការចុះឈ្មោះសិក្សាបានជោគជ័យ!">
                <template #subTitle>
                    ប្រព័ន្ធបានបង្កើតវិក្កយបត្រ និងកត់ត្រាទិន្នន័យចូលក្នុងប្រវត្តិសិក្សារួចរាល់។
                </template>
                <template #extra>
                    <a-button key="console" type="primary" @click="resetForm">យល់ព្រម</a-button>
                </template>
            </a-result>
        </a-modal>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { message } from 'ant-design-vue';
import { CheckCircleOutlined, UploadOutlined } from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    id: { type: [String, Number], required: true }
});

// --- State ---
const studentId = ref(props.id);
const curriculums = ref([]);
const shifts = ref([]);
const selectedCurriculum = ref(null);
const loading = ref(false);
const loadingCurriculums = ref(false);
const loadingFee = ref(false);
const studentScholarship = ref(null);
const result = ref(null);
const showResultModal = ref(false);

const form = ref({
    student_id: studentId.value,
    curriculum_id: null,
    shift_id: null,
    amount_due: 0,
    amount_paid: 0,
    discount_percent: 0,
    discount_amount: 0,
    payment_method_id: null,
    transaction_ref: '',
    receipt_image: null,
});

const beforeUpload = (file) => {
    form.value.receipt_image = file;
    return false;
};

// --- Helpers ---
const formatCurrency = (val) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(val || 0));
};

// --- Computed ---
const calculatedDiscount = computed(() => {
    return (Number(form.value.amount_due) * (Number(form.value.discount_percent) / 100)) + Number(form.value.discount_amount);
});

const calculatedNetTotal = computed(() => {
    return Math.max(0, Number(form.value.amount_due) - calculatedDiscount.value);
});

const remainingAmount = computed(() => {
    return Math.max(0, calculatedNetTotal.value - Number(form.value.amount_paid));
});

// --- Actions ---
async function loadCurriculums() {
    loadingCurriculums.value = true;
    try {
        const { data } = await axios.get('/educational/curriculums/json');
        curriculums.value = data.curriculums.filter(c => c.is_active) || [];
        shifts.value = data.shifts || [];
        
        // Fetch scholarship from history API
        const hist = await axios.get(`/students/${studentId.value}/history`);
        if (hist.data.student?.active_scholarship?.scholarship) {
            studentScholarship.value = hist.data.student.active_scholarship.scholarship;
            form.value.discount_percent = Number(studentScholarship.value.discount_percent);
        }
    } catch (e) {
        console.error(e);
        message.error('មានបញ្ហាក្នុងការទាញទិន្នន័យកម្មវិធីសិក្សា');
    } finally {
        loadingCurriculums.value = false;
    }
}

async function onSelectCurriculum(id) {
    const curriculum = curriculums.value.find(p => p.id === id);
    selectedCurriculum.value = curriculum;

    if (curriculum) {
        loadingFee.value = true;
        try {
            // Using our new automated billing API
            const { data } = await axios.get('/educational/billing/fee', { 
                params: { curriculum_id: id } 
            });
            form.value.amount_due = Number(data.fee);
            if (form.value.amount_due === 0) {
                message.warning('រកមិនឃើញតម្លៃក្នុង tbl_tuition_fees សម្រាប់កម្មវិធីនេះទេ!');
                form.value.amount_due = Number(curriculum.price || 0); // Fallback to older static price
            }
        } catch (e) {
            form.value.amount_due = Number(curriculum.price || 0);
        } finally {
            loadingFee.value = false;
        }
    }
}

async function submitAll() {
    if (!form.value.curriculum_id) return message.warning('សូមជ្រើសរើសកម្មវិធីសិក្សា');

    loading.value = true;
    try {
        const formData = new FormData();
        
        // Append all form fields to FormData
        Object.keys(form.value).forEach(key => {
            if (form.value[key] !== null && form.value[key] !== undefined) {
                formData.append(key, form.value[key]);
            }
        });

        // Add calculated fields
        formData.append('discount_amount', calculatedDiscount.value);
        formData.append('payment_status', remainingAmount.value <= 0 ? 'paid' : 'partial');

        const res = await axios.post('/students/enrollWithPayment', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
        
        result.value = res.data.data;
        showResultModal.value = true;
        message.success('ការចុះឈ្មោះបានជោគជ័យ ✅');
    } catch (e) {
        const errorMsg = e.response?.data?.message || 'មានបញ្ហាក្នុងការចុះឈ្មោះ';
        message.error(errorMsg);
    } finally {
        loading.value = false;
    }
}

function resetForm() {
    showResultModal.value = false;
    selectedCurriculum.value = null;
    form.value.curriculum_id = null;
    form.value.amount_due = 0;
    form.value.amount_paid = 0;
}

onMounted(() => loadCurriculums());
</script>

<style scoped>
.animation-fade-in {
    animation: fadeIn 0.4s ease-out;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>





