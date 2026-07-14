<script setup>
    import { ref, computed, reactive } from 'vue'
    import { router } from '@inertiajs/vue3'
    import {
        UserAddOutlined,
        TeamOutlined,
        SolutionOutlined,
        BookOutlined,
        GoldOutlined,
        BranchesOutlined,
        BankOutlined,
        ApartmentOutlined,
    } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
    import year from '@/Pages/components/dashboard/year.vue'

    import PageHeader from '@/Pages/components/PageHeader.vue'
    import { theme, message } from 'ant-design-vue'
    import { Deferred } from '@inertiajs/vue3'
    import { isDarkMode } from '@/theme/store/theme'
    import { useI18n } from 'vue-i18n'

    import axios from 'axios'
    const { useToken } = theme
    const { token } = useToken()
    const { t } = useI18n()

    // Component References
    const dashboardChartsRef = ref(null)
    const isExporting = ref(false)

    const props = defineProps({
        total: { type: Object, default: () => ({}) },
        charts: { type: Object, default: () => ({}) },
        filters: { type: Object, default: () => ({ academic_year_id: null, semester_id: null }) },
        yearSummary: { type: Array, default: () => [] },
        academicYears: { type: Array, default: () => [] },
        semesters: { type: Array, default: () => [] },
    })

    // បង្កើត Reactive state សម្រាប់ចងជាមួយ Input Form ឱ្យបានត្រឹមត្រូវ
    const filterData = reactive({
        academic_year_id: props.filters?.academic_year_id ? Number(props.filters.academic_year_id) : null,
        semester_id: props.filters?.semester_id ? Number(props.filters.semester_id) : null
    });

    // ចម្រោះយក Semester មកបង្ហាញឱ្យត្រូវតាមឆ្នាំសិក្សា
    const filteredSemesters = computed(() => {
        if (!filterData.academic_year_id) return props.semesters || [];
        return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id));
    });

    // ទាញយកឈ្មោះឆ្នាំសិក្សាដែលបានរើសសម្រាប់បង្ហាញលើ Title
    const selectedYearName = computed(() => {
        const currentYear = props.academicYears.find(y => Number(y.id) === Number(filterData.academic_year_id));
        return currentYear ? currentYear.name : new Date().getFullYear();
    });

    // KPI Stats
    const stats = computed(() => {
        if (!props.total || Object.keys(props.total).length === 0) return []

        return [
            {
                title: t('dashboard.total_user'),
                value: props.total.totalUser,
                icon: TeamOutlined,
                color: '#10b981',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
            },
            {
                title: t('dashboard.total_students'),
                value: props.total.totalStudents,
                icon: TeamOutlined,
                color: '#10b981',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
            },
            {
                title: 'គ្រូបង្រៀនសរុប',
                value: props.total.totalTeacher,
                icon: SolutionOutlined,
                color: '#8b5cf6',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #312e81 0%, #111827 100%)' : 'linear-gradient(135deg, #ede9fe 0%, #ffffff 100%)'
            },
            {
                title: 'មុខវិជ្ជាសរុប',
                value: props.total.totalSubjects,
                icon: BookOutlined,
                color: '#ec4899',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #701a75 0%, #111827 100%)' : 'linear-gradient(135deg, #fce7f3 0%, #ffffff 100%)'
            },
            {
                title: 'ជំនាញតាមកម្រិតសិក្សាសរុប',
                value: props.total.totalMajorDegreeLevels,
                icon: GoldOutlined,
                color: '#f59e0b',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #78350f 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
            },
            {
                title: 'ជំនាញសរុប',
                value: props.total.totalMajors,
                icon: BranchesOutlined,
                color: '#3b82f6',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #1e3a8a 0%, #111827 100%)' : 'linear-gradient(135deg, #dbeafe 0%, #ffffff 100%)'
            },
            {
                title: 'មហាវិទ្យាល័យសរុប',
                value: props.total.totalFaculties,
                icon: BankOutlined,
                color: '#14b8a6',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #115e59 0%, #111827 100%)' : 'linear-gradient(135deg, #ccfbf1 0%, #ffffff 100%)'
            },
            {
                title: 'ដេប៉ាតឺម៉ង់សរុប',
                value: props.total.totalDepartments,
                icon: ApartmentOutlined,
                color: '#f97316',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #7c2d12 0%, #111827 100%)' : 'linear-gradient(135deg, #ffedd5 0%, #ffffff 100%)'
            }
        ]
    })

    const exportToPdf = async () => {
        isExporting.value = true
        try {
            const chartImages = {}
            const charts = dashboardChartsRef.value

            if (charts?.monthlyChart) {
                const { imgURI } = await charts.monthlyChart.dataURI()
                chartImages.monthly = imgURI
            }
            if (charts?.majorChart) {
                const { imgURI } = await charts.majorChart.dataURI()
                chartImages.majors = imgURI
            }

            const response = await axios.post(route('dashboard.pdf'), {
                academic_year_id: filterData.academic_year_id,
                semester_id: filterData.semester_id,
                chartImages: chartImages
            }, { responseType: 'blob' })

            const url = window.URL.createObjectURL(new Blob([response.data]))
            const link = document.createElement('a')
            link.href = url
            link.setAttribute('download', `Dashboard_Report_${selectedYearName.value}.pdf`)
            document.body.appendChild(link)
            link.click()
            window.URL.revokeObjectURL(url)
            message.success('Exported successfully!')
        } catch (error) {
            console.error(error)
            message.error('Failed to export PDF')
        } finally {
            isExporting.value = false
        }
    }

    const handleYearChange = () => {
        // នៅពេលដូរឆ្នាំសិក្សា ត្រូវលុបឆមាសចាស់ចេញសិន ដើម្បីកុំឱ្យជាន់គ្នា
        filterData.semester_id = null;
        handleFilter();
    };

    const handleFilter = () => {
        const queryParams = {};

        if (filterData.academic_year_id) {
            queryParams.academic_year_id = filterData.academic_year_id;
        }
        if (filterData.semester_id) {
            queryParams.semester_id = filterData.semester_id;
        }

        // បញ្ជូនទៅកាន់ backend តាមរយៈ Inertia
        router.get(route('dashboard'), queryParams, {
            preserveState: true,
            replace: true
        });
    };
