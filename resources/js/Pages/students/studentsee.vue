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
    <AuthenticatedLayout title="Dashboard សិស្ស">
            <!-- Header section -->
            <a-row justify="space-between" align="middle" class="mb-8 animate-fade-in" :gutter="[16, 16]">
                <a-col :xs="24" :md="14">
                    <a-typography-title :level="2" class="!m-0 !font-black !text-slate-800">
                        {{ t('hello') }}, {{ studentUser.first_name }}! <SmileOutlined class="text-yellow-500" />
                    </a-typography-title>
                    <a-typography-text type="secondary" class="uppercase tracking-widest text-[11px] font-bold mt-1 block">
                        {{ t('welcome_portal_desc') }}
                    </a-typography-text>
                </a-col>
                
                <a-col :xs="24" :md="10" class="flex md:justify-end">
                    <a-space size="middle" class="flex-wrap justify-center">
                        <a-button type="primary" size="large" shape="round" @click="openRegistration('new')" 
                                   class="!h-12 !px-8 !bg-slate-900 !border-none !font-bold shadow-lg shadow-slate-200">
                            <template #icon><ReadOutlined class="text-blue-400 mr-2" /></template>
                            {{ t('new_enrollment') }}
                        </a-button>

                        <a-button type="default" size="large" shape="round" @click="openRegistration('history')"
                                   class="!h-12 !px-8 !border-slate-200 !font-bold hover:!border-blue-500">
                            <template #icon><HistoryOutlined class="text-slate-400 mr-2" /></template>
                            {{ t('academic_history') }}
                        </a-button>
                        
                        <a-button type="primary" size="large" shape="round" @click="showPaymentDrawer = true" 
                                   class="!h-12 !px-8 !bg-blue-600 !border-none !font-bold shadow-lg shadow-blue-200">
                            <template #icon><WalletOutlined class="mr-2" /></template>
                            {{ t('pay_tuition') }}
                        </a-button>
                    </a-space>
                </a-col>
            </a-row>

            <!-- Financial Dashboard Summary -->
            <div class="mb-10">
                <a-space align="center" class="mb-4">
                    <a-typography-title :level="4" class="!m-0 !font-bold !text-slate-700">{{ t('financial_report') }}</a-typography-title>
                    <a-tag color="processing" class="!rounded-full px-3">Live Overview</a-tag>
                </a-space>
                
                <DashboardStats :stats="financialStats" :lg="8" :xl="8" />
            </div>



            <!-- Dashboard Stats Grid (Secondary) -->
            <div class="mb-12">
                <DashboardStats :stats="academicStats" :lg="8" :xl="8" />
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
