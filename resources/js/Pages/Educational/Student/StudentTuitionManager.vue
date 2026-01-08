<template>
    <div class="enroll-payment-container">
        <div class="p-4">
            <a-card :bordered="false" class="shadow-sm rounded-lg">
                <a-form layout="vertical" :model="form" ref="formRef">

                    <a-row :gutter="24">
                        <a-col :span="24" :lg="12">
                            <h3 class="text-lg font-semibold text-gray-700 mb-4">
                                <i class="bi bi-person-lines-fill text-primary me-2"></i>ព័ត៌មានការសិក្សា
                            </h3>

                            <a-form-item label="លេខសម្គាល់សិស្ស (Student ID)" required>
                                <a-input v-model:value="form.student_id" disabled
                                    class="bg-gray-50 text-gray-500 font-bold" />
                            </a-form-item>

<!-- 
                            <a-form-item label="ឆ្នាំសិក្សា (Year Level)" required name="year_level">
                                <a-radio-group v-model:value="form.year_level" button-style="solid" class="w-full">
                                    <a-radio-button value="1" class="text-center w-1/4">ឆ្នាំទី 1</a-radio-button>
                                    <a-radio-button value="2" class="text-center w-1/4">ឆ្នាំទី 2</a-radio-button>
                                    <a-radio-button value="3" class="text-center w-1/4">ឆ្នាំទី 3</a-radio-button>
                                    <a-radio-button value="4" class="text-center w-1/4">ឆ្នាំទី 4</a-radio-button>
                                </a-radio-group>
                            </a-form-item> -->

                            <a-form-item label="វេនសិក្សា (Shift)" required name="shift_id">
                                <a-select v-model:value="form.shift_id" placeholder="ជ្រើសរើសវេនសិក្សា" allow-clear
                                    style="width: 100%">
                                    <a-select-option v-for="shift in shifts" :key="shift.id" :value="shift.id">
                                        {{ shift.name_kh }}
                                    </a-select-option>
                                </a-select>
                            </a-form-item>

                            <a-form-item label="ជ្រើសរើសតម្លៃសិក្សា (Major Pricing)" required>
                                <a-select v-model:value="form.major_pricing_id" show-search :loading="loadingPricings"
                                    placeholder="ស្វែងរកតាម ឆ្នាំសិក្សា / ជំនាញ..." @change="onSelectPricing"
                                    style="width: 100%" option-filter-prop="label" class="pricing-select"
                                    :listHeight="350">
                                    <a-select-option v-for="p in pricings" :key="p.id" :value="p.id"
                                        :label="`${p.academic_year?.name} - ${p.major_degree_level?.major?.name}`">

                                        <div class="py-2 w-full border-b border-gray-100 last:border-0">

                                            <div class="flex justify-between items-start mb-1 gap-2">
                                                <a-typography-text strong class="text-slate-700 leading-tight"
                                                    style="max-width: 70%" :content="p.major_degree_level?.major?.name"
                                                    :ellipsis="{ tooltip: true }" />
                                                <a-tag color="processing" :bordered="false" class="m-0 font-medium">
                                                    {{ p.academic_year?.name }}
                                                </a-tag>
                                            </div>

                                            <div class="flex items-center gap-2 mb-3 text-xs text-gray-400">
                                                <CalendarOutlined />
                                                <span>
                                                    {{ formatDate(p.academic_year?.start_date) }} - {{
                                                    formatDate(p.academic_year?.end_date) }}
                                                </span>
                                            </div>

                                            <div class="flex justify-between items-end">

                                                <div class="flex gap-1">
                                                    <a-tag
                                                        :color="getDegreeColor(p.major_degree_level?.degree_level?.name)"
                                                        class="text-[10px] px-1 m-0">
                                                        {{ p.major_degree_level?.degree_level?.name }}
                                                    </a-tag>
                                                    <a-tag :bordered="false" class="text-[10px] bg-gray-100 m-0">
                                                        {{ p.student_type }}
                                                    </a-tag>
                                                </div>

                                                <div class="flex flex-col items-end">
                                                    <div v-if="Number(p.discount_value) > 0"
                                                        class="flex items-center gap-1 mb-0.5">
                                                        <span class="text-[11px] text-gray-400 line-through">
                                                            {{ formatCurrency(p.tuition_fee) }}
                                                        </span>
                                                        <a-tag color="error" class="m-0 text-[10px] px-1 h-4 leading-4">
                                                            {{ p.discount_type === 'percent' ?
                                                                `-${Number(p.discount_value)}%` :
                                                            `-${formatCurrency(p.discount_value)}` }}
                                                        </a-tag>
                                                    </div>

                                                    <span class="text-orange-600 font-bold font-mono text-base">
                                                        {{ formatCurrency(calculateFinalPrice(p)) }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </a-select-option>
                                </a-select>
                            </a-form-item>

                            <transition name="fade">
                                <a-card v-if="selectedPricing" size="small"
                                    class="bg-blue-50 border-blue-100 mt-4 rounded-lg">
                                    <template #title>
                                        <span class="text-blue-700"><i
                                                class="bi bi-info-circle me-2"></i>ព័ត៌មានលម្អិត</span>
                                    </template>
                                    <a-descriptions :column="1" size="small">
                                        <a-descriptions-item label="សាកលវិទ្យាល័យ">
                                            {{ selectedPricing.major_degree_level?.major?.department?.faculty?.name }}
                                        </a-descriptions-item>
                                        <a-descriptions-item label="ជំនាញ">
                                            <span class="font-semibold">{{
                                                selectedPricing.major_degree_level?.major?.name }}</span>
                                        </a-descriptions-item>
                                        <a-descriptions-item label="កម្រិត">
                                            <a-tag
                                                :color="getDegreeColor(selectedPricing.major_degree_level?.degree_level?.name)">
                                                {{ selectedPricing.major_degree_level?.degree_level?.name }}
                                            </a-tag>
                                        </a-descriptions-item>
<!--                                         
                                        <a-descriptions-item label="ឆ្នាំសិក្សា">
                                            <span v-if="form.year_level" class="font-bold text-blue-600">ឆ្នាំទី {{
                                                form.year_level }}</span>
                                            <span v-else class="text-gray-400 text-xs">-</span>
                                        </a-descriptions-item> -->

                                        <a-descriptions-item label="វេនសិក្សា">
                                            <span v-if="form.shift_id" class="font-bold text-purple-600">
                                                {{shifts.find(s => s.id === form.shift_id)?.name_kh}}
                                            </span>
                                            <span v-else class="text-gray-400 text-xs">-</span>
                                        </a-descriptions-item>
                                    </a-descriptions>
                                </a-card>
                            </transition>
                        </a-col>

                        <a-col :span="24" :lg="12" class="mt-6 lg:mt-0">
                            <h3 class="text-lg font-semibold text-gray-700 mb-4">
                                <i class="bi bi-wallet2 text-primary me-2"></i>ការបង់ប្រាក់ (Payment)
                            </h3>

                            <a-card class="rounded-lg shadow-sm border border-gray-200">
                                <div class="space-y-4">

                                    <div class="flex justify-between items-center text-gray-600">
                                        <span>តម្លៃសិក្សាមូលដ្ឋាន (Tuition Fee):</span>
                                        <span class="font-medium">{{ formatCurrency(selectedPricing?.tuition_fee)
                                            }}</span>
                                    </div>

                                    <div class="flex justify-between items-center text-green-600">
                                        <span>
                                            <i class="bi bi-tag-fill me-1"></i>បញ្ចុះតម្លៃ
                                            <span v-if="selectedPricing?.discount_type === 'percent'"
                                                class="text-xs bg-green-100 px-1 rounded ml-1">
                                                ({{ selectedPricing?.discount_value }}%)
                                            </span>
                                        </span>
                                        <span class="font-medium">-{{ formatCurrency(calculatedDiscount) }}</span>
                                    </div>

                                    <a-divider style="margin: 12px 0" />

                                    <div class="flex justify-between items-center text-lg">
                                        <span class="font-bold text-gray-800">ប្រាក់ត្រូវបង់សរុប (Grand Total):</span>
                                        <span class="font-bold text-primary text-xl">
                                            {{ formatCurrency(calculatedGrandTotal) }}
                                        </span>
                                    </div>

                                    <!-- <div class="bg-gray-50 p-4 rounded-md mt-4 border border-gray-200">
                                        <a-form-item label="ប្រាក់ដែលបង់ (Paid Amount)" class="mb-0">
                                            <a-input-number v-model:value="form.amount_paid" style="width: 100%"
                                                size="large"
                                                :formatter="value => `$ ${value}`.replace(/\B(?=(\d{3})+(?!\d))/g, ',')"
                                                :parser="value => value.replace(/\$\s?|(,*)/g, '')" :min="0"
                                                :max="calculatedGrandTotal" />
                                        </a-form-item>
                                    </div> -->

                                    <div class="flex justify-between items-center pt-2">
                                        <span class="text-gray-500">ប្រាក់នៅសល់ (Remaining):</span>
                                        <span class="font-bold text-lg"
                                            :class="remainingAmount > 0 ? 'text-red-500' : 'text-green-500'">
                                            {{ formatCurrency(remainingAmount) }}
                                        </span>
                                    </div>
                                </div>
                            </a-card>

                            <div class="mt-6">
                                <a-button type="primary" size="large" block :loading="loading" @click="submitAll"
                                    class="h-12 text-lg font-medium shadow-md">
                                    <template #icon>
                                        <CheckCircleOutlined />
                                    </template>
                                    បញ្ចប់ការចុះឈ្មោះ (Enroll & Pay)
                                </a-button>
                            </div>
                        </a-col>
                    </a-row>
                </a-form>
            </a-card>
        </div>

        <a-modal v-model:open="showResultModal" :footer="null" :closable="false" centered width="600px">
            <a-result status="success" title="ការចុះឈ្មោះជោគជ័យ!">
                <template #subTitle>
                    <div class="text-gray-500">
                        Enrollment ID: <b>{{ result?.enrollment?.id }}</b> | Payment ID: <b>{{ result?.payment?.id
                            }}</b>
                    </div>
                </template>
                <template #extra>
                    <div class="bg-gray-50 p-4 rounded-lg text-left border border-gray-200 mb-6">
                        <a-descriptions :column="2" size="small">
                            <a-descriptions-item label="កាលបរិច្ឆេទ">{{ formatDate(result?.created_at)
                                }}</a-descriptions-item>
                            <a-descriptions-item label="ស្ថានភាព">
                                <a-tag color="green">{{ result?.payment?.payment_status?.toUpperCase() }}</a-tag>
                            </a-descriptions-item>
                            <a-descriptions-item label="ប្រាក់ត្រូវបង់" class="font-bold">
                                {{ formatCurrency(result?.payment?.amount_due) }}
                            </a-descriptions-item>
                            <a-descriptions-item label="ប្រាក់បានបង់" class="text-green-600 font-bold">
                                {{ formatCurrency(result?.payment?.amount_paid) }}
                            </a-descriptions-item>
                            <a-descriptions-item label="ប្រាក់នៅសល់" class="text-red-500">
                                {{ formatCurrency(result?.payment?.balance) }}
                            </a-descriptions-item>
                        </a-descriptions>
                    </div>
                    <a-button key="reset" type="primary" @click="resetForm">ចុះឈ្មោះសិស្សថ្មី (Reset)</a-button>
                </template>
            </a-result>
        </a-modal>
    </div>
</template>

<script setup>
    import { ref, computed, onMounted } from 'vue';
    import axios from 'axios';
    import { message } from 'ant-design-vue';
    import { CalendarOutlined, CheckCircleOutlined } from '@ant-design/icons-vue';
    import dayjs from 'dayjs';

    const props = defineProps({
        id: { type: [String, Number], required: true }
    });

    // --- State ---
    const studentId = ref(props.id);
    const pricings = ref([]);
    const shifts = ref([]);
    const selectedPricing = ref(null);
    const loading = ref(false);
    const loadingPricings = ref(false);
    const result = ref(null);
    const showResultModal = ref(false);

    const form = ref({
        student_id: studentId.value,
        major_pricing_id: null,
        academic_year_id: null,
        major_id: null,
        shift_id: null, // Fixed: removed 's'
        year_level: null,
        student_type: 'normal',
        tuition_fee: 0,
        amount_due: 0,
        amount_paid: 0,
        payment_method_id: null,
    });

    // --- Helpers ---
    const formatDate = (dateString) => {
        if (!dateString) return 'N/A';
        return dayjs(dateString).format('DD MMM YYYY');
    };

    const formatCurrency = (val) => {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(val || 0));
    };

    const getDegreeColor = (name) => {
        const colors = { 'Associate': 'cyan', 'Bachelor': 'blue', 'Master': 'purple', 'Doctorate': 'gold' };
        return colors[name] || 'default';
    };

    const calculateFinalPrice = (pricing) => {
        if (!pricing) return 0;
        const fee = Number(pricing.tuition_fee || 0);
        const discountVal = Number(pricing.discount_value || 0);
        if (discountVal <= 0) return fee;
        return pricing.discount_type === 'percent' ? fee - (fee * discountVal / 100) : fee - discountVal;
    };

    // --- Computed ---
    const calculatedDiscount = computed(() => {
        if (!selectedPricing.value) return 0;
        const price = Number(selectedPricing.value.tuition_fee || 0);
        return price - calculateFinalPrice(selectedPricing.value);
    });

    const calculatedGrandTotal = computed(() => {
        if (!selectedPricing.value) return 0;
        return calculateFinalPrice(selectedPricing.value);
    });

    const remainingAmount = computed(() => {
        const paid = Number(form.value.amount_paid || 0);
        return Math.max(0, calculatedGrandTotal.value - paid);
    });

    // --- Actions ---
    async function loadPricings() {
        loadingPricings.value = true;
        try {
            const { data } = await axios.get('/major-pricings/latest-active');
            pricings.value = data.data || [];
            shifts.value = data.shifts || [];
        } catch (e) {
            console.error(e);
            message.error('មិនអាចទាញទិន្នន័យតម្លៃសិក្សាបានទេ');
        } finally {
            loadingPricings.value = false;
        }
    }

    function onSelectPricing(id) {
        const pricing = pricings.value.find(p => p.id === id);
        selectedPricing.value = pricing;

        if (pricing) {
            form.value.major_pricing_id = pricing.id;
            form.value.academic_year_id = pricing.academic_year_id;
            form.value.major_id = pricing.major_degree_level?.major_id;
            form.value.tuition_fee = Number(pricing.tuition_fee);

            // Auto Calculate Amount Due
            form.value.amount_due = calculateFinalPrice(pricing);
            form.value.amount_paid = 0;
        }
    }

    async function submitAll() {
        if (!form.value.student_id) return message.warning('សូមបញ្ចូលលេខសម្គាល់សិស្ស');
        if (!form.value.major_pricing_id) return message.warning('សូមជ្រើសរើសតម្លៃសិក្សា');
        if (!form.value.shift_id) return message.warning('សូមជ្រើសរើសវេនសិក្សា');

        loading.value = true;
        try {
            const payload = {
                ...form.value,
                payment_status: remainingAmount.value <= 0 ? 'paid' : 'partial',
            };

            const res = await axios.post('/students/enrollWithPayment', payload);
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
        result.value = null;
        selectedPricing.value = null;
        form.value = {
            student_id: studentId.value,
            major_pricing_id: null,
            academic_year_id: null,
            major_id: null,
            shift_id: null,
            year_level: null,
            student_type: 'normal',
            tuition_fee: 0,
            amount_due: 0,
            amount_paid: 0,
            payment_method_id: null,
        };
    }

    onMounted(() => loadPricings());
</script>

<style scoped>

    /* ធ្វើឲ្យ Select Dropdown ខ្ពស់ ដើម្បីដាក់ Card បានស្អាត */
    :deep(.pricing-select .ant-select-selector) {
        height: auto !important;
        min-height: 50px;
        padding-top: 4px;
        padding-bottom: 4px;
    }

    /* Custom transitions */
    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.3s ease;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
    }
</style>