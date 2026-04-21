<script setup>
    import { ref } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import StudentSelfRegistration from './StudentSelfRegistration.vue'
    import { 
        WalletOutlined, 
        DollarCircleOutlined, 
        CreditCardOutlined,
        ArrowUpOutlined,
        HistoryOutlined,
        ReadOutlined,
        BookOutlined,
        CalendarOutlined,
        IdcardOutlined,
        SmileOutlined,
        ThunderboltOutlined,
        RiseOutlined
    } from '@ant-design/icons-vue'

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
</script>

<template>
    <AuthenticatedLayout title="Dashboard សិស្ស">
            <!-- Header section -->
            <a-row justify="space-between" align="middle" class="mb-8 animate-fade-in" :gutter="[16, 16]">
                <a-col :xs="24" :md="14">
                    <a-typography-title :level="2" class="!m-0 !font-black !text-slate-800">
                        សួស្តី, {{ studentUser.first_name }}! <SmileOutlined class="text-yellow-500" />
                    </a-typography-title>
                    <a-typography-text type="secondary" class="uppercase tracking-widest text-[11px] font-bold mt-1 block">
                        ស្វាគមន៍មកកាន់ប្រព័ន្ធគ្រប់គ្រងការសិក្សា
                    </a-typography-text>
                </a-col>
                
                <a-col :xs="24" :md="10" class="flex md:justify-end">
                    <a-space size="middle" class="flex-wrap justify-center">
                        <a-button type="primary" size="large" shape="round" @click="openRegistration('new')" 
                                   class="!h-12 !px-8 !bg-slate-900 !border-none !font-bold shadow-lg shadow-slate-200">
                            <template #icon><ReadOutlined class="text-blue-400 mr-2" /></template>
                            ចុះឈ្មោះសិក្សាថ្មី
                        </a-button>

                        <a-button type="default" size="large" shape="round" @click="openRegistration('history')"
                                   class="!h-12 !px-8 !border-slate-200 !font-bold hover:!border-blue-500">
                            <template #icon><HistoryOutlined class="text-slate-400 mr-2" /></template>
                            ប្រវត្តិសិក្សា
                        </a-button>
                        
                        <a-button type="primary" size="large" shape="round" @click="showPaymentDrawer = true" 
                                   class="!h-12 !px-8 !bg-blue-600 !border-none !font-bold shadow-lg shadow-blue-200">
                            <template #icon><WalletOutlined class="mr-2" /></template>
                            បង់ប្រាក់សិក្សា
                        </a-button>
                    </a-space>
                </a-col>
            </a-row>

            <!-- Financial Dashboard Summary -->
            <div class="mb-10">
                <a-space align="center" class="mb-4">
                    <a-typography-title :level="4" class="!m-0 !font-bold !text-slate-700">របាយការណ៍ហិរញ្ញវត្ថុ</a-typography-title>
                    <a-tag color="processing" class="!rounded-full px-3">Live Overview</a-tag>
                </a-space>
                
                <a-row :gutter="[20, 20]">
                    <!-- Wallet Balance -->
                    <a-col :xs="24" :md="8">
                        <a-card :bordered="true" class="financial-card wallet !rounded-[28px]">
                            <a-statistic
                                :value="financials.wallet_balance"
                                :precision="2"
                                prefix="$"
                                :value-style="{ color: '#1e293b', fontWeight: 900 }"
                                class="custom-stat"
                            >
                                <template #title>
                                    <a-typography-text type="secondary" strong class="text-[11px] uppercase block mb-1">សមតុល្យក្នុងកាបូប</a-typography-text>
                                </template>
                                <template #suffix>
                                    <div class="icon-box-stat bg-blue-100 text-blue-600">
                                        <WalletOutlined />
                                    </div>
                                </template>
                            </a-statistic>
                            <a-space class="mt-4" align="center" :size="4">
                                <ArrowUpOutlined class="text-green-600" />
                                <a-typography-text type="success" strong class="text-[11px]">Available for fast payment</a-typography-text>
                            </a-space>
                        </a-card>
                    </a-col>

                    <!-- Total Paid -->
                    <a-col :xs="24" :md="8">
                        <a-card :bordered="true" class="financial-card paid !rounded-[28px] cursor-pointer hover:scale-[1.02] transition-transform" @click="openRegistration('history')">
                            <a-statistic
                                :value="financials.total_paid"
                                :precision="2"
                                prefix="$"
                                :value-style="{ color: '#1e293b', fontWeight: 900 }"
                                class="custom-stat"
                            >
                                <template #title>
                                    <div class="flex justify-between items-center w-full">
                                        <a-typography-text type="secondary" strong class="text-[11px] uppercase block mb-1">លុយបានបង់សរុប</a-typography-text>
                                        <a-typography-text class="text-[10px] text-blue-500 font-bold">ចុចមើលលម្អិត</a-typography-text>
                                    </div>
                                </template>
                                <template #suffix>
                                    <div class="icon-box-stat bg-green-100 text-green-600">
                                        <DollarCircleOutlined />
                                    </div>
                                </template>
                            </a-statistic>
                            <div class="mt-4 w-full">
                                <a-progress :percent="financials.paid_percentage" :stroke-color="{ '0%': '#10b981', '100%': '#34d399' }" size="small" :show-info="false" />
                                <a-row justify="space-between" class="mt-1">
                                    <a-col><a-typography-text class="text-[10px] text-slate-400 font-bold uppercase">Progress</a-typography-text></a-col>
                                    <a-col><a-typography-text class="text-[10px] text-slate-400 font-bold">{{ financials.paid_percentage }}%</a-typography-text></a-col>
                                </a-row>
                            </div>
                        </a-card>
                    </a-col>

                    <!-- Total Debt -->
                    <a-col :xs="24" :md="8">
                        <a-card :bordered="true" class="financial-card debt !rounded-[28px] cursor-pointer hover:scale-[1.02] transition-transform" @click="openRegistration('history')">
                            <a-statistic
                                :value="financials.total_debt"
                                :precision="2"
                                prefix="$"
                                :value-style="{ color: '#ef4444', fontWeight: 900 }"
                                class="custom-stat"
                            >
                                <template #title>
                                    <div class="flex justify-between items-center w-full">
                                        <a-typography-text type="secondary" strong class="text-[11px] uppercase block mb-1">លុយជំពាក់សរុប</a-typography-text>
                                        <a-typography-text class="text-[10px] text-blue-500 font-bold">ចុចមើលលម្អិត</a-typography-text>
                                    </div>
                                </template>
                                <template #suffix>
                                    <div class="icon-box-stat bg-red-50 text-red-500">
                                        <CreditCardOutlined />
                                    </div>
                                </template>
                            </a-statistic>
                            <div class="mt-4">
                                <a-typography-text type="secondary" italic class="text-[11px]">
                                    នៃតម្លៃសិក្សាសរុប {{ formatCurrency(financials.total_fee) }}
                                </a-typography-text>
                            </div>
                        </a-card>
                    </a-col>
                </a-row>
            </div>



            <!-- Dashboard Stats Grid (Secondary) -->
            <a-row :gutter="[24, 24]" class="mb-12">
                <a-col :xs="24" :sm="8">
                    <a-card :bordered="false">
                        <a-space size="large" align="center">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                                <BookOutlined />
                            </div>
                            <div>
                                <a-typography-text type="secondary" class="text-[10px] font-black uppercase tracking-widest block">ស្ថានភាពសិក្សា</a-typography-text>
                                <a-typography-text strong class="text-md text-slate-700">កម្រិត Bachelor</a-typography-text>
                            </div>
                        </a-space>
                    </a-card>
                </a-col>
                <a-col :xs="24" :sm="8">
                    <a-card :bordered="false">
                        <a-space size="large" align="center">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                                <CalendarOutlined />
                            </div>
                            <div>
                                <a-typography-text type="secondary" class="text-[10px] font-black uppercase tracking-widest block">ឆ្នាំសិក្សា</a-typography-text>
                                <a-typography-text strong class="text-md text-slate-700">{{ student.academic_year?.name || '២០២៤-២០២៥' }}</a-typography-text>
                            </div>
                        </a-space>
                    </a-card>
                </a-col>
                <a-col :xs="24" :sm="8">
                    <a-card :bordered="false">
                        <a-space size="large" align="center">
                            <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center text-xl">
                                <IdcardOutlined />
                            </div>
                            <div>
                                <a-typography-text type="secondary" class="text-[10px] font-black uppercase tracking-widest block">អត្តលេខសិស្ស</a-typography-text>
                                <a-typography-text strong class="text-md text-slate-700">ID: {{ student.code }}</a-typography-text>
                            </div>
                        </a-space>
                    </a-card>
                </a-col>
            </a-row>


            <!-- Modals & Drawers -->
            <a-modal v-model:open="showTuitionModal" width="900px" :footer="null" destroy-on-close :closable="true">
                <template #title>
                    <div class="flex items-center gap-2">
                        <RiseOutlined class="text-blue-500" />
                        <a-typography-text strong>ចុះឈ្មោះចូលរៀន</a-typography-text>
                    </div>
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
                    <div class="flex items-center gap-2">
                        <ThunderboltOutlined class="text-yellow-500" />
                        <a-typography-text strong>បង់ប្រាក់សិក្សា</a-typography-text>
                    </div>
                </template>
                <div class="p-2">
                    <div class="mb-6 bg-blue-50/50 p-6 rounded-3xl border border-blue-100 shadow-sm shadow-blue-50/50">
                        <a-typography-title :level="5" class="!text-blue-800 !m-0 !mb-1">ជ្រើសរើសវគ្គសិក្សាដើម្បីបង់ប្រាក់</a-typography-title>
                        <a-typography-text class="text-blue-600 text-[11px] uppercase font-black opacity-70">
                            អ្នកអាចប្រើ Wallet ដើម្បីបង់ប្រាក់បានយ៉ាងឆាប់រហ័ស
                        </a-typography-text>
                    </div>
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
