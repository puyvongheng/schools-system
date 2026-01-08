


<template>

   
        <a-table :data-source="registers" row-key="id" :pagination="false" :scroll="{ x: 900 }" :bordered

            :expand-row-by-click="true" >

            <a-table-column title="ID" dataIndex="id" width="60px" align="center">
                <template #default="{ record }">
                    <span >#{{ record.id }}</span>
                </template>
            </a-table-column>

          <a-table-column title="Total Amount" width="100px" align="center">
                <template #default="{ record }">
                    <a-space>
                    <a-typography-text strong :type="getTotalAmount(record) > 0 ? 'danger' : 'success'">
                        {{ formatCurrency(getTotalAmount(record)) }}
                    </a-typography-text>

                    <a-tag v-if="getTotalAmount(record) <= 0" color="success" 
class="ml-2 rounded-0"                    >
                        Paid
                    </a-tag>
                    </a-space>
                </template>
            </a-table-column>


            <a-table-column title="Tuition Fee" width="100px" align="center">
                <template #default="{ record }">
                    <span class="font-bold text-gray-700">{{ formatCurrency(record.tuition_fee) }}</span>
                </template>
            </a-table-column>

  

            <a-table-column title="Status" align="center" width="80px">
                <template #default="{ record }">
                        {{ record.status }}
                </template>
            </a-table-column>

            <a-table-column title="Action" align="center" width="80px">
                <template #default="{ record }">
                    <a-space>
                        <a-tooltip title="បង់ប្រាក់ (Pay)">
                            <a-button type="primary" shape="circle" @click.stop="$emit('pay', record.id)"
                                :disabled="parseFloat(record.remaining_balance) <= 0">
                                <DollarOutlined />
                            </a-button>
                        </a-tooltip>

                        <a-tooltip title="វិក្កយបត្រ (Invoice)">
                            <a :href="`/invoice/pdf?student_register_id=${record.id}`" target="_blank" @click.stop>
                                <a-button shape="circle">
                                    <FilePdfOutlined />
                                </a-button>
                            </a>
                        </a-tooltip>

                        <a-tooltip title="បង្កាន់ដៃចុងក្រោយ (Latest Receipt)"
                            v-if="record.payments && record.payments.length > 0">
                            <a :href="`/invoice/pdf?student_payment_id=${record.payments[0].id}`" target="_blank"
                                @click.stop>
                                <a-button shape="circle" type="dashed">
                                    <FileTextOutlined />
                                </a-button>
                            </a>
                        </a-tooltip>
                    </a-space>
                </template>
            </a-table-column>

            <template #expandedRowRender="{ record: reg }">
                    <div class="mb-3 flex justify-between items-center">
                        <span class="font-bold text-gray-600">
                            <HistoryOutlined class="mr-1" /> ប្រវត្តិបង់ប្រាក់ (Payment History)
                        </span>
                        <span class="text-xs text-gray-400" v-if="!reg.payments?.length">
                            មិនទាន់មានទិន្នន័យបង់ប្រាក់
                        </span>
                    </div>

                    <a-table v-if="reg.payments?.length" :data-source="reg.payments" :pagination="false" size="small"
                        row-key="id" >

                        <a-table-column title="Date" width="120px">
                            <template #default="{ record }">
                                {{ new Date(record.payment_date).toLocaleDateString() }}
                            </template>
                        </a-table-column>

                    <a-table-column title="date_due" width="120px">

                        <template #default="{ record }">
                           Due: {{ formatDate(record.date_due) }}



                        </template>
                    </a-table-column>



                        <a-table-column title="Ref / Method" width="160px">
                            <template #default="{ record }">
                                    <span class="">{{ record.transaction_ref || 'N/A' }}</span>
                            
                              
                            </template>
                        </a-table-column>

                        <a-table-column title=" Method" >
                            <template #default="{ record }">
                        
                                    <a-tag class="rounded-0" color="blue" v-if="record.payment_method">
                                        {{ record.payment_method.name }}
                                    </a-tag>
                            
                            </template>
                        </a-table-column>

                        <a-table-column title="Amount" align="right" width="120px">
                            <template #default="{ record }">
                                <span class="text-blue-600 font-bold">{{ formatCurrency(record.amount_paid) }}</span>
                            </template>
                        </a-table-column>

                        <a-table-column title="Receipt Image" align="center" width="100px">
                            <template #default="{ record }">
                                <a-image v-if="record.receipt_image" style="height: 50px;"
                                    :src="`/storage/${record.receipt_image}`"
                                    class="rounded-0 " />
                                <!-- <span v-else class="text-xs text-gray-400" style="height: 50px; "></span> -->

                                <a-empty v-else :image="simpleImage"  style="height: 20px; " />

                            </template>
                        </a-table-column>

                        <a-table-column title="Verification" align="center" width="180px">
                            <template #default="{ record }">

                                <CanPermission :can="['edit_studentpayments']">

                                <a-select v-if="can('edit_studentpayments')"
                                    v-model:value="record.verify_status" size="small" style="width: 100%"
                                    :class="getStatusColor(record.verify_status)"
                                    @change="updateVerifyStatus(record.id, record.verify_status)">
                                    <a-select-option value="pending">⏳ Pending</a-select-option>
                                    <a-select-option value="verified">✅ Verified</a-select-option>
                                    <a-select-option value="rejected">❌ Rejected</a-select-option>
                                </a-select>

                               

                                </CanPermission>
                                <a-tag
                                    :color="record.verify_status === 'verified' ? 'success' : (record.verify_status === 'rejected' ? 'error' : 'warning')">
                                    {{ record.verify_status.toUpperCase() }}
                                </a-tag>


                            </template>
                        </a-table-column>

                        <a-table-column width="60px" align="center">
                            <template #default="{ record }">

                                <a-popconfirm v-if="record.verify_status === 'rejected'" title="លុបការបង់ប្រាក់នេះ?" ok-type="danger"
                                    @confirm="deletePayment(record.id)">
                                    <a-button type="text" danger size="small">
                                        <DeleteOutlined />
                                    </a-button>
                                </a-popconfirm>

                            </template>
                        </a-table-column>
                    </a-table>
            </template>
        </a-table>

