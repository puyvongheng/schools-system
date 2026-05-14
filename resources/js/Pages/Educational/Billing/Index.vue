<template>
    <AuthenticatedLayout :header-title="t('enrollment_billing')">
        <PageHeader
            :title="t('enrollment_billing') || 'គ្រប់គ្រងការចុះឈ្មោះ និងបង់ប្រាក់សិស្ស (Enrollment & Billing)'"
        >
            <template #title>
                គ្រប់គ្រងការចុះឈ្មោះ និងបង់ប្រាក់សិស្ស (Enrollment & Billing)
            </template>
            <template #extra>
                <a-input-search
                    v-model:value="searchTerm"
                    placeholder="ស្វែងរកឈ្មោះ ឬលេខកូដសិស្ស..."
                    style="width: 300px"
                    @search="handleSearch"
                    enter-button
                />
            </template>
        </PageHeader>

            <!-- 📊 Main Student Table -->
            <a-table :data-source="allStudents.data" :pagination="false" bordered class="mb-6">
                <a-table-column title="លេខកូដ" dataIndex="code" key="code" />
                <a-table-column title="ឈ្មោះសិស្ស" key="name">
                    <template #default="{ record }">
                        <a-typography-text strong>{{ record.user_information?.first_name }} {{ record.user_information?.last_name }}</a-typography-text>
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
                        <a-space v-if="hasPermission('finance.payments.edit')">
                            <a-button type="primary" size="small" @click="selectStudent(record)">
                                <template #icon><FileSearchOutlined /></template>
                                ពិនិត្យ/បង់ប្រាក់
                            </a-button>
                            <a-button type="primary" ghost size="small" @click="openEnrollModalFor(record)">
                                <template #icon><PlusOutlined /></template>
                                ចុះឈ្មោះ (Enroll)
                            </a-button>
                        </a-space>
                        <a-button v-else type="primary" size="small" @click="selectStudent(record)">
                            <template #icon><FileSearchOutlined /></template>
                            ពិនិត្យ
                        </a-button>
                    </template>
                </a-table-column>
            </a-table>

            <!-- 📄 Pagination for Main Table -->
            <a-flex justify="end" class="mb-6">
                <a-pagination v-model:current="allStudents.current_page" :total="allStudents.total" :page-size="allStudents.per_page" @change="handleMainPageChange" />
            </a-flex>

            <a-divider dashed />

            <!-- 👤 Selected Student Profile Summary & Details -->
            <div v-if="student" id="billing-details" class="mt-8 transition-all">
                <a-flex justify="between" align="center" class="mb-4">
                    <a-typography-title :level="4" style="margin: 0">
                        <UserOutlined /> ព័ត៌មានលម្អិត៖ {{ student.user_information?.first_name }} {{ student.user_information?.last_name }}
                    </a-typography-title>
                    <a-button @click="closeDetails">បិទ</a-button>
                </a-flex>
                
                <a-card class="mb-6" :body-style="{ backgroundColor: '#f0f5ff', border: '1px solid #d6e4ff', borderRadius: '8px' }">
                    <a-row :gutter="[24, 24]" align="middle">
                        <a-col :xs="24" :md="8">
                            <a-space :size="16">
                                <a-avatar :size="64" :src="student.user_information?.avatar" />
                                <div>
                                    <a-typography-title :level="4" style="margin: 0; color: #002766;">{{ student.user_information?.first_name }} {{ student.user_information?.last_name }}</a-typography-title>
                                    <a-typography-text type="secondary">កូដ៖ {{ student.code }}</a-typography-text>
                                </div>
                            </a-space>
                        </a-col>
                        <a-col :xs="12" :md="8" style="border-left: 1px solid #d6e4ff;">
                            <a-typography-text type="secondary" style="font-size: 10px; text-transform: uppercase; display: block;">កម្រិតសិក្សា</a-typography-text>
                            <a-typography-text strong>{{ student.academic_year?.name }} - {{ student.generation?.name }}</a-typography-text>
                        </a-col>
                        <a-col :xs="12" :md="8" style="border-left: 1px solid #d6e4ff;">
                            <a-typography-text type="secondary" style="font-size: 10px; text-transform: uppercase; display: block;">ស្ថានភាពសរុប</a-typography-text>
                            <a-tag :color="student.status === 'active' ? 'green' : 'orange'">{{ student.status?.toUpperCase() }}</a-tag>
                        </a-col>
                    </a-row>
                </a-card>

                <!-- 📝 Enrollment & Invoices List -->
                <a-typography-title :level="5" class="mb-4">
                    <FileTextOutlined /> ព័ត៌មានការចុះឈ្មោះ និងវិក្កយបត្រសិក្សា
                </a-typography-title>
                
                <a-empty v-if="enrollments.length === 0" class="py-10 bg-gray-50 rounded-lg">
                    <template #description>
                        <span class="text-gray-400 italic">មិនទាន់មានការចុះឈ្មោះនៅឡើយ</span>
                    </template>
                    <a-button type="dashed" @click="openEnrollModalFor(student)">ចុះឈ្មោះឥឡូវនេះ</a-button>
                </a-empty>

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
                                    <a-button v-if="hasPermission('finance.payments.edit') && getRemainingBalance(enrollment) > 0" type="primary" size="small" @click="openPaymentModal(enrollment)">
                                        <template #icon><DollarCircleOutlined /></template>
                                        បង់ប្រាក់
                                    </a-button>
                                </div>
                            </div>
                        </template>

                        <a-row :gutter="16">
                            <a-col :xs="24" :sm="12" :md="6">
                                <a-statistic title="តម្លៃពេញ" :value="enrollment.total_fee_to_pay" prefix="$" :precision="2" />
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="6">
                                <a-statistic title="បញ្ចុះតម្លៃ/អាហារូបករណ៍" :value="enrollment.discount" prefix="-$" :precision="2" :value-style="{ color: '#fa8c16' }" />
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="6">
                                <a-statistic title="ត្រូវបង់ជាក់ស្តែង (Net)" :value="enrollment.final_fee" prefix="$" :precision="2" :value-style="{ color: '#1890ff' }" />
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="6">
                                <a-statistic title="សមតុល្យជំពាក់" :value="getRemainingBalance(enrollment)" prefix="$" :precision="2" :value-style="{ color: getRemainingBalance(enrollment) > 0 ? '#f5222d' : '#52c41a' }" />
                            </a-col>
                        </a-row>

                        <div class="mt-4 pt-4 border-t">
                            <a-typography-text type="secondary" italic strong style="display: block; margin-bottom: 8px;">Audit Trail - ប្រវត្តិការបង់ប្រាក់ (Flexible Payments):</a-typography-text>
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
            <a-empty v-else class="py-20 bg-gray-50 rounded-lg border-2 border-dashed border-gray-200">
                <template #description>
                    <a-typography-text type="secondary" italic>សូមចុចប៊ូតុង "ពិនិត្យ/បង់ប្រាក់" ដើម្បីមើលព័ត៌មានលម្អិត</a-typography-text>
                </template>
                <template #image>
                    <SearchOutlined style="font-size: 48px; color: #ccc;" />
                </template>
            </a-empty>

        <!-- 📝 Enrollment Modal -->
        <a-modal v-model:open="showEnrollModal" title="ចុះឈ្មោះសិស្ស (Student Enrollment)" @ok="submitEnroll" :confirm-loading="form.processing" width="700px">
            <template #footer>
                <a-button key="back" @click="showEnrollModal = false">បិទ</a-button>
                <a-button key="submit" type="primary" @click="submitEnroll" :loading="form.processing">បញ្ជាក់ការចុះឈ្មោះ</a-button>
            </template>
            <a-alert type="info" class="mb-4" show-icon>
                <template #message>
                    ចុះឈ្មោះសិស្ស៖ <strong>{{ tempStudent?.user_information?.first_name }} {{ tempStudent?.user_information?.last_name }} ({{ tempStudent?.code }})</strong>
                </template>
            </a-alert>
            <a-form layout="vertical">
                <a-form-item label="ជំនាញ និងកម្មវិធីសិក្សា" required>
                    <a-select v-model:value="form.curriculum_id" placeholder="ជ្រើសរើស Major..." @change="fetchTuitionFee" show-search :filter-option="filterOption">
                        <a-select-option v-for="curr in curriculums" :key="curr.id" :value="curr.id">
                            {{ curr.major_degree_level?.major?.name }} [{{ curr.semester?.name }}] ({{ curr.academic_year?.name }})
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-row :gutter="16" class="mb-4 bg-gray-50 p-4 rounded-lg border">
                    <a-col :span="12">
                        <a-form-item label="តម្លៃសិក្សាគោល (Base Tuition)" class="mb-0">
                            <div v-if="isLoadingFee" class="flex items-center gap-2">
                                <a-spin size="small" /> <span class="text-xs italic text-gray-400">កំពុងទាញតម្លៃ...</span>
                            </div>
                            <div v-else>
                                <a-typography-title :level="3" style="margin: 0; color: #002766;">${{ Number(form.total_fee).toFixed(2) }}</a-typography-title>
                                <a-typography-text type="secondary" style="font-size: 10px; display: block;">ទាញចេញស្វ័យប្រវត្តិពី tbl_tuition_fees</a-typography-text>
                            </div>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="ប្រភេទនៃការបង់ប្រាក់" required class="mb-0">
                            <a-radio-group v-model:value="form.payment_plan" button-style="solid">
                                <a-radio-button value="full">បង់ផ្តាច់</a-radio-button>
                                <a-radio-button value="installments">បង់រំលស់</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-row :gutter="16">
                    <a-col :span="8">
                        <a-form-item label="អាហារូបករណ៍ (%)">
                            <a-input-number v-model:value="form.discount_percent" :min="0" :max="100" style="width: 100%" @change="calculateAmountByPercent" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item label="ចំនួនទឹកប្រាក់ដែលត្រូវកាត់ ($)">
                            <a-input-number v-model:value="form.discount_amount" :min="0" style="width: 100%" @change="calculatePercentByAmount" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8" v-if="form.payment_plan === 'installments'">
                        <a-form-item label="បម្រុងបង់លើកដំបូង ($)">
                            <a-input-number v-model:value="form.initial_payment" :min="0" style="width: 100%"/>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-card class="bg-blue-900 text-white p-4 rounded-lg text-center mb-4 shadow-inner">
                    <a-typography-text style="color: rgba(255,255,255,0.7); font-size: 10px; text-transform: uppercase; display: block;">ចំនួនទឹកប្រាក់ដែលត្រូវទារ (Net Payable Invoice Amount)</a-typography-text>
                    <a-typography-title :level="2" style="margin: 0; color: white; display: block;">${{ Number(form.net_payable).toFixed(2) }}</a-typography-title>
                </a-card>

                <a-form-item label="សម្គាល់">
                    <a-textarea v-model:value="form.remarks" rows="2" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- 💰 Payment Modal -->
        <a-modal v-model:open="showPaymentModal" title="ទទួលការបង់ប្រាក់" @ok="submitPayment" :confirm-loading="paymentForm.processing">
            <a-alert v-if="activeEnrollment" type="info" class="mb-4" show-icon>
                <template #message>
                    <a-typography-text strong>{{ activeEnrollment.curriculum?.major_degree_level?.major?.name }}</a-typography-text>
                </template>
                <template #description>
                    សមតុល្យនៅសល់៖ <a-typography-text type="danger" strong>${{ Number(getRemainingBalance(activeEnrollment)).toFixed(2) }}</a-typography-text>
                </template>
            </a-alert>
            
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
import PageHeader from '@/Pages/components/PageHeader.vue';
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
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();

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






