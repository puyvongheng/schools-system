<template>
    <AuthenticatedLayout header-title="គ្រប់គ្រងការចុះឈ្មោះ និងបង់ប្រាក់សិស្ស (Enrollment & Billing)">
            <!-- 🔍 Search Student -->
            <div class="flex items-center gap-4 mb-6">
                <div class="flex-1">
                    <a-input-search v-model:value="searchTerm" placeholder="ស្វែងរកឈ្មោះ ឬលេខកូដសិស្ស..." style="width: 300px" @search="handleSearch" enter-button />
                </div>
            </div>

            <!-- 📊 Main Student Table -->
            <a-table :data-source="allStudents.data" :pagination="false" bordered class="mb-6">
                <a-table-column title="លេខកូដ" dataIndex="code" key="code" />
                <a-table-column title="ឈ្មោះសិស្ស" key="name">
                    <template #default="{ record }">
                        <div class="font-bold">{{ record.user_information?.first_name }} {{ record.user_information?.last_name }}</div>
                    </template>
                </a-table-column>
                <a-table-column title="ឆ្នាំសិក្សាគោល" key="academic_year">
                    <template #default="{ record }">
                        {{ record.academic_year?.name }}
                    </template>
                </a-table-column>
                <a-table-column title="អាហារូបករណ៍" key="scholarship">
                    <template #default="{ record }">
                        <a-tag v-if="record.active_scholarship" color="green">
                            {{ record.active_scholarship.scholarship?.name }} ({{ record.active_scholarship.scholarship?.discount_percent }}%)
                        </a-tag>
                        <span v-else class="text-gray-400 italic">មិនមាន</span>
                    </template>
                </a-table-column>
                <a-table-column title="សកម្មភាព" key="actions">
                    <template #default="{ record }">
                        <a-space>
                            <a-button type="primary" size="small" @click="selectStudent(record)">
                                <template #icon><FileSearchOutlined /></template>
                                ពិនិត្យ/បង់ប្រាក់
                            </a-button>
                            <a-button type="primary" ghost size="small" @click="openEnrollModalFor(record)">
                                <template #icon><PlusOutlined /></template>
                                ចុះឈ្មោះ (Enroll)
                            </a-button>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

            <!-- 📄 Pagination for Main Table -->
            <div class="mb-6 flex justify-end">
                <a-pagination v-model:current="allStudents.current_page" :total="allStudents.total" :page-size="allStudents.per_page" @change="handleMainPageChange" />
            </div>

            <a-divider dashed />

            <!-- 👤 Selected Student Profile Summary & Details -->
            <div v-if="student" id="billing-details" class="mt-8 transition-all">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold flex items-center gap-2">
                        <UserOutlined /> ព័ត៌មានលម្អិត៖ {{ student.user_information?.first_name }} {{ student.user_information?.last_name }}
                    </h3>
                    <a-button @click="closeDetails">បិទ</a-button>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 bg-blue-50 p-4 rounded-lg border border-blue-100">
                    <div class="flex items-center gap-3">
                        <a-avatar :size="64" :src="student.user_information?.avatar" />
                        <div>
                            <div class="font-bold text-lg text-blue-900">{{ student.user_information?.first_name }} {{ student.user_information?.last_name }}</div>
                            <div class="text-sm text-blue-700">កូដ៖ {{ student.code }}</div>
                        </div>
                    </div>
                    <div class="border-l border-blue-200 pl-4">
                        <div class="text-xs text-blue-500 uppercase">កម្រិតសិក្សា</div>
                        <div class="font-semibold">{{ student.academic_year?.name }} - {{ student.generation?.name }}</div>
                    </div>
                    <div class="border-l border-blue-200 pl-4">
                        <div class="text-xs text-blue-500 uppercase">ស្ថានភាពសរុប</div>
                        <a-tag :color="student.status === 'active' ? 'green' : 'orange'">{{ student.status }}</a-tag>
                    </div>
                </div>

                <!-- 📝 Enrollment & Invoices List -->
                <h3 class="text-lg font-bold mb-4 flex items-center gap-2">
                    <FileTextOutlined /> ព័ត៌មានការចុះឈ្មោះ និងវិក្កយបត្រសិក្សា
                </h3>
                
                <div v-if="enrollments.length === 0" class="text-center py-10 bg-gray-50 rounded-lg">
                    <div class="text-gray-400 mb-2 italic">មិនទាន់មានការចុះឈ្មោះនៅឡើយ</div>
                    <a-button type="dashed" @click="openEnrollModalFor(student)">ចុះឈ្មោះឥឡូវនេះ</a-button>
                </div>

                <div v-else class="space-y-6">
                    <a-card v-for="enrollment in enrollments" :key="enrollment.id" class="shadow-sm border-2" :class="getPaymentStatusClass(enrollment)">
                        <template #title>
                            <div class="flex justify-between items-center">
                                <div class="flex items-center gap-2">
                                    <span class="bg-blue-600 text-white px-2 py-1 rounded text-xs">#{{ enrollment.id }}</span>
                                    <span class="font-bold">{{ enrollment.curriculum?.major_degree_level?.major?.name }} ({{ enrollment.semester?.name }} - {{ enrollment.academic_year?.name }})</span>
                                </div>
                                <div class="flex gap-2">
                                    <a-tag :color="getStatusTagColor(getOverallStatus(enrollment))">{{ getOverallStatus(enrollment).toUpperCase() }}</a-tag>
                                    <a-button type="primary" size="small" @click="openPaymentModal(enrollment)" v-if="getRemainingBalance(enrollment) > 0">
                                        <template #icon><DollarCircleOutlined /></template>
                                        បង់ប្រាក់
                                    </a-button>
                                </div>
                            </div>
                        </template>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div class="text-center pb-2 border-b md:border-b-0 md:border-r">
                                <div class="text-xs text-gray-500 uppercase">តម្លៃពេញ</div>
                                <div class="text-xl font-bold">${{ Number(enrollment.total_fee_to_pay).toFixed(2) }}</div>
                            </div>
                            <div class="text-center pb-2 border-b md:border-b-0 md:border-r">
                                <div class="text-xs text-gray-500 uppercase">បញ្ចុះតម្លៃ/អាហារូបករណ៍</div>
                                <div class="text-xl font-bold text-orange-500">-${{ Number(enrollment.discount).toFixed(2) }}</div>
                            </div>
                            <div class="text-center pb-2 border-b md:border-b-0 md:border-r">
                                <div class="text-xs text-gray-500 uppercase">ត្រូវបង់ជាក់ស្តែង (Net)</div>
                                <div class="text-xl font-bold text-blue-700">${{ Number(enrollment.final_fee).toFixed(2) }}</div>
                            </div>
                            <div class="text-center pb-2">
                                <div class="text-xs text-gray-500 uppercase">សមតុល្យជំពាក់</div>
                                <div class="text-xl font-bold" :class="getRemainingBalance(enrollment) > 0 ? 'text-red-600' : 'text-green-600'">
                                    ${{ Number(getRemainingBalance(enrollment)).toFixed(2) }}
                                </div>
                            </div>
                        </div>

                        <!-- 🧾 Payment History (Transactions) -->
                        <div class="mt-4 pt-4 border-t">
                            <div class="text-sm font-semibold mb-2 text-gray-700 italic">Audit Trail - ប្រវត្តិការបង់ប្រាក់ (Flexible Payments):</div>
                            <a-table :data-source="enrollment.payments" :pagination="false" size="small" bordered>
                                <a-table-column title="កាលបរិច្ឆេទ" dataIndex="payment_date" key="date">
                                    <template #default="{ text }">{{ dayjs(text).format('DD/MM/YYYY HH:mm') }}</template>
                                </a-table-column>
                                <a-table-column title="លេខយោង/វិក្កយបត្រ" dataIndex="transaction_ref" key="ref" />
                                <a-table-column title="ចំនួនបង់" dataIndex="amount_paid" key="amount">
                                    <template #default="{ text }"><span class="font-bold text-green-600">${{ Number(text).toFixed(2) }}</span></template>
                                </a-table-column>
                                <a-table-column title="វិធីបង់" dataIndex="payment_method" key="method" />
                                <a-table-column title="ស្ថានភាព" dataIndex="payment_status" key="status">
                                    <template #default="{ text }"><a-tag :color="getStatusTagColor(text)">{{ text }}</a-tag></template>
                                </a-table-column>
                            </a-table>
                        </div>
                    </a-card>
                </div>
            </div>
            <div v-else class="text-center py-20 bg-gray-50 rounded-lg border-2 border-dashed border-gray-200">
                <SearchOutlined style="font-size: 48px; color: #ccc;" />
                <div class="text-gray-400 mt-4 font-medium italic">សូមចុចប៊ូតុង "ពិនិត្យ/បង់ប្រាក់" ដើម្បីមើលព័ត៌មានលម្អិត</div>
            </div>

        <!-- 📝 Enrollment Modal -->
        <a-modal v-model:open="showEnrollModal" title="ចុះឈ្មោះសិស្ស (Student Enrollment)" @ok="submitEnroll" :confirm-loading="form.processing" width="700px">
            <template #footer>
                <a-button key="back" @click="showEnrollModal = false">បិទ</a-button>
                <a-button key="submit" type="primary" @click="submitEnroll" :loading="form.processing">បញ្ជាក់ការចុះឈ្មោះ</a-button>
            </template>
            <div class="mb-4 text-blue-800 bg-blue-50 p-3 rounded">
                ចុះឈ្មោះសិស្ស៖ <strong>{{ tempStudent?.user_information?.first_name }} {{ tempStudent?.user_information?.last_name }} ({{ tempStudent?.code }})</strong>
            </div>
            <a-form layout="vertical">
                <a-form-item label="ជំនាញ និងកម្មវិធីសិក្សា" required>
                    <a-select v-model:value="form.curriculum_id" placeholder="ជ្រើសរើស Major..." @change="fetchTuitionFee" show-search :filter-option="filterOption">
                        <a-select-option v-for="curr in curriculums" :key="curr.id" :value="curr.id">
                            {{ curr.major_degree_level?.major?.name }} [{{ curr.semester?.name }}] ({{ curr.academic_year?.name }})
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4 bg-gray-50 p-4 rounded-lg border">
                    <a-form-item label="តម្លៃសិក្សាគោល (Base Tuition)" class="mb-0">
                        <div v-if="isLoadingFee" class="flex items-center gap-2">
                             <a-spin size="small" /> <span class="text-xs italic text-gray-400">កំពុងទាញតម្លៃ...</span>
                        </div>
                        <div v-else>
                            <div class="text-2xl font-bold text-blue-800">${{ Number(form.total_fee).toFixed(2) }}</div>
                            <div class="text-[10px] text-gray-400 italic">ទាញចេញស្វ័យប្រវត្តិពី tbl_tuition_fees</div>
                        </div>
                    </a-form-item>
                    <a-form-item label="ប្រភេទនៃការបង់ប្រាក់" required class="mb-0">
                        <a-radio-group v-model:value="form.payment_plan" button-style="solid">
                            <a-radio-button value="full">បង់ផ្តាច់</a-radio-button>
                            <a-radio-button value="installments">បង់រំលស់</a-radio-button>
                        </a-radio-group>
                    </a-form-item>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a-form-item label="អាហារូបករណ៍ (%)">
                        <a-input-number v-model:value="form.discount_percent" :min="0" :max="100" style="width: 100%" @change="calculateAmountByPercent" />
                    </a-form-item>
                    <a-form-item label="ចំនួនទឹកប្រាក់ដែលត្រូវកាត់ ($)">
                        <a-input-number v-model:value="form.discount_amount" :min="0" style="width: 100%" @change="calculatePercentByAmount" />
                    </a-form-item>
                    <a-form-item v-if="form.payment_plan === 'installments'" label="បម្រុងបង់លើកដំបូង ($)">
                        <a-input-number v-model:value="form.initial_payment" :min="0" style="width: 100%"/>
                    </a-form-item>
                </div>

                <div class="bg-blue-900 text-white p-4 rounded-lg text-center mb-4 shadow-inner">
                    <div class="text-xs uppercase opacity-70">ចំនួនទឹកប្រាក់ដែលត្រូវទារ (Net Payable Invoice Amount)</div>
                    <div class="text-4xl font-bold">${{ Number(form.net_payable).toFixed(2) }}</div>
                </div>

                <a-form-item label="សម្គាល់">
                    <a-textarea v-model:value="form.remarks" rows="2" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- 💰 Payment Modal -->
        <a-modal v-model:open="showPaymentModal" title="ទទួលការបង់ប្រាក់" @ok="submitPayment" :confirm-loading="paymentForm.processing">
            <div v-if="activeEnrollment" class="mb-4 p-3 bg-gray-50 border-l-4 border-blue-500 rounded">
                <div class="text-sm font-bold">{{ activeEnrollment.curriculum?.major_degree_level?.major?.name }}</div>
                <div class="text-xs text-gray-500">សមតុល្យនៅសល់៖ <span class="text-red-500 font-bold">${{ Number(getRemainingBalance(activeEnrollment)).toFixed(2) }}</span></div>
            </div>
            
            <a-form layout="vertical">
                <a-form-item label="ចំនួនទឹកប្រាក់បង់" required>
                    <a-input-number v-model:value="paymentForm.amount_paid" :min="0.01" style="width: 100%" prefix="$" />
                </a-form-item>
                <a-form-item label="វិធីបង់ប្រាក់" required>
                    <a-select v-model:value="paymentForm.payment_method">
                        <a-select-option value="Cash">សាច់ប្រាក់ (Cash)</a-select-option>
                        <a-select-option value="ABA">ABA Pay</a-select-option>
                        <a-select-option value="Wing">Wing</a-select-option>
                        <a-select-option value="Acleda">Acleda X</a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item label="សម្គាល់">
                    <a-textarea v-model:value="paymentForm.remarks" rows="2" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    PlusOutlined, 
    SearchOutlined, 
    FileTextOutlined, 
    DollarCircleOutlined,
    FileSearchOutlined,
    UserOutlined
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import dayjs from 'dayjs';
import axios from 'axios';