</template>

<script setup>
    import CanPermission from '@/Pages/Permissions/CanPermission.vue'

    // ✅ Import Icons ដែលខ្វះ
    import {
        BarsOutlined,
        DollarOutlined,
        DeleteOutlined,
        FilePdfOutlined,
        FileTextOutlined,
        CheckCircleOutlined,
        HistoryOutlined
    } from '@ant-design/icons-vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import { usePage , router } from '@inertiajs/vue3'
    import dayjs from 'dayjs' // ✅ ប្រើ dayjs សម្រាប់គណនាថ្ងៃ


    const props = defineProps(['registers'])
    const emit = defineEmits(['pay', 'refresh'])


    import { Empty } from 'ant-design-vue';
    const simpleImage = Empty.PRESENTED_IMAGE_SIMPLE;


    // Helper for formatting currency
    const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0)


    const getTotalPaid = (payments = []) => {
        return payments.reduce((sum, p) => {
            return sum + Number(p.amount_paid || 0)
        }, 0)
    }

    // ✅ Calculate remaining amount
    const getTotalAmount = (record) => {
        const tuition = Number(record.tuition_fee || 0)
        const paid = getTotalPaid(record.payments || [])
        return tuition - paid
    }


    // ✅ Function បង្ហាញកាលបរិច្ឆេទ
    const formatDate = (date) => {
        if (!date) return 'N/A'
        return dayjs(date).format('DD/MM/YYYY')
    }

    const getStatusBadge = (status) => {
        return (status === 'active' || status === 'registered') ? 'processing' : 'default'
    }


    // Permissions logic
    const page = usePage()
    const can = (permission) => page.props.auth?.can?.[permission] || true

    // Helper for select box styling based on status
    const getStatusColor = (status) => {
        if (status === 'verified') return 'text-green-600'
        if (status === 'rejected') return 'text-red-600'
        return 'text-orange-500'
    }

    const updateVerifyStatus = async (id, status) => {
        const loadingMsg = message.loading('Updating status...', 0)
        try {
            await axios.put(`/student-payments/${id}/verify`, { verify_status: status })
            setTimeout(loadingMsg, 0)
            message.success('Payment status updated successfully')
        } catch (error) {
            setTimeout(loadingMsg, 0)
            message.error('Failed to update status')
            console.error(error)
        }
    }

    const deletePayment = async (id) => {
        try {
            await axios.delete(`/student-payments/${id}`)
            message.success('Payment deleted successfully')
            emit('refresh')
        } catch (error) {
            message.error('Failed to delete payment')
        }
    }
</script>