<template>
    <AuthenticatedLayout>
            <!-- Header Section -->
            <div class="explorer-header" :style="{ background: isDarkMode ? token.colorBgContainer : '#fff' }">
                <a-page-header 
                    class="custom-header"
                    :title="currentTitle"
                    :sub-title="currentSubtitle"
                    @back="goBack"
                    :back-icon="breadcrumb.length === 0 ? null : undefined"
                >
                    <template #breadcrumb>
                        <a-breadcrumb>
                            <a-breadcrumb-item @click="goRoot" class="breadcrumb-link">
                                <HomeOutlined /> {{ t('academic_year') }}
                            </a-breadcrumb-item>
                            <a-breadcrumb-item 
                                v-for="(b, index) in breadcrumb" 
                                :key="index"
                                @click="goToBreadcrumb(index)" 
                                class="breadcrumb-link"
                            >
                                {{ b.label }}
                            </a-breadcrumb-item>
                        </a-breadcrumb>
                    </template>

                    <template #extra>
                        <a-space>
                            <a-input-search
                                v-model:value="searchText"
                                :placeholder="t('search_ph')"
                                style="width: 250px"
                                @search="handleSearch"
                            />
                            <a-button @click="fetchData">
                                <template #icon><ReloadOutlined /></template>
                            </a-button>
                        </a-space>
                    </template>
                </a-page-header>
            </div>

            <!-- Content Section -->
            <div class="explorer-content">
                <!-- Empty State -->
                <a-empty 
                    v-if="items.length === 0 && students.length === 0" 
                    :image="emptyImage" 
                    class="empty-state"
                    :description="t('msg_no_data')"
                >
                    <a-button type="primary" @click="goRoot">{{ t('go_to_home') }}</a-button>
                </a-empty>

                <!-- Folders Grid -->
                <div v-if="items.length" class="folders-section">
                    <h3 class="section-title" :style="{ color: token.colorText }">
                        <FolderOutlined /> {{ t('browse') }}
                    </h3>
                    <a-row :gutter="[16, 16]">
                        <a-col 
                            v-for="item in filteredItems" 
                            :key="item.type + item.id" 
                            :xs="12" 
                            :sm="8" 
                            :md="6" 
                            :lg="4" 
                            :xl="3"
                        >
                            <div 
                                class="folder-card" 
                                @click="open(item)"
                                :style="{ 
                                    background: isDarkMode ? token.colorBgElevated : '#fff',
                                    borderColor: token.colorBorder
                                }"
                            >
                                <div class="folder-icon">
                                    <FolderOpenFilled :style="{ color: getFolderColor(item.type) }" />
                                </div>
                                <div class="folder-label" :style="{ color: token.colorText }">
                                    {{ item.label }}
                                </div>
                                <div class="folder-badge">
                                    <a-tag :color="getTypeColor(item.type)" size="small">
                                        {{ getTypeLabel(item.type) }}
                                    </a-tag>
                                </div>
                            </div>
                        </a-col>
                    </a-row>
                </div>

                <!-- Students Table -->
                <div v-if="students.length" class="students-section">
                    <h3 class="section-title" :style="{ color: token.colorText }">
                        <TeamOutlined /> {{ t('students') }} <a-tag color="blue">{{ students.length }}</a-tag>
                    </h3>
                    

                        <a-table 
                            :dataSource="filteredStudents" 
                            :columns="columns"
                            :rowKey="record => record.id" 
                            :pagination="pagination"
                            :loading="loading"
                            size="middle"
                            bordered
                        >
                            <!-- Avatar Column -->
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'avatar'">
                                    <a-avatar :src="record.avatar" :size="48">
                                        <template #icon><UserOutlined /></template>
                                    </a-avatar>
                                </template>

                                <!-- Code -->
                                <template v-else-if="column.key === 'code'">
                                    <Link :href="`/students/${record.id}`">
                                        <a-tag color="processing">{{ record.code }}</a-tag>
                                    </Link>
                                </template>

                                <!-- Name -->
                                <template v-else-if="column.key === 'name'">
                                                                        <Link :href="`/students/${record.id}`">

                                    <strong>{{ record.name }}</strong>
                                                                        </Link>

                                </template>

                                <!-- Score -->
                                <template v-else-if="column.key === 'score'">
                                    <a-tag :color="getScoreColor(record.score)">
                                        {{ record.score ?? 'N/A' }}
                                    </a-tag>
                                </template>

                                <!-- Actions -->
                                <template v-else-if="column.key === 'actions'">
                                    <a-space>
                                        <!-- Scores Button -->
                                        <a-tooltip :title="t('view_scores')">
                                            <a-button 
                                                type="primary"
                                                size="small" 
                                                @click="viewScores(record)"
                                            >
                                                <template #icon><TrophyOutlined /></template>
                                                {{ t('scores') }}
                                            </a-button>
                                        </a-tooltip>

                                        <!-- Timetable PDF -->
                                        <a-tooltip :title="t('download_timetable')">
                                            <a-button 
                                                size="small" 
                                                :href="getTimetableUrl()"
                                                target="_blank"
                                            >
                                                <template #icon><FilePdfOutlined /></template>
                                            </a-button>
                                        </a-tooltip>

                                        <!-- More Actions Dropdown -->
                                        <a-dropdown>
                                            <template #overlay>
                                                <a-menu>
                                                    <a-menu-item key="profile" @click="viewStudent(record)">
                                                        <UserOutlined /> {{ t('view_profile') }}
                                                    </a-menu-item>
                                                    <a-menu-item key="attendance" @click="viewAttendance(record)">
                                                        <CalendarOutlined /> {{ t('attendance') }}
                                                    </a-menu-item>
                                                    <a-menu-item key="report" @click="viewReport(record)">
                                                        <FileTextOutlined /> {{ t('report_card') }}
                                                    </a-menu-item>
                                                    <a-menu-divider />
                                                    <a-menu-item key="certificate" @click="generateCertificate(record)">
                                                        <SafetyCertificateOutlined /> {{ t('certificate') }}
                                                    </a-menu-item>
                                                    <a-menu-item key="export" @click="exportStudent(record)">
                                                        <ExportOutlined /> {{ t('export_data') }}
                                                    </a-menu-item>
                                                    <a-menu-divider />
                                                    <a-menu-item key="contact" @click="contactStudent(record)">
                                                        <PhoneOutlined /> {{ t('contact_info') }}
                                                    </a-menu-item>
                                                </a-menu>
                                            </template>
                                            <a-button size="small">
                                                <MoreOutlined />
                                            </a-button>
                                        </a-dropdown>
                                    </a-space>
                                </template>
                            </template>
                        </a-table>
                </div>
            </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, Empty } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { isDarkMode } from '@/theme/store/theme'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
