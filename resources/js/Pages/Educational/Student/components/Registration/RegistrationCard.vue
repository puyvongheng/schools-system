<template>
    <div class="registration-cards-grid grid grid-cols-1 md:grid-cols-2 gap-6">
        <div v-for="reg in registrations" :key="reg.id" class="relative group">
            <a-card class="admin-registration-card overflow-hidden border-none shadow-md hover:shadow-xl transition-all duration-300 rounded-3xl" :body-style="{ padding: 0 }">
                <!-- Header: Academic Context -->
                <div class="p-6 border-b border-gray-100 flex justify-between items-start bg-gradient-to-r from-blue-50 to-white">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-blue-600 flex items-center justify-center text-white shadow-lg shadow-blue-200">
                            <i class="fa-solid fa-calendar-check text-xl"></i>
                        </div>
                        <div>
                            <h3 class="m-0 text-lg font-black text-blue-900 leading-tight">{{ reg.academic_year?.name }}</h3>
                            <p class="m-0 text-[10px] font-black text-blue-400 uppercase tracking-widest">{{ reg.major?.name || 'General' }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a-tag :color="reg.status === 'active' ? 'success' : 'default'" class="m-0 rounded-full px-3 font-black border-none uppercase text-[9px] py-0.5">
                            {{ reg.status }}
                        </a-tag>
                        <a-popconfirm title="លុបការចុះឈ្មោះឆ្នាំសិក្សានេះ?" @confirm="deleteRegistration(reg.id)" ok-text="លុប" cancel-text="បោះបង់">
                            <a-button type="text" size="small" danger class="p-0 border-none hover:bg-red-50 flex items-center justify-center w-6 h-6 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity">
                                <DeleteOutlined style="font-size: 14px"/>
                            </a-button>
                        </a-popconfirm>
                    </div>
                </div>

                <!-- Body: Financial & Academic Summary -->
                <div class="p-6 bg-white">
                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100">
                            <p class="text-[10px] text-gray-400 font-black uppercase tracking-widest m-0 mb-1">តម្លៃសិក្សាសរុប</p>
                            <div class="text-xl font-black text-slate-800">${{ formatCurrencyRaw(reg.final_fee) }}</div>
                            <div v-if="reg.scholarship_percentage > 0" class="text-[9px] font-bold text-orange-500 mt-1 italic">
                                បញ្ចុះតម្លៃរួច -{{ reg.scholarship_percentage }}%
                            </div>
                        </div>
                        <div class="bg-blue-50/50 p-4 rounded-2xl border border-blue-100">
                            <p class="text-[10px] text-blue-400 font-black uppercase tracking-widest m-0 mb-1">ទឹកប្រាក់បានបង់</p>
                            <div class="text-xl font-black text-blue-700">${{ formatCurrencyRaw(calculatePaid(reg)) }}</div>
                        </div>
                        <div class="col-span-2 lg:col-span-1 p-4 rounded-2xl border flex flex-col justify-center" 
                             :class="calculateBalance(reg) > 0 ? 'bg-red-50 border-red-100' : 'bg-green-50 border-green-100'">
                            <p class="text-[10px] font-black uppercase tracking-widest m-0 mb-1"
                               :class="calculateBalance(reg) > 0 ? 'text-red-400' : 'text-green-400'">សមតុល្យត្រូវបង់</p>
                            <div class="text-xl font-black"
                                 :class="calculateBalance(reg) > 0 ? 'text-red-600' : 'text-green-600'">
                                 ${{ formatCurrencyRaw(calculateBalance(reg)) }}
                            </div>
                        </div>
                    </div>

                    <!-- Compact Enrollment List -->
                    <div class="mb-6">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest m-0 flex items-center gap-2">
                                <i class="fa-solid fa-layer-group text-blue-400"></i> Enrollment Breakdown
                            </h4>
                            <span class="text-[10px] font-bold text-slate-400">{{ reg.enrollments?.length }} ឆមាស</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <div v-for="enr in reg.enrollments" :key="enr.id" class="flex items-center gap-2 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-100 hover:border-blue-200 transition-colors cursor-default">
                                <span class="w-4 h-4 rounded-md bg-blue-600 text-white flex items-center justify-center text-[9px] font-black italic">{{ enr.curriculum?.semester?.name }}</span>
                                <span class="text-[11px] font-bold text-slate-600">{{ enr.curriculum?.study_shift?.name }}</span>
                            </div>
                            <div v-if="!reg.enrollments?.length" class="text-[10px] text-slate-300 font-bold italic py-2">មិនទាន់បានបញ្ចូលថ្នាក់រៀន</div>
                        </div>
                    </div>

                    <!-- Progress & Actions -->
                    <div class="pt-6 border-t border-slate-100 space-y-4">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Payment Progress</span>
                                <span class="text-xs font-black text-blue-600">{{ paymentPercentage(reg) }}%</span>
                            </div>
                            <a-progress :percent="paymentPercentage(reg)" :show-info="false" 
                                       :stroke-color="{ '0%': '#3b82f6', '100%': '#1d4ed8' }"
                                       stroke-width="12" class="p-progress-custom m-0 shadow-inner" />
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            <div class="flex gap-2">
                                <a-popover title="ប្រវត្តិបង់ប្រាក់" placement="bottomRight" trigger="click">
                                    <template #content>
                                        <div class="w-72 max-h-80 overflow-y-auto">
                                            <div v-for="pay in reg.payments" :key="pay.id" class="p-3 border-b last:border-b-0 hover:bg-slate-50 transition-colors rounded-lg">
                                                <div class="flex justify-between items-start mb-1">
                                                    <div class="flex flex-col">
                                                        <span class="text-[9px] font-black text-slate-400 uppercase leading-none">{{ pay.transaction_ref }}</span>
                                                        <span class="text-xs font-bold text-slate-700">{{ new Date(pay.payment_date).toLocaleDateString() }}</span>
                                                    </div>
                                                    <span class="text-sm font-black text-blue-600">${{ pay.amount_paid }}</span>
                                                </div>
                                                <div class="flex justify-between items-center gap-2 mt-2">
                                                    <a-select v-model:value="pay.verify_status" size="small" class="w-24 text-[9px]" @change="val => updatePaymentStatus(pay.id, val)">
                                                        <a-select-option value="pending">⏳ PENDING</a-select-option>
                                                        <a-select-option value="verified">✅ VERIFIED</a-select-option>
                                                        <a-select-option value="rejected">❌ REJECTED</a-select-option>
                                                    </a-select>
                                                    <div class="flex items-center gap-2">
                                                        <a-image v-if="pay.receipt_image" :src="`/storage/${pay.receipt_image}`" :width="20" class="rounded shadow-sm cursor-pointer" />
                                                        <a-popconfirm title="លុបទិន្នន័យនេះ?" v-if="pay.verify_status === 'rejected'" @confirm="deletePayment(pay.id)">
                                                            <DeleteOutlined class="text-red-400 cursor-pointer hover:text-red-600" />
                                                        </a-popconfirm>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <a-button shape="circle" size="small" class="flex items-center justify-center border-none shadow-md hover:scale-110 transition-transform">
                                        <HistoryOutlined />
                                    </a-button>
                                </a-popover>

                                <a-button @click="$emit('enroll', reg)" size="small" class="rounded-xl border-slate-200 text-slate-500 font-bold hover:text-blue-600 hover:border-blue-600">
                                    <i class="fa-solid fa-plus-circle mr-1"></i> Assign Class
                                </a-button>
                            </div>

                            <a-button type="primary" shape="round" 
                                    @click="$emit('pay', reg.id)"
                                    class="shadow-lg shadow-blue-200 font-black px-6 h-9 flex items-center gap-2 tracking-widest bg-blue-600 border-none hover:bg-blue-700">
                                <DollarOutlined /> បង់ប្រាក់
                            </a-button>
                        </div>
                    </div>
                </div>
            </a-card>
        </div>
    </div>
</template>

<script setup>
import { theme, message } from 'ant-design-vue';
import { DollarOutlined, HistoryOutlined, DeleteOutlined } from '@ant-design/icons-vue';
import axios from 'axios';
const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    registrations: { type: Array, default: () => [] }
});