const props = defineProps({
    student: Object,
    enrollments: Array,
    allStudents: Object,
    curriculums: Array,
    academicYears: Array,
    semesters: Array,
    filters: Object,
});

const searchTerm = ref(props.filters.search || '');
const showEnrollModal = ref(false);
const showPaymentModal = ref(false);
const activeEnrollment = ref(null);
const tempStudent = ref(null);
const isLoadingFee = ref(false);

const student = ref(props.student);
const enrollments = ref(props.enrollments || []);

const form = useForm({
    student_id: null,
    curriculum_id: null,
    total_fee: 0,
    discount_percent: 0,
    discount_amount: 0,
    net_payable: 0,
    payment_plan: 'full',
    initial_payment: 0,
    remarks: '',
});

const paymentForm = useForm({
    student_enrollment_id: null,
    amount_paid: 0,
    payment_method: 'Cash',
    remarks: '',
});

const handleSearch = (val) => {
    router.get(route('educational.billing.index'), { search: val }, { preserveState: true });
};

const handleMainPageChange = (p) => {
    router.get(route('educational.billing.index'), { search: searchTerm.value, page: p }, { preserveState: true });
};

const selectStudent = (st) => {
    router.get(route('educational.billing.index'), { 
        student_id: st.id, 
        search: searchTerm.value, 
        page: props.allStudents.current_page 
    }, { 
        preserveState: true,
        onSuccess: () => {
             setTimeout(() => {
                const el = document.getElementById('billing-details');
                if (el) el.scrollIntoView({ behavior: 'smooth' });
             }, 100);
        }
    });
};