import {
    FolderOutlined,
    FolderOpenFilled,
    HomeOutlined,
    ReloadOutlined,
    TeamOutlined,
    UserOutlined,
    FilePdfOutlined,
    EyeOutlined,
    TrophyOutlined,
    MoreOutlined,
    CalendarOutlined,
    FileTextOutlined,
    SafetyCertificateOutlined,
    ExportOutlined,
    PhoneOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    items: { type: Array, default: () => [] },
    students: { type: Array, default: () => [] },
    breadcrumb: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
})

// State
const searchText = ref('')
const loading = ref(false)
const pagination = ref({
    pageSize: 10,
    showSizeChanger: true,
    showTotal: (total) => `${t('total')} ${total} ${t('students')}`
})

// Empty Image
const emptyImage = Empty.PRESENTED_IMAGE_SIMPLE

// Computed
const currentTitle = computed(() => {
    if (props.breadcrumb.length === 0) return t('explorer')
    return props.breadcrumb[props.breadcrumb.length - 1].label
})

const currentSubtitle = computed(() => {
    return `${props.items.length} ${t('folders')} • ${props.students.length} ${t('students')}`
})

const filteredItems = computed(() => {
    if (!searchText.value) return props.items
    return props.items.filter(item => 
        item.label.toLowerCase().includes(searchText.value.toLowerCase())
    )
})

const filteredStudents = computed(() => {
    if (!searchText.value) return props.students
    return props.students.filter(student =>
        student.name?.toLowerCase().includes(searchText.value.toLowerCase()) ||
        student.code?.toLowerCase().includes(searchText.value.toLowerCase())
    )
})

// Table Columns
const columns = [
    { title: t('avatar'), key: 'avatar', width: 80, align: 'center' },
    { title: t('student_code'), key: 'code', dataIndex: 'code', width: 150 },
    { title: t('name'), key: 'name', dataIndex: 'name' },
    { title: t('score'), key: 'score', width: 120, align: 'center' },
    { title: t('actions'), key: 'actions', width: 280, align: 'center' }
]

// Helper Functions
const getFolderColor = (type) => {
    const colors = {
        academic_year: '#1890ff',
        semester: '#52c41a',
        major: '#faad14',
        year_level: '#eb2f96',
        shift: '#722ed1',
        generation: '#13c2c2'
    }
    return colors[type] || '#8c8c8c'
}

const getTypeColor = (type) => {
    const colors = {
        academic_year: 'blue',
        semester: 'green',
        major: 'orange',
        year_level: 'magenta',
        shift: 'purple',
        generation: 'cyan'
    }
    return colors[type] || 'default'
}

const getTypeLabel = (type) => {
    return type.replace('_', ' ').toUpperCase()
}

const getScoreColor = (score) => {
    if (!score) return 'default'
    if (score >= 80) return 'success'
    if (score >= 60) return 'processing'
    if (score >= 40) return 'warning'
    return 'error'
}