</script>

<template>
        <PageHeader>
            <template #title>
                {{ t('dashboard.title') }}
            </template>
        
            <template #extra>
                <a-select style="width: 180px;" v-model:value="filterData.academic_year_id"
                    placeholder="ជ្រើសរើសឆ្នាំសិក្សា" allowClear @change="handleYearChange">
                    <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                        {{ year.name }}
                    </a-select-option>
                </a-select>

                <a-select style="width: 140px;" v-model:value="filterData.semester_id" placeholder="ជ្រើសរើសឆមាស"
                    allowClear :disabled="!filterData.academic_year_id" @change="handleFilter">
                    <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">
                        {{ s.name }}
                    </a-select-option>
                </a-select>
            </template>
        </PageHeader>

            <!-- STATS GRID -->
            <Deferred data="total">
                <template #fallback>
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="i in 4" :key="i" :xs="24" :sm="12" :xl="6">
                            <a-skeleton active :paragraph="{ rows: 2 }" />
                        </a-col>
                    </a-row>
                </template>
                <DashboardStats v-if="stats.length > 0" :stats="stats" />
            </Deferred>

            <Deferred data="yearSummary">
            <template #fallback>
                <a-skeleton active />
            </template>



            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mt-2">
            <year v-for="item in yearSummary"
            :year="item.year"
            label="ចំនូននិស្សិត"
            :total_all=" item.total_student "
            :total="item.joined_student" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mt-2">
            <year v-for="item in yearSummary"
            :year="item.year"
                label="ចំនូនពិន្ទុក"
            :total_all=" item.total_student "
            :total="item.passed_student"
             />
            </div>

         
       
        

        </Deferred>
     

</template>

