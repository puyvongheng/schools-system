<template>
    <AuthenticatedLayout :header-title="t('major_curriculum')">
        <div class="curriculum-page">
            <!-- Dynamic Background Elements -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>
            
            <div class="curriculum-container">
                
                <!-- Sidebar: Major Selection -->
                <aside class="major-sidebar">
                    <div class="sidebar-sticky">
                        <header class="sidebar-header" data-aos="fade-right">
                            <div class="header-flex">
                                <div class="title-group">
                                    <h1 class="font-moul sidebar-title">{{ t('curriculum') }}</h1>
                                    <div class="subtitle-badge">
                                        <span class="dot blue"></span>
                                        <span class="sidebar-subtitle">{{ t('manage_major_subjects') }}</span>
                                    </div>
                                </div>
                                <a-tooltip :title="t('add_new_subject')" v-if="hasPermission('academic.structures.create')">
                                    <a-button type="primary" class="add-btn-main" @click="showSubjectModal()">
                                        <template #icon><PlusOutlined /></template>
                                    </a-button>
                                </a-tooltip>
                            </div>
                        </header>

                        <!-- Search Majors -->
                        <div class="search-box" data-aos="fade-right" data-aos-delay="100">
                            <a-input v-model:value="searchQuery" :placeholder="t('ph_search_major')" class="modern-search">
                                <template #prefix><SearchOutlined /></template>
                            </a-input>
                        </div>

                        <div class="major-list custom-scrollbar" data-aos="fade-right" data-aos-delay="200">
                            <div v-for="major in filteredMajors" :key="major.id" 
                                @click="selectMajor(major.id)"
                                :class="['major-glass-card', { 'is-active': selectedMajorId === major.id }]"
                            >
                                <div class="major-card-content">
                                    <div class="major-icon-wrapper">
                                        <div class="major-icon-box">
                                            <BookOutlined v-if="selectedMajorId !== major.id" />
                                            <CrownOutlined v-else />
                                        </div>
                                        <div class="active-pulse" v-if="selectedMajorId === major.id"></div>
                                    </div>
                                    <div class="major-info">
                                        <div class="major-name text-truncate">
                                            {{ major.name }}
                                        </div>
                                        <div class="major-dept">
                                            {{ major.department?.name || 'Academic Dept' }}
                                        </div>
                                    </div>
                                    <div class="major-arrow" v-if="selectedMajorId === major.id">
                                        <ArrowRightOutlined />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Unscheduled Section -->
                        <div v-if="unscheduledSubjects.length > 0" class="unscheduled-section" data-aos="fade-up" data-aos-delay="300">
                            <div class="section-title-box">
                                <span class="pulse-dot"></span>
                                <h3 class="font-moul section-title">{{ t('unscheduled_subjects') }} ({{ unscheduledSubjects.length }})</h3>
                            </div>
                            <div class="unscheduled-area glass-container custom-scrollbar">
                                <TransitionGroup name="list">
                                    <div v-for="sub in unscheduledSubjects" :key="sub.id" class="unscheduled-item">
                                        <div class="item-info">
                                            <span class="sub-name">{{ sub.name }}</span>
                                            <div class="sub-meta-row">
                                                <span class="sub-code">{{ sub.code }}</span>
                                                <span class="credit-pill">{{ sub.credit }} CR</span>
                                            </div>
                                        </div>
                                        <div class="item-actions">
                                             <a-dropdown :trigger="['click']" v-if="hasPermission(['academic.structures.edit', 'academic.structures.delete'])">
                                                <a-button type="text" size="small" class="action-trigger">
                                                    <template #icon><MoreOutlined /></template>
                                                </a-button>
                                                <template #overlay>
                                                    <a-menu class="modern-dropdown">
                                                        <a-menu-item key="assign" @click="showAssignModal(sub)" v-if="hasPermission('academic.structures.edit')">
                                                            <template #icon><ExportOutlined /></template> {{ t('assign_to_semester') }}
                                                        </a-menu-item>
                                                        <a-menu-item key="edit" @click="showSubjectModal(sub)" v-if="hasPermission('academic.structures.edit')">
                                                            <template #icon><EditOutlined /></template> {{ t('edit_subject') }}
                                                        </a-menu-item>
                                                        <a-menu-divider v-if="hasPermission('academic.structures.edit') && hasPermission('academic.structures.delete')" />
                                                        <a-menu-item key="delete" @click="handleDeleteSubject(sub)" v-if="hasPermission('academic.structures.delete')" danger>
                                                            <template #icon><DeleteOutlined /></template> {{ t('delete') }}
                                                        </a-menu-item>
                                                    </a-menu>
                                                </template>
                                            </a-dropdown>
                                        </div>
                                    </div>
                                </TransitionGroup>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- Main Content: Curriculum Roadmap -->
                <main class="curriculum-main">
                    <!-- Iterating through years 1 to 4 to ensure all years are visible -->
                    <div class="roadmap-content">
                        <div v-for="yearLevel in [1, 2, 3, 4]" :key="yearLevel" class="year-block" data-aos="fade-up">
                            
                            <!-- Year Header -->
                            <div class="year-header">
                                <div class="year-hex-badge">
                                    <span class="year-num">{{ yearLevel }}</span>
                                </div>
                                <div class="year-info">
                                    <h2 class="font-moul year-title">{{ t('academic_year_nth', { n: convertToKhmerNumber(yearLevel) }) }}</h2>
                                    <div class="year-stats">
                                        <span class="stat">
                                            <span class="label">{{ t('total_subjects') }}:</span> 
                                            {{ countSubjectsInYear(yearLevel) }}
                                        </span>
                                        <span class="sep">|</span>
                                        <span class="stat">
                                            <span class="label">{{ t('total_credits') }}:</span> 
                                            {{ countCreditsInYear(yearLevel) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="header-line"></div>
                            </div>

                            <a-row :gutter="[32, 40]" class="semester-row">
                                <!-- Always show 2 semesters for each year -->
                                <a-col v-for="semesterItem in semesters" :key="semesterItem.id" :xs="24" :xl="12">
                                    <div class="semester-glass-card">
                                        <div class="semester-header">
                                            <div class="semester-title-group">
                                                <div class="sem-icon-circle">
                                                    <CalendarOutlined />
                                                </div>
                                                <div class="sem-text-group">
                                                    <h3 class="font-moul semester-name">{{ semesterItem.name }}</h3>
                                                    <span class="sem-subtitle">{{ t('academic_segment') }}</span>
                                                </div>
                                            </div>
                                             <div class="header-actions">
                                                <a-tooltip :title="t('ph_add_subject_to_semester')" v-if="hasPermission('academic.structures.create')">
                                                    <a-button type="primary" size="small" shape="circle" class="quick-add-btn" @click="showQuickAddModal(yearLevel, semesterItem.id)">
                                                        <template #icon><PlusOutlined /></template>
                                                    </a-button>
                                                </a-tooltip>
                                                <div class="sem-badge">
                                                    {{ getSubjectsForSem(yearLevel, semesterItem.name).length }} {{ t('subjects').toLowerCase() }}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="subjects-list">
                                            <TransitionGroup name="staggered">
                                                <div v-for="sub in getSubjectsForSem(yearLevel, semesterItem.name)" :key="sub.id" class="subject-row-item">
                                                    <div class="subject-left">
                                                        <div class="sub-code-box">{{ sub.subject_code ? sub.subject_code.slice(0, 3) : 'SUB' }}</div>
                                                        <div class="sub-details">
                                                            <span class="sub-full-name">{{ sub.subject_name }}</span>
                                                            <div class="sub-tags">
                                                                <span class="meta-tag blue">{{ sub.credit }} {{ t('credits') }}</span>
                                                                <span class="meta-tag purple">{{ t('core') }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                     <div class="subject-right">
                                                        <a-dropdown :trigger="['click']" v-if="hasPermission(['academic.structures.edit', 'academic.structures.delete'])">
                                                            <a-button type="text" class="sub-more-btn">
                                                                <template #icon><EllipsisOutlined /></template>
                                                            </a-button>
                                                            <template #overlay>
                                                                <a-menu class="modern-dropdown">
                                                                    <a-menu-item key="edit" @click="showSubjectModal({id: sub.id, name: sub.subject_name, code: sub.subject_code, credit: sub.credit})" v-if="hasPermission('academic.structures.edit')">
                                                                        <template #icon><EditOutlined /></template> Edit
                                                                    </a-menu-item>
                                                                    <a-menu-item key="unassign" @click="handleUnassign(sub, yearLevel, semesterItem.name)" v-if="hasPermission('academic.structures.delete')" danger>
                                                                        <template #icon><MinusCircleOutlined /></template> Remove
                                                                    </a-menu-item>
                                                                </a-menu>
                                                            </template>
                                                        </a-dropdown>
                                                    </div>
                                                </div>
                                            </TransitionGroup>

                                            <!-- Empty Placeholder within Semester -->
                                            <div v-if="getSubjectsForSem(yearLevel, semesterItem.name).length === 0" class="empty-semester-placeholder">
                                                <div class="placeholder-icon"><FileAddOutlined /></div>
                                                <p>{{ t('no_subjects') }}</p>
                                            </div>
                                        </div>

                                        <div class="semester-summary">
                                            <div class="summary-line"></div>
                                            <div class="summary-flex">
                                                <span class="label">{{ t('total_credits') }}</span>
                                                <span class="value">{{ getSubjectsForSem(yearLevel, semesterItem.name).reduce((acc, s) => acc + (s.credit || 0), 0) }} CR</span>
                                            </div>
                                        </div>
                                    </div>
                                </a-col>
                            </a-row>
                        </div>
                    </div>
                </main>
            </div>
        </div>

        <!-- Subject Modals -->
        <a-modal v-model:open="subjectModal.visible" :title="subjectModal.isEdit ? t('edit_subject') : t('add_new_subject')" @ok="handleSubmitSubject" class="modern-modal">
            <a-form layout="vertical">
                <a-form-item :label="t('subject_name_label')" required>
                    <a-input v-model:value="subjectModal.form.name" :placeholder="t('ph_enter_subject_name')" class="modern-input" />
                </a-form-item>
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('code_label')">
                            <a-input v-model:value="subjectModal.form.code" placeholder="CS101" class="modern-input" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('credits_label')">
                            <a-input-number v-model:value="subjectModal.form.credit" :min="1" class="w-full modern-input-number" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <!-- Hidden or Optional Year/Semester Assignment -->
                <a-row :gutter="16" v-if="!subjectModal.isEdit">
                    <a-col :span="12">
                        <a-form-item :label="t('optional_year_level')">
                            <a-select v-model:value="subjectModal.form.year_level" :placeholder="t('ph_select_year')" allow-clear class="modern-select">
                                <a-select-option :value="1">{{ t('academic_year_nth', { n: convertToKhmerNumber(1) }) }}</a-select-option>
                                <a-select-option :value="2">{{ t('academic_year_nth', { n: convertToKhmerNumber(2) }) }}</a-select-option>
                                <a-select-option :value="3">{{ t('academic_year_nth', { n: convertToKhmerNumber(3) }) }}</a-select-option>
                                <a-select-option :value="4">{{ t('academic_year_nth', { n: convertToKhmerNumber(4) }) }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('optional_semester')">
                            <a-select v-model:value="subjectModal.form.semester_id" :placeholder="t('ph_select_semester')" allow-clear class="modern-select">
                                <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">
                                    {{ sem.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

        <!-- Assign Modal -->
        <a-modal v-model:open="assignModal.visible" :title="t('assign_to_curriculum')" @ok="handleAssignSubmit" class="modern-modal">
            <div class="assign-preview mb-6">
                <div class="sub-pill">
                    <BookOutlined />
                    <span>{{ assignModal.subject?.name }}</span>
                </div>
            </div>
            <a-form layout="vertical">
                <a-form-item :label="t('year_level_label')" required>
                    <a-select v-model:value="assignModal.form.year_level" class="modern-select">
                        <a-select-option :value="1">{{ t('academic_year_nth', { n: convertToKhmerNumber(1) }) }}</a-select-option>
                        <a-select-option :value="2">{{ t('academic_year_nth', { n: convertToKhmerNumber(2) }) }}</a-select-option>
                        <a-select-option :value="3">{{ t('academic_year_nth', { n: convertToKhmerNumber(3) }) }}</a-select-option>
                        <a-select-option :value="4">{{ t('academic_year_nth', { n: convertToKhmerNumber(4) }) }}</a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item :label="t('semester_label')" required>
                    <a-select v-model:value="assignModal.form.semester_id" class="modern-select">
                        <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">
                            {{ sem.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { Modal, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    BookOutlined, 
    CalendarOutlined,
    ArrowRightOutlined,
    CrownOutlined,
    PlusOutlined,
    MoreOutlined,
    EditOutlined,
    DeleteOutlined,
    ExportOutlined,
    EllipsisOutlined,
    MinusCircleOutlined,
    SearchOutlined,
    FileAddOutlined
} from '@ant-design/icons-vue'
import { usePermission } from '@/Pages/Permissions/usePermission'

const { hasPermission } = usePermission()
import AOS from 'aos'
import 'aos/dist/aos.css'

const props = defineProps({
    majors: Array,
    selectedMajorId: Number,
    curriculum: Object,
    unscheduledSubjects: Array,
    semesters: Array
})

const searchQuery = ref('')

const filteredMajors = computed(() => {
    if (!searchQuery.value) return props.majors
    const q = searchQuery.value.toLowerCase()
    return props.majors.filter(m => 
        m.name.toLowerCase().includes(q) || 
        m.department?.name?.toLowerCase().includes(q)
    )
})

const getSubjectsForSem = (year, semName) => {
    return props.curriculum?.[year]?.[semName] || []
}

const countSubjectsInYear = (year) => {
    const yearData = props.curriculum?.[year] || {}
    let total = 0
    Object.values(yearData).forEach(subs => total += subs.length)
    return total
}

const countCreditsInYear = (year) => {
    const yearData = props.curriculum?.[year] || {}
    let total = 0
    Object.values(yearData).forEach(subs => {
        total += subs.reduce((acc, s) => acc + (s.credit || 0), 0)
    })
    return total
}

const selectMajor = (id) => {
    router.get(route('educational.major-subjects.index'), { major_id: id }, {
        preserveScroll: true,
        replace: true
    })
}

const convertToKhmerNumber = (num) => {
    const khmerNumbers = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩']
    return num.toString().split('').map(char => khmerNumbers[parseInt(char)] || char).join('')
}

/* SUBJECT CRUD */
const subjectModal = reactive({
    visible: false,
    isEdit: false,
    form: {
        id: null,
        name: '',
        code: '',
        credit: 3,
        major_id: props.selectedMajorId,
        year_level: undefined,
        semester_id: undefined
    }
})

const showSubjectModal = (sub = null) => {
    subjectModal.isEdit = !!sub
    subjectModal.form.id = sub?.id || null
    subjectModal.form.name = sub?.name || ''
    subjectModal.form.code = sub?.code || ''
    subjectModal.form.credit = sub?.credit || 3
    subjectModal.form.major_id = props.selectedMajorId
    subjectModal.form.year_level = undefined
    subjectModal.form.semester_id = undefined
    subjectModal.visible = true
}

const showQuickAddModal = (year, semId) => {
    showSubjectModal()
    subjectModal.form.year_level = year
    subjectModal.form.semester_id = semId
}

const handleSubmitSubject = () => {
    if (!subjectModal.form.name) return message.error(t('ph_enter_subject_name'))
    
    if (subjectModal.isEdit) {
        router.put(route('educational.major-subjects.update', subjectModal.form.id), subjectModal.form, {
            onSuccess: () => {
                subjectModal.visible = false
                message.success(t('msg_updated_success'))
            }
        })
    } else {
        router.post(route('educational.major-subjects.store'), subjectModal.form, {
            onSuccess: () => {
                subjectModal.visible = false
                message.success(t('msg_added_success'))
            }
        })
    }
}

const handleDeleteSubject = (sub) => {
    Modal.confirm({
        title: t('msg_confirm_delete_subject'),
        content: `${t('subject')}: ${sub.name}`,
        okText: t('delete'),
        okType: 'danger',
        cancelText: t('cancel'),
        centered: true,
        icon: null,
        onOk() {
            router.delete(route('educational.major-subjects.destroy', sub.id))
        }
    })
}

/* ASSIGNMENT LOGIC */
const assignModal = reactive({
    visible: false,
    subject: null,
    form: {
        subject_id: null,
        semester_id: null,
        year_level: 1,
        major_id: props.selectedMajorId
    }
})

const showAssignModal = (sub) => {
    assignModal.subject = sub
    assignModal.form.subject_id = sub.id
    assignModal.form.major_id = props.selectedMajorId
    assignModal.visible = true
}

const handleAssignSubmit = () => {
    if (!assignModal.form.semester_id) return message.error(t('ph_select_semester'))
    router.post(route('educational.major-subjects.assign'), assignModal.form, {
        onSuccess: () => {
            assignModal.visible = false
            message.success(t('msg_assigned_success'))
        }
    })
}

const handleUnassign = (sub, year, sem_name) => {
    const sem = props.semesters.find(s => s.name === sem_name)
    if (!sem) return message.error('Semester reference error')

    Modal.confirm({
        title: t('msg_confirm_unassign_subject'),
        content: t('msg_unassign_subject_info'),
        centered: true,
        onOk() {
            router.post(route('educational.major-subjects.unassign'), {
                subject_id: sub.id,
                semester_id: sem.id,
                year_level: year
            })
        }
    })
}

onMounted(() => {
    AOS.init({
        duration: 800,
        once: true,
        easing: 'ease-out'
    })
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Moul&family=Outfit:wght@300;400;500;600;700&display=swap');

.curriculum-page {
    min-height: calc(100vh - 80px);
    background-color: #f8fafc;
    padding: 32px;
    position: relative;
    overflow: hidden;
    font-family: 'Kantumruy Pro', 'Outfit', sans-serif;
}

/* Background Gradients */
.glow-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(100px);
    opacity: 0.1;
    z-index: 0;
    pointer-events: none;
}
.orb-1 { width: 600px; height: 600px; background: #3b82f6; top: -100px; right: -100px; }
.orb-2 { width: 500px; height: 500px; background: #8b5cf6; bottom: 10%; left: -100px; }

.curriculum-container {
    max-width: 1600px;
    margin: 0 auto;
    display: flex;
    gap: 40px;
    position: relative;
    z-index: 1;
}

@media (max-width: 1200px) {
    .curriculum-container { flex-direction: column; }
}

/* Sidebar Styling */
.major-sidebar { width: 360px; flex-shrink: 0; }
@media (max-width: 1200px) { .major-sidebar { width: 100%; } }

.sidebar-sticky { position: sticky; top: 24px; }
.sidebar-header { margin-bottom: 24px; }
.header-flex { display: flex; justify-content: space-between; align-items: center; }

.sidebar-title { font-size: 26px; color: #1e293b; margin: 0; }
.subtitle-badge { display: flex; align-items: center; gap: 8px; margin-top: 4px; }
.sidebar-subtitle { color: #64748b; font-size: 13px; font-weight: 500; }

.add-btn-main {
    height: 48px;
    width: 48px;
    border-radius: 16px;
    font-size: 20px;
    box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);
}

.search-box { margin-bottom: 24px; }
.modern-search {
    border-radius: 16px;
    height: 48px;
    border: 1px solid #e2e8f0;
    background: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(10px);
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
}

.major-list { display: flex; flex-direction: column; gap: 14px; max-height: 42vh; overflow-y: auto; padding-right: 8px; margin-bottom: 32px; }

.major-glass-card {
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(226, 232, 240, 0.8);
    border-radius: 20px;
    padding: 18px;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.major-glass-card:hover {
    background: #fff;
    transform: translateX(8px);
    box-shadow: 0 20px 25px -5px rgba(0,0,0,0.05);
}

.major-glass-card.is-active {
    background: #fff;
    border-color: #3b82f6;
    box-shadow: 0 20px 30px -10px rgba(59, 130, 246, 0.15);
}

.major-card-content { display: flex; align-items: center; gap: 16px; }

.major-icon-wrapper { position: relative; }
.major-icon-box {
    height: 52px;
    width: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    color: #64748b;
    font-size: 20px;
    transition: all 0.3s;
}

.is-active .major-icon-box { background: #3b82f6; color: #fff; }

.active-pulse {
    position: absolute;
    top: -2px;
    right: -2px;
    width: 12px;
    height: 12px;
    background: #10b981;
    border-radius: 50%;
    border: 2px solid #fff;
    animation: pulse-green 2s infinite;
}

@keyframes pulse-green {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.major-info { flex: 1; min-width: 0; }
.major-name { font-weight: 700; font-size: 15px; color: #1e293b; }
.major-dept { font-size: 11px; color: #94a3b8; margin-top: 4px; font-weight: 600; text-transform: uppercase; }

.major-arrow { color: #3b82f6; font-size: 18px; animation: slide-right 1.5s infinite; }
@keyframes slide-right {
    0%, 100% { transform: translateX(0); opacity: 0.5; }
    50% { transform: translateX(5px); opacity: 1; }
}

/* Unscheduled Section */
.section-title-box { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.pulse-dot { height: 8px; width: 8px; border-radius: 50%; background-color: #f59e0b; animation: ping 1.5s infinite; }
@keyframes ping { 75%, 100% { transform: scale(2.5); opacity: 0; } }
.section-title { font-size: 13px; color: #d97706; margin: 0; }

.glass-container {
    background: rgba(255, 247, 237, 0.4);
    backdrop-filter: blur(5px);
    border: 1px solid rgba(254, 215, 170, 0.5);
    border-radius: 24px;
    padding: 16px;
    max-height: 40vh;
    overflow-y: auto;
}

.unscheduled-item {
    background: #fff;
    border-radius: 16px;
    padding: 14px;
    margin-bottom: 10px;
    border: 1px solid #fee2e2;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s;
}

.unscheduled-item:hover { transform: scale(1.02); border-color: #fca5a5; }

.sub-name { font-size: 12px; font-weight: 700; color: #1e293b; }
.sub-meta-row { display: flex; align-items: center; gap: 8px; margin-top: 6px; }
.sub-code { font-size: 10px; color: #f59e0b; font-family: 'Outfit'; font-weight: 600; }
.credit-pill { font-size: 9px; background: #fffbeb; color: #d97706; padding: 2px 8px; border-radius: 100px; font-weight: 700; border: 1px solid #fef3c7; }

/* Main Content Roadmap */
.curriculum-main { flex: 1; }
.roadmap-content { display: flex; flex-direction: column; gap: 60px; padding-bottom: 100px; }

.year-block { position: relative; }
.year-header { display: flex; align-items: center; gap: 20px; margin-bottom: 32px; }

.year-hex-badge {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, #3b82f6, #1e40af);
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
}
.year-num { color: #fff; font-size: 24px; font-weight: 800; font-family: 'Outfit'; }

.year-title { font-size: 22px; color: #0f172a; margin: 0; }
.year-stats { display: flex; align-items: center; gap: 12px; margin-top: 6px; font-size: 11px; color: #64748b; font-weight: 600; text-transform: uppercase; }
.year-stats .label { color: #94a3b8; }
.year-stats .sep { color: #e2e8f0; }

.header-line { flex: 1; height: 2px; background: linear-gradient(to right, #e2e8f0, transparent); margin-left: 20px; }

/* Semester Cards */
.semester-glass-card {
    background: white;
    border-radius: 32px;
    padding: 32px;
    height: 100%;
    border: 1px solid #f1f5f9;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
    transition: all 0.4s;
    display: flex;
    flex-direction: column;
}

.semester-glass-card:hover { border-color: #3b82f6; transform: translateY(-8px); box-shadow: 0 30px 60px -12px rgba(0,0,0,0.08); }

.semester-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
.semester-title-group { display: flex; align-items: center; gap: 16px; }
.sem-icon-circle { height: 44px; width: 44px; border-radius: 50%; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 18px; }
.semester-name { font-size: 16px; color: #1e293b; margin: 0; }
.sem-text-group { display: flex; flex-direction: column; }
.sem-subtitle { font-size: 10px; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }

.header-actions { display: flex; align-items: center; gap: 12px; }
.quick-add-btn { box-shadow: 0 4px 10px rgba(59, 130, 246, 0.3); }

.sem-badge { font-size: 11px; font-weight: 700; color: #3b82f6; background: #eff6ff; padding: 6px 14px; border-radius: 100px; }

.subjects-list { display: flex; flex-direction: column; gap: 14px; flex: 1; min-height: 100px; }

.empty-semester-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    padding: 20px;
    border: 2px dashed #f1f5f9;
    border-radius: 20px;
    color: #cbd5e1;
}
.placeholder-icon { font-size: 24px; margin-bottom: 8px; }
.empty-semester-placeholder p { font-size: 11px; font-weight: 700; text-transform: uppercase; margin: 0; }

.subject-row-item {
    background: #f8fafc;
    border-radius: 20px;
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border: 1px solid transparent;
    transition: all 0.3s;
}

.subject-row-item:hover { background: #fff; border-color: #e2e8f0; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.02); }

.subject-left { display: flex; align-items: center; gap: 16px; }
.sub-code-box {
    width: 44px;
    height: 44px;
    border-radius: 14px;
    background: #fff;
    border: 1px solid #f1f5f9;
    color: #cbd5e1;
    font-size: 10px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Outfit';
}

.sub-full-name { font-size: 14px; font-weight: 700; color: #334155; }
.sub-tags { display: flex; gap: 8px; margin-top: 6px; }
.meta-tag { font-size: 9px; font-weight: 800; text-transform: uppercase; padding: 2px 8px; border-radius: 6px; }
.meta-tag.blue { background: #eff6ff; color: #3b82f6; }
.meta-tag.purple { background: #f5f3ff; color: #8b5cf6; }

.sub-more-btn { color: #94a3b8; border-radius: 50%; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; }
.sub-more-btn:hover { color: #3b82f6; background: #eff6ff !important; }

/* Semester Summary */
.semester-summary { margin-top: 32px; }
.summary-line { height: 1px; background: linear-gradient(to right, transparent, #f1f5f9, transparent); margin-bottom: 20px; }
.summary-flex { display: flex; justify-content: space-between; align-items: center; padding: 0 4px; }
.summary-flex .label { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
.summary-flex .value { font-size: 18px; font-weight: 800; color: #1e40af; font-family: 'Outfit'; }

/* Modal Customization */
.modern-modal :deep(.ant-modal-content) { border-radius: 24px; overflow: hidden; padding: 24px; }
.modern-modal :deep(.ant-modal-header) { border-bottom: none; margin-bottom: 24px; }
.modern-modal :deep(.ant-modal-title) { font-size: 20px; font-weight: 700; font-family: 'Kantumruy Pro'; }
.modern-modal :deep(.ant-modal-footer) { border-top: none; padding-top: 16px; }

.modern-input { border-radius: 12px; height: 48px; border: 1.5px solid #f1f5f9; background: #f8fafc; }
.modern-input-number { border-radius: 12px; height: 48px; width: 100%; border: 1.5px solid #f1f5f9; background: #f8fafc; }
.modern-input-number :deep(.ant-input-number-input) { height: 44px; }
.modern-select :deep(.ant-select-selector) { border-radius: 12px !important; height: 48px !important; padding: 8px 16px !important; background: #f8fafc !important; border: 1.5px solid #f1f5f9 !important; }

.assign-preview { background: #eff6ff; padding: 20px; border-radius: 18px; display: flex; justify-content: center; }
.sub-pill { background: #fff; padding: 8px 24px; border-radius: 100px; color: #3b82f6; font-weight: 700; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }

/* Transitions */
.list-enter-active, .list-leave-active { transition: all 0.4s ease; }
.list-enter-from, .list-leave-to { opacity: 0; transform: translateX(20px); }

.staggered-enter-active { transition: all 0.5s ease; }
.staggered-enter-from { opacity: 0; transform: translateY(10px); }

.w-full { width: 100%; }
.font-moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
.text-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
</style>