const getTimetableUrl = () => {
    const params = new URLSearchParams({
        major_id: props.filters?.major || '',
        academic_years_id: props.filters?.academic_year || '',
        generation_id: props.filters?.generation_id || '',
        shift_id: props.filters?.shift || '',
        semester_id: props.filters?.semester || '',
        year_level: props.filters?.year_level || ''
    })
    return `/timetables/pdf?${params.toString()}`
}

// Navigation Functions
const goRoot = () => {
    router.visit('/students_explorer')
}

const goBack = () => {
    const keys = Object.keys(props.filters)
    if (keys.length === 0) return

    const newFilters = { ...props.filters }
    delete newFilters[keys[keys.length - 1]]

    router.visit('/students_explorer', {
        data: newFilters,
        preserveScroll: true
    })
}

const goToBreadcrumb = (index) => {
    const keys = Object.keys(props.filters).slice(0, index + 1)
    const newFilters = {}
    keys.forEach(k => { newFilters[k] = props.filters[k] })

    router.visit('/students_explorer', {
        data: newFilters,
        preserveScroll: true
    })
}

const open = (item) => {
    const newFilters = { ...props.filters }

    if (item.type === 'academic_year') {
        newFilters.academic_year = item.id
        delete newFilters.semester
        delete newFilters.major
        delete newFilters.year_level
        delete newFilters.shift
    } else if (item.type === 'semester') {
        newFilters.semester = item.id
        delete newFilters.major
        delete newFilters.year_level
        delete newFilters.shift
    } else if (item.type === 'major') {
        newFilters.major = item.id
        delete newFilters.year_level
        delete newFilters.shift
    } else if (item.type === 'year_level') {
        newFilters.year_level = item.id
        delete newFilters.shift
    } else if (item.type === 'shift') {
        newFilters.shift = item.id
    }

    router.visit('/students_explorer', {
        data: newFilters,
        preserveScroll: true
    })
}

// Actions
const handleSearch = () => {
    // Search is handled by computed properties
}

const fetchData = () => {
    router.reload()
}

const viewStudent = (student) => {
    console.log('View student:', student)
    router.visit(`/students/${student.id}`)
}

// Action Functions
const viewScores = (student) => {
    // Navigate to scores page with student context
    router.visit('/educational/scores', {
        data: {
            student_id: student.id,
            ...props.filters
        }
    })
}

const viewAttendance = (student) => {
    router.visit('/educational/attendance', {
        data: {
            student_id: student.id,
            ...props.filters
        }
    })
}

const viewReport = (student) => {
    // Generate and view report card
    window.open(`/educational/reports/${student.id}?` + new URLSearchParams({
        academic_year: props.filters?.academic_year || '',
        semester: props.filters?.semester || ''
    }), '_blank')
}

const generateCertificate = (student) => {
    // Generate certificate
    window.open(`/educational/certificates/${student.id}`, '_blank')
}

const exportStudent = (student) => {
    // Export student data as CSV/PDF
    const data = {
        id: student.id,
        code: student.code,
        name: student.name,
        score: student.score || 'N/A'
    }
    
    const csvContent = Object.entries(data).map(([key, value]) => 
        `${key},${value}`
    ).join('\n')
    
    const blob = new Blob([csvContent], { type: 'text/csv' })
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `student_${student.code}_${new Date().toISOString().split('T')[0]}.csv`
    a.click()
    window.URL.revokeObjectURL(url)
}

const contactStudent = (student) => {
    // Show contact information modal or navigate to contact page
    router.visit(`/students/${student.id}/contact`)
}

</script>

<style scoped>
.explorer-container {
    min-height: 100vh;
    padding: 24px;
}

.explorer-header {
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    margin-bottom: 24px;
}

.custom-header :deep(.ant-page-header-heading-title) {
    font-size: 24px;
    font-weight: 600;
}

.breadcrumb-link {
    cursor: pointer;
    transition: all 0.3s;
}

.breadcrumb-link:hover {
    color: #1890ff;
}

.explorer-content {
    max-width: 1400px;
    margin: 0 auto;
}

.section-title {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.folders-section {
    margin-bottom: 32px;
}

.folder-card {
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 1px solid;
    position: relative;
    overflow: hidden;
}

.folder-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.folder-card:active {
    transform: translateY(-2px);
}

.folder-icon {
    font-size: 64px;
    margin-bottom: 12px;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.folder-card:hover .folder-icon {
    transform: scale(1.1) rotate(-5deg);
}

.folder-label {
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 8px;
    word-break: break-word;
}

.folder-badge {
    position: absolute;
    top: 8px;
    right: 8px;
}

.students-section {
    margin-top: 32px;
}

.table-card {
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.empty-state {
    padding: 80px 20px;
}

@media (max-width: 768px) {
    .explorer-container {
        padding: 12px;
    }
    
    .explorer-header :deep(.ant-page-header-heading-title) {
        font-size: 18px;
    }
    
    .folder-icon {
        font-size: 48px;
    }
    
    .section-title {
        font-size: 16px;
    }
}
</style>
