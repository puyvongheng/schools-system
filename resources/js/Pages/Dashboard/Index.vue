<script setup>
    import { computed } from 'vue'
    import {
        UserAddOutlined,
        TeamOutlined,
        BankOutlined,
        BarChartOutlined,
        DollarCircleOutlined
    } from '@ant-design/icons-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import KpiStatsCard from '../Partials/KpiStatsCard.vue'
    import RecentPayments from './components/RecentPayments.vue'
    import RecentStudentsApplicant from './components/RecentStudentsApplicant.vue'

    // Props
    const props = defineProps({
        recentPayments: {
            type: Object,
            default: () => []
        },
        recentApplicants: {
            type: Array,
            default: () => []
        },
        total: {
            type: Object,
            // កំណត់ Default ដើម្បីកុំឱ្យ Error ពេលទិន្នន័យមកមិនទាន់ដល់
            default: () => ({
                totalNewApplicants: 0,
                totalStudents: 0,
                totalTeacher: 0,
                totalMajorDegreeLevel: 0,
                totalStudentPaymentVerifiedThisYear: 0,
                totalStudentPaymentpendingThisYear: 0,
                totalRoom: 0
            })
        }
    })


    const myCustomRocketIcon = `
<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M12 2.5L2 12H5V22H19V12H22L12 2.5Z" fill="white"/>
</svg>
`;


    // KPI Stats
    const stats = computed(() => [
        {
            title: 'សិស្សដាក់ពាក្យថ្មី',
            value: props.total.totalNewApplicants,
            icon: UserAddOutlined,
            color: 'linear-gradient(135deg, #1677ff 0%, #80b3ff 100%)'
        },
        {
            title: 'សិស្សសរុប',
            value: props.total.totalStudents,
            // icon: TeamOutlined,
            customSvg: myCustomRocketIcon, // <--- USE CUSTOM SVG HERE
            color: 'linear-gradient(135deg, #52c41a 0%, #95de64 100%)'
        },
        {
            title: 'គ្រូបង្រៀន', // កែឈ្មោះឱ្យស្អាត (totalTeacher -> គ្រូបង្រៀន)
            value: props.total.totalTeacher,
            icon: TeamOutlined,
            color: 'linear-gradient(135deg, #F75353 0%, #1AE3BE 100%)'
        },
        {
            title: 'ជំនាញ',
            value: props.total.totalMajorDegreeLevel,
            icon: BarChartOutlined,
            color: 'linear-gradient(135deg, #faad14 0%, #ffd666 100%)'
        },
        {
            title: 'ចំណូល(ឆ្នាំ)',
            value: '$' + Number(props.total.totalStudentPaymentVerifiedThisYear).toLocaleString(), // Format លុយ
            icon: DollarCircleOutlined,
            color: 'linear-gradient(135deg, #faad14 0%, #ffd666 100%)'
        },
        {
            title: 'រង់ចាំពិនិត្យ', // កែអក្ខរាវិរុទ្ធ (រងចាំកាពិនិត្ត -> រង់ចាំពិនិត្យ)
            value: props.total.totalStudentPaymentpendingThisYear,
            icon: DollarCircleOutlined,
            color: 'linear-gradient(135deg, #EEFA14 0%, #ffd666 100%)'
        },
        {
            title: 'បន្ទប់សិក្សា', // totalRoom -> បន្ទប់សិក្សា
            value: props.total.totalRoom,
            icon: BankOutlined,
            color: 'linear-gradient(135deg, #8B14FA 0%, #D966FF 100%)'
        }
    ])
</script>

<template>
    <AuthenticatedLayout>

        <a-row :gutter="[24, 24]" class="mb-6">
           <KpiStatsCard v-for="(stat, i) in stats" v-bind="stat" :iconBg="stat.color" />
       </a-row>
        <br>

        <a-row :gutter="[24, 24]">

            <a-col :xs="24" :lg="12">
               <RecentStudentsApplicant :applicants="recentApplicants" />
            </a-col>

            <a-col :xs="24" :lg="12">
               <RecentPayments :payments="recentPayments" />
            </a-col>

        </a-row>

    </AuthenticatedLayout>
</template>