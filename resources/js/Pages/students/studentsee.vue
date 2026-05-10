<script setup>
    import { ref, computed } from 'vue'
    import { useI18n } from 'vue-i18n'
    import { isDarkMode } from '@/theme/store/theme'
    import { router } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import StudentSelfRegistration from './StudentSelfRegistration.vue'
    import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
    import { 
        WalletOutlined, 
        DollarCircleOutlined, 
        CreditCardOutlined,
        HistoryOutlined,
        ReadOutlined,
        BookOutlined,
        CalendarOutlined,
        IdcardOutlined,
        SmileOutlined,
    } from '@ant-design/icons-vue'
    import Btn from '@/Pages/components/buttons/Btn.vue'

    const { t } = useI18n()

    const props = defineProps({
        financials: { type: Object, default: () => ({}) },
        student: { type: Object, default: () => ({}) }
    })

    const studentUser = props.student?.user_information || {}

    // Modal state
    const showTuitionModal = ref(false)
    const showPaymentDrawer = ref(false)
    const selectedTab = ref('new')

    const openRegistration = (tab = 'new') => {
        selectedTab.value = tab
        showTuitionModal.value = true
    }

    const formatCurrency = (val) => {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD'
        }).format(val || 0)
    }

    const financialStats = computed(() => [
        {
            title: t('wallet_balance'),
            value: formatCurrency(props.financials.wallet_balance),
            icon: WalletOutlined,
            color: '#3b82f6',
            trend: 'Live',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #111a2c 0%, #111827 100%)' : 'linear-gradient(135deg, #eff6ff 0%, #ffffff 100%)'
        },
        {
            title: t('total_paid'),
            value: formatCurrency(props.financials.total_paid),
            icon: DollarCircleOutlined,
            color: '#10b981',
            trend: props.financials.paid_percentage + '%',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #10231d 0%, #111827 100%)' : 'linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%)'
        },
        {
            title: t('total_debt'),
            value: formatCurrency(props.financials.total_debt),
            icon: CreditCardOutlined,
            color: '#ef4444',
            trend: 'Pending',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #2a1215 0%, #111827 100%)' : 'linear-gradient(135deg, #fef2f2 0%, #ffffff 100%)'
        }
    ]);

    const academicStats = computed(() => [
        {
            title: t('academic_status'),
            value: 'Bachelor',
            icon: BookOutlined,
            color: '#6366f1',
            trend: 'Degree',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #1a1b3a 0%, #111827 100%)' : 'linear-gradient(135deg, #eef2ff 0%, #ffffff 100%)'
        },
        {
            title: t('academic_year'),
            value: props.student.academic_year?.name || '2024-2025',
            icon: CalendarOutlined,
            color: '#10b981',
            trend: 'Year',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #10231d 0%, #111827 100%)' : 'linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%)'
        },
        {
            title: t('student_id_label'),
            value: props.student.code,
            icon: IdcardOutlined,
            color: '#f59e0b',
            trend: 'ID',
            bg: isDarkMode.value ? 'linear-gradient(135deg, #2b2111 0%, #111827 100%)' : 'linear-gradient(135deg, #fffbeb 0%, #ffffff 100%)'
        }
    ]);
</script>

<template>
    <AuthenticatedLayout :header-title="t('financial_portal')">
        <div class="container-fluid py-4">
            <!-- Header section -->
            <div class="row align-items-center mb-5 g-4">
                <div class="col-12 col-md-7">
                    <h1 class="fw-bold text-dark mb-1">
                        {{ t('hello') }}, {{ studentUser.first_name }}! <SmileOutlined class="text-warning" />
                    </h1>
                    <p class="text-muted text-uppercase fw-bold small tracking-wider mb-0">
                        {{ t('welcome_portal_desc') }}
                    </p>
                </div>
                
                <div class="col-12 col-md-5 d-flex justify-content-md-end">
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <Btn @click="openRegistration('new')" 
                                   gradient="purple"
                                   class="!h-full !px-4 !fw-bold !shadow-sm !rounded-full !border-none"
                                   :icon-name="ReadOutlined"
                                   :text="t('new_enrollment')"
                        />

                        <Btn @click="openRegistration('history')"
                                   class="!h-full !px-4 !fw-bold !rounded-full !bg-white !text-slate-600 !border-slate-200"
                                   :icon-name="HistoryOutlined"
                                   :text="t('academic_history')"
                        />
                        
                        <Btn @click="showPaymentDrawer = true" 
                                   gradient="primary"
                                   class="!h-full !px-4 !fw-bold !shadow-sm !rounded-full !border-none"
                                   :icon-name="WalletOutlined"
                                   :text="t('pay_tuition')"
                        />
                    </div>
                </div>
            </div>

            <!-- Financial Dashboard Summary -->
            <div class="mb-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <h4 class="fw-bold text-secondary mb-0">{{ t('financial_report') }}</h4>
                    <a-tag color="processing" class="rounded-pill px-3">Live Overview</a-tag>
                </div>
                
                <DashboardStats :stats="financialStats" :lg="8" :xl="8" />
            </div>

            <!-- Dashboard Stats Grid (Secondary) -->
            <div class="mb-5">
                <DashboardStats :stats="academicStats" :lg="8" :xl="8" />
            </div>
        </div>

            <!-- Modals & Drawers -->
            <a-modal v-model:open="showTuitionModal" width="900px" :footer="null" destroy-on-close :closable="true">
                <template #title>
                        <a-typography-text strong>{{ t('register_study') }}</a-typography-text>
                </template>
                <StudentSelfRegistration 
                    :student-id="student.id" 
                    :scholarships="student.scholarships" 
                    :initial-tab="selectedTab"
                    :wallet-balance="financials.wallet_balance"
                    @success="showTuitionModal = false" 
                />
            </a-modal>


            <a-drawer v-model:open="showPaymentDrawer" width="min(100vw, 550px)" destroy-on-close>
                <template #title>
                        <a-typography-text strong>{{ t('pay_tuition') }}</a-typography-text>
                </template>
                <div class="p-2">
                        <a-typography-title :level="5">{{ t('select_course_to_pay') }}</a-typography-title>
                        <a-typography-text>
                            {{ t('wallet_pay_hint') }}
                        </a-typography-text>
                    <StudentSelfRegistration 
                        :student-id="student.id" 
                        :scholarships="student.scholarships" 
                        :wallet-balance="financials.wallet_balance"
                        @success="showPaymentDrawer = false" 
                    />
                </div>
            </a-drawer>
    </AuthenticatedLayout>
</template>






