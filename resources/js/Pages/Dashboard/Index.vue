<script setup>
    import { computed } from 'vue'
    import {
        UserOutlined,
        UserAddOutlined,
        TeamOutlined,
        BankOutlined,
        BarChartOutlined,
        DollarCircleOutlined
    } from '@ant-design/icons-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import KpiStatsCard from '../Partials/KpiStatsCard.vue'
    import VueApexCharts from 'vue3-apexcharts'

    /* =======================
       PROPS
    ======================= */
    const props = defineProps({
        totalNewApplicants: Number,
        totalMajorDegreeLevel: Number,
        totalTeacher: Number,
        totalRoom: Number,
        totalStudentPaymentpendingThisYear: Number,

        
        totalStudentPaymentVerifiedThisYear: Number,

        

        
        chart: Object,
        topMajors: Array,

        totalStudents: Number,
        studentsByMajor: Array,
        studentsByMajorYear: Array,

        studentsByLocation: Object,
        studentsByAcademicYearGender: Object,

    })

    /* =======================
       KPI STATS
    ======================= */
    const stats = computed(() => [
        {
            title: 'សិស្សដាក់ពាក្យថ្មី',
            value: props.totalNewApplicants ?? 0,
            icon: UserAddOutlined,
            color: 'linear-gradient(135deg, #1677ff 0%, #80b3ff 100%)'
        },
        {
            title: 'សិស្សសរុប',
            value: props.totalStudents ?? 0,
            icon: TeamOutlined,
            color: 'linear-gradient(135deg, #52c41a 0%, #95de64 100%)'
        },

        {
            title: 'totalTeacher',
            value: props.totalTeacher ?? 0,
            icon: TeamOutlined,
            color: 'linear-gradient(135deg, #F75353 0%, #1AE3BE 100%)'
        },


        
        {
            title: 'ជំនាញ',
            value: props.totalMajorDegreeLevel ?? 0,
            icon: BarChartOutlined,
            color: 'linear-gradient(135deg, #faad14 0%, #ffd666 100%)'
        },



        {
            title: 'ចំណូល(ឆ្នាំ)',
            value: props.totalStudentPaymentVerifiedThisYear ?? 0,
            icon: DollarCircleOutlined,
            color: 'linear-gradient(135deg, #faad14 0%, #ffd666 100%)'
        },

        {
            title: 'រងចាំកាពិនិត្តកាបងប្រាក់',
            value: props.totalStudentPaymentpendingThisYear ?? 0,
            icon: DollarCircleOutlined,
            color: 'linear-gradient(135deg, #EEFA14 0%, #ffd666 100%)'
        },



        
          {
            title: 'totalRoom',
            value: props.totalRoom ?? 0,
            icon: BankOutlined,
            color: 'linear-gradient(135deg, #8B14FA 0%, #D966FF 100%)'
        }



        
        


    ])

    /* =======================
       APPLICANTS BY MONTH
    ======================= */
    const applicantsSeries = computed(() => [
        {
            name: 'Applicants',
            data: props.chart?.data ?? []
        }
    ])

    const applicantsOptions = computed(() => ({
        chart: {
            type: 'area',
            toolbar: {
                show: true,
                tools: {
                    download: true,   // ✅ allow download
                    selection: false,
                    zoom: false,
                    zoomin: false,
                    zoomout: false,
                    pan: false,
                    reset: false
                },
                
            },
            fontFamily: 'Khmer OS Battambang, sans-serif'
        },
        xaxis: {
            categories: props.chart?.categories ?? []
        },
        stroke: {
            curve: 'smooth',
            width: 3
        },
        tooltip: {
            y: {
                formatter: val => `${val} នាក់`
            }
        },
        noData: {
            text: 'កំពុងទាញទិន្នន័យ...'
        }
        
    }))

    /* =======================
       TOP MAJORS
    ======================= */
    const topMajorSeries = computed(() => [
        {
            name: 'Students',
            data: props.topMajors.map(i => i.total)
        }
    ])

    const topMajorOptions = computed(() => ({
        chart: {
            type: 'bar',
            toolbar: { show: false },
            fontFamily: 'Khmer OS Battambang, sans-serif'
        },
        plotOptions: {
            bar: {
                borderRadius: 6,
                distributed: true
            }
        },
        xaxis: {
            categories: props.topMajors.map(
                i => `${i.major} (${i.degree})`
            )
        },
        dataLabels: {
            enabled: true,
            formatter: val => `${val} នាក់`
        },
        tooltip: {
            y: {
                formatter: val => `${val} នាក់`
            }
        }
    }))

    /* =======================
       STUDENTS BY MAJOR + YEAR
    ======================= */
    const studentsByMajorYear_chartData = computed(() => ({
        categories: props.studentsByMajorYear.map(
            i => `${i.major} - ឆ្នាំទី ${i.year_level}`
        ),
        series: [
            {
                name: 'ចំនួនសិស្ស',
                data: props.studentsByMajorYear.map(i => i.total)
            }
        ]
    }))

    const studentsByMajorYear_chartOptions = computed(() => ({
        chart: {
            type: 'bar',
            height: 350,
            toolbar: { show: false },
            fontFamily: 'Khmer OS Battambang, sans-serif'
        },
        plotOptions: {
            bar: {
                borderRadius: 6
            }
        },
        dataLabels: {
            enabled: true,
            formatter: val => `${val} នាក់`
        },
        xaxis: {
            categories: studentsByMajorYear_chartData.value.categories,
            labels: { rotate: -45 }
        },
        yaxis: {
            title: {
                text: 'ចំនួនសិស្ស'
            }
        },
        tooltip: {
            y: {
                formatter: val => `${val} នាក់`
            }
        },
        noData: {
            text: 'មិនមានទិន្នន័យ'
        }
    }))






    /* =======================
   STUDENTS BY ACADEMIC YEAR + GENDER
======================= */
    const studentsByAcademicYearGenderSeries = computed(() => [
        {
            name: 'ប្រុស',
            data: props.studentsByAcademicYearGender.map(i => i.male)
        },
        {
            name: 'ស្រី',
            data: props.studentsByAcademicYearGender.map(i => i.female)
        }
    ])

    const studentsByAcademicYearGenderOptions = computed(() => ({
        chart: {
            type: 'bar',
            stacked: true,
            height: 350,
            toolbar: { show: false },
            fontFamily: 'Khmer OS Battambang, sans-serif'
        },
        plotOptions: {
            bar: {
                borderRadius: 4
            }
        },
        colors: ['#1677ff', '#eb2f96'],
        xaxis: {
            categories: props.studentsByAcademicYearGender.map(
                i => i.academic_year
            ),
            title: {
                text: 'ឆ្នាំសិក្សា'
            }
        },
        yaxis: {
            title: {
                text: 'ចំនួនសិស្ស'
            }
        },
        tooltip: {
            y: {
                formatter: val => `${val} នាក់`
            }
        },
        legend: {
            position: 'bottom'
        },
        noData: {
            text: 'មិនមានទិន្នន័យ'
        }
    }))