const closeDetails = () => {
    student.value = null;
    enrollments.value = [];
};

const filterOption = (input, option) => {
    return option.children[0].toLowerCase().indexOf(input.toLowerCase()) >= 0;
};

const openEnrollModalFor = (st) => {
    tempStudent.value = st;
    form.reset();
    form.student_id = st.id;
    
    // Auto applies scholarship percentage
    if (st.active_scholarship?.scholarship) {
        form.discount_percent = Number(st.active_scholarship.scholarship.discount_percent);
        message.info(`បានរកឃើញអាហារូបករណ៍៖ ${st.active_scholarship.scholarship.name} (${form.discount_percent}%)`);
    }

    showEnrollModal.value = true;
};

const fetchTuitionFee = async (id) => {
    isLoadingFee.value = true;
    try {
        const response = await axios.get(route('educational.billing.fee'), { params: { curriculum_id: id } });
        if (response.data.success) {
            form.total_fee = Number(response.data.fee);
            if (form.total_fee === 0) {
                message.warning('រកមិនឃើញតម្លៃសិក្សាក្នុង tbl_tuition_fees សម្រាប់កម្មវិធីនេះទេ!');
            }
            calculateNetPayable();
        }
    } catch (e) {
        console.error(e);
    } finally {
        isLoadingFee.value = false;
    }
};

