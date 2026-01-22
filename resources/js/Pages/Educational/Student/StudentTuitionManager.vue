<template>
                <a-form layout="vertical" :model="form" ref="formRef">

                    <a-row :gutter="24">
                        <a-col :span="24" :lg="12">
                   <a-typography-title :level="4">
                        ព័ត៌មានការសិក្សា
                    </a-typography-title>


                            <a-form-item label="វេនសិក្សា (Shift)" required name="shift_id">
                                <a-select v-model:value="form.shift_id"  placeholder="ជ្រើសរើសវេនសិក្សា" allow-clear
                                    style="width: 100%">
                                    <a-select-option v-for="shift in shifts" :key="shift.id" :value="shift.id">
                                        {{ shift.name_kh }}
                                    </a-select-option>
                                </a-select>
                            </a-form-item>



                      <a-form-item label="ជ្រើសរើសតម្លៃសិក្សា (Major Pricing)" required>
                        <a-select v-model:value="form.major_pricing_id" show-search  allowClear :loading="loadingPricings"
                        placeholder="ស្វែងរកតាម ឆ្នាំសិក្សា / ជំនាញ..." @change="onSelectPricing"
                        option-filter-prop="label" class="pricing-select" :listHeight="350">
                        
                        <a-select-option v-for="p in pricings" :key="p.id" :value="p.id"
                            :label="`${p.academic_year?.name} - ${p.major_degree_level?.major?.name}`">
                            <a-row :gutter="[8, 4]" align="middle">

                                <a-col :span="24">
                                    <a-space>
                                        <a-typography-text strong>
                                            {{ p.major_degree_level?.major?.name }}
                                        </a-typography-text>
                                        <a-tag :color="getDegreeColor(p.major_degree_level?.degree_level?.name)">
                                            {{ p.major_degree_level?.degree_level?.name }}
                                        </a-tag>
                                    </a-space>
                                </a-col>

                                <a-col :span="24">
                                    <a-space direction="vertical" :size="0">
                                        <a-typography-text type="secondary">
                                            ឆ្នាំសិក្សា: {{ p.academic_year?.name }}
                                        </a-typography-text>
                                        <a-typography-text type="secondary" style="font-size: 12px;">
                                            ({{ formatDate(p.academic_year?.start_date) }} - {{
                                            formatDate(p.academic_year?.end_date) }})
                                        </a-typography-text>
                                    </a-space>
                                </a-col>

                                <a-col :span="24" style="margin-top: 4px;">
                                    <a-space align="center">

                                        <template v-if="Number(p.discount_value) > 0">
                                            <a-typography-text delete type="secondary">
                                                {{ formatCurrency(p.tuition_fee) }}
                                            </a-typography-text>

                                            <a-tag color="error">
                                                {{ p.discount_type === 'percent' ? `-${Number(p.discount_value)}%` :
                                                `-${formatCurrency(p.discount_value)}` }}
                                            </a-tag>
                                        </template>

                                        <a-typography-text type="success" strong>
                                            {{ formatCurrency(calculateFinalPrice(p)) }}
                                        </a-typography-text>

                                    </a-space>
                                </a-col>

                            </a-row>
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
                   <a-typography-title :level="4">
                        ព័ត៌មានការសិក្សា
                    </a-typography-title>
                    <a-card>
                        <a-flex gap="middle" vertical>

                          <a-typography-text>
                                តម្លៃសិក្សា:
                                {{ formatCurrency(selectedPricing?.tuition_fee) }}

                          </a-typography-text>

                          <a-typography-text v-if="selectedPricing?.discount_type === 'percent'">
                                បញ្ចុះតម្លៃ:
                                ({{ selectedPricing?.discount_value }}%)
                               -{{ formatCurrency(calculatedDiscount) }}
                            </a-typography-text>


    
                    <a-divider style="margin: 12px 0" />

                          <a-typography-text>
                                ប្រាក់ត្រូវបង់សរុប:
                                {{ formatCurrency(calculatedGrandTotal) }}
                           </a-typography-text>
                            <a-typography-text :class="remainingAmount > 0 ? 'text-red-500' : 'text-green-500'">
                                ប្រាក់នៅសល់:
                                {{ formatCurrency(remainingAmount) }}
                           </a-typography-text>
                        </a-flex>
                    </a-card>
                   <br>
                    <a-button type="primary" size="large" block :loading="loading" @click="submitAll">
                                 
                                  ចុះឈ្មោះ
                   </a-button>
                        </a-col>
                    </a-row>
                </a-form>


        <a-modal v-model:open="showResultModal" :footer="null" :closable="true" centered width="600px">
            <a-result status="success" title="ការចុះឈ្មោះជោគជ័យ!">
           <template #subTitle>
                </template>

                <template #extra>

                    <pre>{{ result }}</pre>

         


                </template>
            </a-result>
        </a-modal>
 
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
        major_degree_level_id: null,

        academic_year_id: null,
        major_id: null,
        shift_id: null, // Fixed: removed 's'
        year_level: null,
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
            form.value.major_degree_level_id = pricing.major_degree_level_id;

            form.value.tuition_fee = Number(pricing.tuition_fee);


            // amount_due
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
        height: 24px;
      
    }

 
</style>