</script>

<template>
    <AuthenticatedLayout>
        <!-- KPI -->
        <a-row :gutter="[24, 24]" class="mb-6">
            <KpiStatsCard v-for="(stat, i) in stats" :key="i" v-bind="stat" :iconBg="stat.color" />
        </a-row>

        <br>
        <!-- Applicants by Month -->
        <a-row :gutter="[24, 24]">
            <a-col :xs="24" :lg="12">
                <a-card >
                <VueApexCharts :options="applicantsOptions" :series="applicantsSeries" />
                </a-card>
            </a-col>

            <a-col :xs="24" :lg="12">
                <VueApexCharts :options="topMajorOptions" :series="topMajorSeries" />
            </a-col>

            <a-card title="សិស្សតាមឆ្នាំសិក្សា (ប្រុស / ស្រី)" class="mt-6">
                <VueApexCharts type="bar" :options="studentsByAcademicYearGenderOptions"
                    :series="studentsByAcademicYearGenderSeries" />
            </a-card>

        </a-row>

        <!-- Students by Major + Year -->
        <a-card title="សិស្សតាមជំនាញ និងឆ្នាំសិក្សា" class="mt-6">
            <VueApexCharts type="bar" :options="studentsByMajorYear_chartOptions"
                :series="studentsByMajorYear_chartData.series" />
        </a-card>

        <!-- Debug (optional) -->
        <!-- <pre>{{ studentsByLocation }}</pre> -->
    </AuthenticatedLayout>
</template>