const calculateNetPayable = () => {
    form.net_payable = Math.max(0, form.total_fee - (form.discount_amount || 0));
    if (form.total_fee > 0) {
        form.discount_percent = Math.floor(((form.discount_amount || 0) / form.total_fee) * 100);
    }
};

const calculateAmountByPercent = () => {
    form.discount_amount = Math.round(form.total_fee * ((form.discount_percent || 0) / 100) * 100) / 100;
    calculateNetPayable();
};

const calculatePercentByAmount = () => {
    calculateNetPayable();
};

const submitEnroll = () => {
    if (!form.curriculum_id) {
        return message.error('សូមជ្រើសរើសជំនាញសិក្សា!');
    }
    form.post(route('educational.billing.enroll'), {
        onSuccess: () => {
            showEnrollModal.value = false;
            message.success('ការចុះឈ្មោះបានជោគជ័យ ✅');
            if (student.value && student.value.id === form.student_id) {
                selectStudent(student.value);
            }
        }
    });
};

const openPaymentModal = (enrollment) => {
    activeEnrollment.value = enrollment;
    paymentForm.student_enrollment_id = enrollment.id;
    paymentForm.amount_paid = getRemainingBalance(enrollment);
    showPaymentModal.value = true;
};

const submitPayment = () => {
    paymentForm.post(route('educational.billing.pay'), {
        onSuccess: () => {
            showPaymentModal.value = false;
            message.success('ការបង់ប្រាក់ត្រូវបានកត់ត្រា ✅');
            if (student.value) selectStudent(student.value);
        }
    });
};

// Logic Helpers
const getRemainingBalance = (enrollment) => {
    const totalPaid = (enrollment.payments || []).reduce((sum, p) => sum + Number(p.amount_paid), 0);
    return Math.max(0, Number(enrollment.final_fee) - totalPaid);
};

const getOverallStatus = (enrollment) => {
    const balance = getRemainingBalance(enrollment);
    const totalPaid = (enrollment.payments || []).reduce((sum, p) => sum + Number(p.amount_paid), 0);
    if (balance <= 0) return 'paid';
    if (totalPaid > 0) return 'partial';
    return 'unpaid';
};

const getStatusTagColor = (status) => {
    const map = { 'paid': 'green', 'partial': 'orange', 'unpaid': 'red' };
    return map[status] || 'default';
};

const getPaymentStatusClass = (enrollment) => {
    const status = getOverallStatus(enrollment);
    if (status === 'paid') return 'border-green-400 bg-green-50';
    if (status === 'partial') return 'border-orange-300';
    return 'border-gray-200';
};
</script>

<style scoped>
.transition-all {
    transition: all 0.3s ease-in-out;
}
</style>
