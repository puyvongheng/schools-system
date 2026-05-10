


<template>

    {{ enrollments }}
        <a-table :data-source="enrollments" row-key="id" :pagination="false" :scroll="{ x: 900 }" bordered
            :expand-row-by-click="true" >

      <a-table-column title="ឆ្នាំសិក្សា">
                <template #default="{ record }">
                    {{ record.curriculum?.academicYear?.name || record.academic_year?.name }}
                </template>
            </a-table-column>
            
            <a-table-column title="ជំនាញ">
                <template #default="{ record }">
                    {{ record.curriculum?.majorDegreeLevel?.major?.name }}
                </template>
            </a-table-column>

            <a-table-column title="កម្រិត">
                <template #default="{ record }">
                    {{ record.curriculum?.majorDegreeLevel?.degreeLevel?.name }}
                </template>
            </a-table-column>

            <a-table-column title="ជំនាន់" align="center">
                <template #default="{ record }">
                    <a-tag color="blue">
                        {{ record.curriculum?.generation?.name || record.curriculum?.generation?.generations }}
                    </a-tag>
                </template>
            </a-table-column>

            <a-table-column title="ឆមាស" align="center">
                <template #default="{ record }">
                    {{ record.curriculum?.semester?.name }}
                </template>
            </a-table-column>

            <a-table-column title="ឆ្នាំទី" align="center">
                <template #default="{ record }">
                    <a-tag color="cyan">{{ record.curriculum?.year_level }}</a-tag>
                </template>
            </a-table-column>

            <a-table-column title="តម្លៃសិក្សា">
                <template #default="{ record }">
                    <div class="font-bold text-slate-700">${{ record.total_fee_to_pay }}</div>
                </template>
            </a-table-column>

            <a-table-column title="សមតុល្យ">
                <template #default="{ record }">
                    <div class="font-black" :class="getTotalAmount(record) > 0 ? 'text-red-500' : 'text-emerald-500'">
                        {{ getTotalAmount(record) > 0 ? '$' + getTotalAmount(record) : 'បង់ដាច់' }}
                    </div>
                </template>
            </a-table-column>

            <a-table-column title="ស្ថានភាព" align="center">
                <template #default="{ record }">
                    <div class="flex flex-col items-center gap-1">
                        <a-tag :color="record.status === 'active' ? 'processing' : (record.status === 'registered' ? 'success' : 'default')" class="m-0 rounded-full px-3 text-[10px] font-black uppercase">
                            {{ record.status === 'registered' ? 'Enrolled' : record.status }}
                        </a-tag>
                        <CanPermission :can="['edit_student']">
                            <a-select :value="record.status" @change="val => updateEnrollmentStatus(record.id, val)" size="small" style="width: 100px; font-size: 10px;">
                                <a-select-option value="pending">⏳ Pending</a-select-option>
                                <a-select-option value="registered">📋 Enrolled</a-select-option>
                                <a-select-option value="active">🟢 Active</a-select-option>
                                <a-select-option value="graduated">🎓 Graduated</a-select-option>
                                <a-select-option value="suspended">🟡 Suspended</a-select-option>
                                <a-select-option value="dropped">🔴 Dropped</a-select-option>
                            </a-select>
                        </CanPermission>
                    </div>
                </template>
            </a-table-column>

            <a-table-column title="Action" align="center">
                <template #default="{ record }">
                    <a-space>
                        <a-tooltip title="វិក្កយបត្រ (Invoice)">
                            <a :href="`/invoice/pdf?student_enrollment_id=${record.id}`" target="_blank" @click.stop>
                                <a-button size="small">
                                    <FilePdfOutlined />
                                </a-button>
                            </a>
                        </a-tooltip>

                        <a-tooltip title="បង្កាន់ដៃចុងក្រោយ (Latest Receipt)"
                            v-if="record.payments && record.payments.length > 0">
                            <a :href="`/invoice/pdf?student_payment_id=${record.payments[0].id}`" target="_blank"
                                @click.stop>
                                <a-button size="small" type="dashed">
                                    <FileTextOutlined />
                                </a-button>
                            </a>
                        </a-tooltip>

                        <a-popconfirm title="លុបការចុះឈ្មោះចូលរៀននេះ?" @confirm="$emit('delete', record.id)" ok-type="danger">
                            <a-button size="small" type="text" danger>
                                <DeleteOutlined />
                            </a-button>
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>

            <template #expandedRowRender="{ record: enrollment }">
                    <div class="mb-4 p-4 border rounded-lg bg-gray-50">
                        <a-row :gutter="[24, 24]">
                            <!-- 🕒 Timetables Section -->
                            <a-col :xs="24" :md="12">
                                <div class="mb-3 font-bold text-blue-600 border-b pb-2">
                                    <ClockCircleOutlined /> កាលវិភាគសិក្សា (Timetables)
                                </div>
                                <a-space wrap>
                                    <a-button type="primary" ghost class="rounded-0"
                                        v-for="semester in enrollment?.curriculum?.academicYear?.semesters" :key="semester.id"
                                        :href="`/timetables/pdf?academic_years_id=${enrollment.curriculum?.academic_year_id}&generation_id=${enrollment.curriculum?.generation_id}&major_id=${enrollment.curriculum?.major_degree_level?.major_id}&semester_id=${semester.id}&shift_id=${enrollment.curriculum?.shift_id}&year_level=${enrollment.curriculum?.year_level}`"
                                        target="_blank">
                                        Timetable ឆមាស {{ semester.name }}
                                    </a-button>
                                </a-space>
                            </a-col>

                            <!-- 📝 Remarks Section -->
                            <a-col :xs="24" :md="12">
                                <div class="mb-3 font-bold text-orange-600 border-b pb-2">
                                    <EditOutlined /> សម្គាល់ (Remarks)
                                </div>
                                <div class="flex gap-2">
                                    <a-textarea v-model:value="enrollment.remarks" placeholder="Add remarks..." :rows="2" />
                                    <a-button type="primary" size="small" @click="saveRemarks(enrollment)">
                                        Save
                                    </a-button>
                                </div>
                            </a-col>
                        </a-row>
                    </div>

                    <div class="mb-4 p-5 rounded-[24px] bg-antdark text-white shadow-xl shadow-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center">
                                    <DollarOutlined style="font-size: 20px" class="text-blue-400" />
                                </div>
                                <div>
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest m-0 mb-1">តម្លៃត្រូវបង់សរុប</p>
                                    <div class="text-xl font-black">${{ formatCurrency(enrollment.total_fee_to_pay) }}</div>
                                </div>
                            </div>
                            
                            <div class="h-10 w-px bg-white/10 hidden md:block"></div>

                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center">
                                    <CheckCircleOutlined style="font-size: 20px" class="text-emerald-400" />
                                </div>
                                <div>
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest m-0 mb-1">ទឹកប្រាក់បានបង់រួច</p>
                                    <div class="text-xl font-black text-emerald-400">${{ formatCurrency(getTotalPaid(enrollment.payments)) }}</div>
                                </div>
                            </div>

                            <div class="h-10 w-px bg-white/10 hidden md:block"></div>

                            <div class="flex items-center gap-4 px-4 py-2 rounded-2xl bg-white/5 border border-white/10">
                                <div>
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest m-0 mb-1">សមតុល្យនៅសល់</p>
                                    <div class="text-xl font-black" :class="getTotalAmount(enrollment) > 0 ? 'text-orange-400' : 'text-emerald-400'">
                                        ${{ formatCurrency(getTotalAmount(enrollment)) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 flex justify-between items-center">
                        <span class="font-bold text-slate-600 flex items-center gap-2">
                             <div class="w-2 h-2 rounded-full bg-blue-500"></div>
                             ប្រវត្តិបង់ប្រាក់ (Payment History)
                        </span>
                        <a-tag v-if="!enrollment.payments?.length" color="default" class="m-0 rounded-lg text-[9px] font-black border-none uppercase">
                            No Records
                        </a-tag>
                    </div>

                    <a-table v-if="enrollment.payments?.length" :data-source="enrollment.payments" :pagination="false" size="small"
                        row-key="id" >

                        <a-table-column title="Date" width="120px">
                            <template #default="{ record }">
                                {{ new Date(record.payment_date).toLocaleDateString() }}
                            </template>
                        </a-table-column>

                    <a-table-column title="កាលបរិច្ឆេទដល់កំណត់" width="120px">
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
                                <a-empty v-else :image="simpleImage"  style="height: 20px; " />
                            </template>
                        </a-table-column>

                        <a-table-column title="Remarks">
                            <template #default="{ record }">
                                <span class="text-xs text-gray-400">{{ record.remarks }}</span>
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
    import {
        DollarOutlined,
        DeleteOutlined,
        FilePdfOutlined,
        FileTextOutlined,
        HistoryOutlined,
        ClockCircleOutlined,
        EditOutlined,
        CheckCircleOutlined
    } from '@ant-design/icons-vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import { usePage , router } from '@inertiajs/vue3'
    import dayjs from 'dayjs'

    const props = defineProps(['enrollments'])
    const emit = defineEmits(['pay', 'refresh'])

    import { Empty } from 'ant-design-vue';
    const simpleImage = Empty.PRESENTED_IMAGE_SIMPLE;

    // ✅ Save Remarks
    const saveRemarks = async (record) => {
        try {
            await router.put(`/student-enrollments/${record.id}/remarks`, {
                remarks: record.remarks
            }, {
                onSuccess: () => message.success('Remarks updated'),
                preserveScroll: true
            })
        } catch (err) {
            message.error('Failed to update remarks')
        }
    }

    // Helper for formatting currency
    const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0)

    const getTotalPaid = (payments = []) => {
        return payments.reduce((sum, p) => {
            return sum + Number(p.amount_paid || 0)
        }, 0)
    }

    // ✅ Calculate remaining amount
    const getTotalAmount = (record) => {
        const tuition = Number(record.total_fee_to_pay || 0)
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

    const updateEnrollmentStatus = async (id, status) => {
        try {
            await router.put(`/student-enrollments/${id}/status`, {
                status
            }, {
                preserveScroll: true,
                onSuccess: () => message.success('Updated status')
            })
        } catch (error) {
            message.error('Failed to update status')
        }
    }
</script>