const emit = defineEmits(['pay', 'refresh', 'enroll']);

const updatePaymentStatus = async (id, status) => {
    try {
        await axios.put(`/student-payments/${id}/verify`, { verify_status: status });
        message.success('បានប្តូរស្ថានភាពបង់ប្រាក់ជោគជ័យ ✅');
        emit('refresh');
    } catch (err) {
        message.error('ប្តូរស្ថានភាពមិនបានជោគជ័យ ❌');
        console.error(err);
    }
};

const deletePayment = async (id) => {
    try {
        await axios.delete(`/student-payments/${id}`);
        message.success('បានលុបទិន្នន័យបង់ប្រាក់ជោគជ័យ ✅');
        emit('refresh');
    } catch (err) {
        message.error('លុបមិនបានជោគជ័យ ❌');
    }
};

const deleteRegistration = async (id) => {
    try {
        await axios.delete(`/students/registration/${id}`);
        message.success('បានលុបការចុះឈ្មោះប្រចាំឆ្នាំជោគជ័យ ✅');
        emit('refresh');
    } catch (err) {
        message.error(err.response?.data?.message || 'លុបមិនបានជោគជ័យ ❌');
    }
};

const formatCurrencyRaw = (val) => new Intl.NumberFormat('en-US', { style: 'decimal', minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(val || 0);

const calculatePaid = (reg) => {
    if (!reg.payments) return 0;
    return reg.payments.reduce((sum, p) => sum + parseFloat(p.amount_paid), 0);
};

const calculateBalance = (reg) => {
    return Math.max(0, parseFloat(reg.final_fee) - calculatePaid(reg));
};

const paymentPercentage = (reg) => {
    if (!reg.final_fee || reg.final_fee == 0) return 0;
    const percent = (calculatePaid(reg) / reg.final_fee) * 100;
    return Math.min(100, Math.round(percent));
};
</script>

<style scoped>
.admin-registration-card {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}
.admin-registration-card:hover {
    transform: translateY(-8px) scale(1.02);
}
.p-progress-custom :deep(.ant-progress-inner) {
    background-color: #f1f5f9;
}
.registration-cards-grid {
    perspective: 1000px;
}
</style>






