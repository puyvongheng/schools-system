<template>
    <AuthenticatedLayout header-title="ការរៀបចំកម្មវិធីសិក្សា (Curriculum Management)">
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
                                    <h1 class="font-moul sidebar-title">ជំនាញសិក្សា</h1>
                                    <div class="subtitle-badge">
                                        <span class="dot blue"></span>
                                        <span class="sidebar-subtitle">ជ្រើសរើសដើម្បីរៀបចំ</span>
                                    </div>
                                </div>
                            </div>
                        </header>

                        <!-- Search Majors -->
                        <div class="search-box" data-aos="fade-right" data-aos-delay="100">
                            <a-input v-model:value="searchQuery" placeholder="ស្វែងរកជំនាញ..." class="modern-search">
                                <template #prefix><SearchOutlined /></template>
                            </a-input>
                        </div>

                        <div class="major-list custom-scrollbar" data-aos="fade-right" data-aos-delay="200">
                            <div v-for="major in filteredMajors" :key="major.id" 
                                @click="selectMajor(major.id)"
                                :class="['major-glass-card', { 'is-active': selectedMajorId === major.id }]"
                            >
                                <div class="major-card-content">
                                    <div class="major-icon-box">
                                        <ApartmentOutlined />
                                    </div>
                                    <div class="major-info">
                                        <div class="major-name text-truncate">{{ major.name }}</div>
                                        <div class="major-dept">{{ major.department?.name || 'Academic Dept' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Subjects available for this major -->
                        <div class="available-subjects-section" v-if="subjects.length > 0" data-aos="fade-up">
                            <div class="section-title-box">
                                <span class="pulse-dot"></span>
                                <h3 class="font-moul section-title">មុខវិជ្ជាក្នុងជំនាញ ({{ subjects.length }})</h3>
                            </div>
                            <div class="subjects-drag-area glass-container custom-scrollbar">
                                <div v-for="sub in subjects" :key="sub.id" class="draggable-subject">
                                    <div class="drag-info">
                                        <span class="sub-name">{{ sub.name }}</span>
                                        <span class="sub-code">{{ sub.code }} - {{ sub.credit }} CR</span>
                                    </div>
                                    <a-button type="text" size="small" class="add-sub-trigger" @click="handleOpenAddSubject(sub)">
                                        <template #icon><PlusCircleOutlined /></template>
                                    </a-button>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- Main Content: Curriculum Blocks -->
                <main class="curriculum-main">
                    <div class="main-header" data-aos="fade-down">
                        <div class="header-info">
                            <h1 class="main-title">ប្លុកកម្មវិធីសិក្សាតាមឆមាស (Curriculum Blocks)</h1>
                            <p class="main-subtitle" v-if="selectedMajor">ជំនាញ៖ {{ selectedMajor?.name }} ({{ selectedMajor?.department?.name }})</p>
                        </div>
                        <a-button type="primary" class="create-btn" @click="showCurriculumModal()">
                            <PlusOutlined /> បង្កើតប្លុកថ្មី
                        </a-button>
                    </div>

                    <!-- Filter Section -->
                    <div class="filter-section" data-aos="fade-up">
                        <div class="filter-grid">
                            <div class="filter-item">
                                <label>ឆ្នាំសិក្សា (Academic Year)</label>
                                <a-select v-model:value="filterForm.academic_year_id" placeholder="ទាំងអស់" allow-clear @change="applyFilters">
                                    <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                                </a-select>
                            </div>
                            <div class="filter-item">
                                <label>ឆ្នាំទី (Year Level)</label>
                                <a-select v-model:value="filterForm.year_level" placeholder="ទាំងអស់" allow-clear @change="applyFilters">
                                    <a-select-option :value="1">ឆ្នាំទី ១</a-select-option>
                                    <a-select-option :value="2">ឆ្នាំទី ២</a-select-option>
                                    <a-select-option :value="3">ឆ្នាំទី ៣</a-select-option>
                                    <a-select-option :value="4">ឆ្នាំទី ៤</a-select-option>
                                </a-select>
                            </div>
                            <div class="filter-item">
                                <label>ឆមាស (Semester)</label>
                                <a-select v-model:value="filterForm.semester" placeholder="ទាំងអស់" allow-clear @change="applyFilters">
                                    <a-select-option :value="1">ឆមាសទី ១</a-select-option>
                                    <a-select-option :value="2">ឆមាសទី ២</a-select-option>
                                    <a-select-option :value="3">Summer</a-select-option>
                                </a-select>
                            </div>
                            <div class="filter-item">
                                <label>វេនសិក្សា (Study Shift)</label>
                                <a-select v-model:value="filterForm.shift_id" placeholder="ទាំងអស់" allow-clear @change="applyFilters">
                                    <a-select-option v-for="shift in studyShifts" :key="shift.id" :value="shift.id">{{ shift.name_kh }}</a-select-option>
                                </a-select>
                            </div>
                        </div>
                    </div>

                    <div v-if="curriculums.length > 0" class="curriculum-grid">
                        <div class="curriculum-card" v-for="cur in curriculums" :key="cur.id" data-aos="zoom-in">
                                <div class="card-header">
                                    <div class="header-left">
                                        <div class="year-badge">ឆ្នាំទី {{ cur.year_level }}</div>
                                        <div class="sem-info">
                                            <span class="sem-label">{{ cur.semester === 3 ? 'Summer' : 'ឆមាសទី ' + cur.semester }}</span>
                                            <span class="block-name">{{ cur.name }}</span>
                                            <div class="meta-tags">
                                                <a-tag color="blue" v-if="cur.academic_year">{{ cur.academic_year.name }}</a-tag>
                                                <a-tag color="purple" v-if="cur.study_shift">{{ cur.study_shift.name_kh }}</a-tag>
                                            </div>
                                        </div>
                                    </div>

                                <div class="header-right">
                                    <a-button type="text" size="small" class="add-sub-to-block" @click="handleOpenAddSubject(null, cur)">
                                        <PlusCircleOutlined /> បន្ថែមមុខវិជ្ជា
                                    </a-button>
                                    <a-dropdown :trigger="['click']">
                                        <a-button type="text" class="more-btn"><MoreOutlined /></a-button>
                                        <template #overlay>
                                            <a-menu class="modern-dropdown">
                                                <a-menu-item key="edit" @click="showCurriculumModal(cur)">
                                                    <template #icon><EditOutlined /></template> Edit Block
                                                </a-menu-item>
                                                <a-menu-divider />
                                                <a-menu-item key="delete" danger @click="handleDeleteCurriculum(cur)">
                                                    <template #icon><DeleteOutlined /></template> Delete Block
                                                </a-menu-item>
                                            </a-menu>
                                        </template>
                                    </a-dropdown>
                                </div>
                            </div>

                            <div class="subjects-container custom-scrollbar">
                                <div v-for="sub in cur.subjects" :key="sub.id" class="cur-subject-row">
                                    <div class="sub-lead">
                                        <div class="order-num">{{ sub.pivot.order }}</div>
                                        <div class="sub-meta">
                                            <span class="name">{{ sub.name }}</span>
                                            <div class="badges">
                                                <span v-if="sub.pivot.is_required" class="badge-req">Required</span>
                                                <span v-else class="badge-opt">Optional</span>
                                                <span class="badge-cr">{{ sub.credit }} Credits</span>
                                            </div>
                                        </div>
                                    </div>
                                    <a-button type="text" size="small" class="remove-btn" @click="handleRemoveSubject(cur, sub)">
                                        <template #icon><CloseCircleOutlined /></template>
                                    </a-button>
                                </div>

                                <div v-if="cur.subjects.length === 0" class="empty-subjects">
                                    <div class="empty-icon"><FileAddOutlined /></div>
                                    <p>មិនទាន់មានមុខវិជ្ជា</p>
                                </div>
                            </div>

                            <div class="card-footer">
                                <div class="stats">
                                    <span>{{ cur.subjects.length }} Subjects</span>
                                    <span class="dot"></span>
                                    <span>{{ cur.subjects.reduce((a, b) => a + b.credit, 0) }} Total Credits</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="empty-state" data-aos="zoom-in">
                        <div class="empty-icon-box">
                            <ProjectOutlined />
                        </div>
                        <h3 class="font-moul">មិនទាន់មានប្លុកកម្មវិធីសិក្សានៅឡើយ</h3>
                        <p>សូមចុចប៊ូតុងខាងលើដើម្បីបង្កើតប្លុកសម្រាប់ឆ្នាំ និងឆមាសនីមួយៗ។</p>
                    </div>
                </main>
            </div>
        </div>

        <a-modal v-model:open="curriculumModal.visible" :title="curriculumModal.isEdit ? 'កែប្រែប្លុកកម្មវិធីសិក្សា' : 'បង្កើតប្លុកកម្មវិធីសិក្សាថ្មី'" @ok="handleCurriculumSubmit" class="modern-modal">
            <a-form layout="vertical">
                <a-form-item label="សញ្ញាបត្រ (Degree Level)" required v-if="!curriculumModal.isEdit">
                    <a-select v-model:value="curriculumModal.form.major_degree_level_id" class="modern-select">
                        <a-select-option v-for="mdl in majorDegreeLevels.filter(m => m.major_id === selectedMajorId)" :key="mdl.id" :value="mdl.id">
                            {{ mdl.degree_level?.name }} ({{ mdl.degree_level?.code }})
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ឆ្នាំសិក្សា (Academic Year)" required>
                            <a-select v-model:value="curriculumModal.form.academic_year_id" class="modern-select">
                                <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="វេនសិក្សា (Study Shift)">
                            <a-select v-model:value="curriculumModal.form.shift_id" class="modern-select" allow-clear>
                                <a-select-option v-for="shift in studyShifts" :key="shift.id" :value="shift.id">{{ shift.name_kh }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ឆ្នាំទី (Year Level)" required>
                            <a-input-number v-model:value="curriculumModal.form.year_level" :min="1" :max="4" class="w-full modern-input" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="ឆមាស (Semester)" required>
                            <a-select v-model:value="curriculumModal.form.semester" class="modern-select">
                                <a-select-option :value="1">ឆមាសទី ១</a-select-option>
                                <a-select-option :value="2">ឆមាសទី ២</a-select-option>
                                <a-select-option :value="3">Summer</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
                <a-form-item label="ឈ្មោះប្លុក (Block Name - Option)">
                    <a-input v-model:value="curriculumModal.form.name" placeholder="ឧ. Year 1 Sem 1" class="modern-input" />
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal v-model:open="addSubjectModal.visible" title="បន្ថែមមុខវិជ្ជាទៅប្លុកកម្មវិធីសិក្សា" @ok="handleAddSubjectSubmit" class="modern-modal" width="600px">
            <div class="selected-sub-preview" v-if="addSubjectModal.subject">
                <div class="preview-info">
                    <BookOutlined />
                    <span class="name">{{ addSubjectModal.subject?.name }} ({{ addSubjectModal.subject?.code }})</span>
                </div>
            </div>
            <a-form layout="vertical">
                <a-form-item label="ជ្រើសរើសមុខវិជ្ជា (Select Subject)" required v-if="!addSubjectModal.subject">
                    <a-select 
                        v-model:value="addSubjectModal.form.subject_id" 
                        show-search
                        placeholder="ស្វែងរកតាមឈ្មោះ ឬកូដមុខវិជ្ជា..."
                        option-filter-prop="label"
                        class="modern-select"
                    >
                        <a-select-option v-for="sub in subjects" :key="sub.id" :value="sub.id" :label="sub.name + ' ' + sub.code">
                            <div class="sub-option">
                                <span class="n">{{ sub.name }}</span>
                                <span class="c">({{ sub.code }})</span>
                            </div>
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="ជ្រើសរើសប្លុក (Curriculum Block)" required v-if="!addSubjectModal.blockFixed">
                    <a-select v-model:value="addSubjectModal.form.curriculum_id" class="modern-select">
                        <a-select-option v-for="cur in curriculums" :key="cur.id" :value="cur.id">
                            {{ cur.name }} (Year {{ cur.year_level }} Sem {{ cur.semester }})
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="លំដាប់សិក្សា (Order)">
                            <a-input-number v-model:value="addSubjectModal.form.order" :min="0" class="w-full modern-input-number" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="ប្រភេទមុខវិជ្ជា">
                            <a-checkbox v-model:checked="addSubjectModal.form.is_required">វិជ្ជាចាំបាច់ (Required)</a-checkbox>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { Modal, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    PlusOutlined, SearchOutlined, ApartmentOutlined, MoreOutlined, EditOutlined, 
    DeleteOutlined, PlusCircleOutlined, BookOutlined, FileAddOutlined, 
    ProjectOutlined, CloseCircleOutlined 
} from '@ant-design/icons-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

const props = defineProps({
    majors: Array,
    academicYears: Array,
    studyShifts: Array,
    majorDegreeLevels: Array,
    selectedMajorId: Number,
    curriculums: Array,
    subjects: Array,
    filters: Object
})

const majorSearch = ref('')
const selectedMajor = computed(() => props.majors.find(m => m.id === props.selectedMajorId))
const filteredMajors = computed(() => {
    if (!majorSearch.value) return props.majors
    return props.majors.filter(m => 
        m.name.toLowerCase().includes(majorSearch.value.toLowerCase()) ||
        m.department?.name.toLowerCase().includes(majorSearch.value.toLowerCase())
    )
})

const filterForm = reactive({
    academic_year_id: props.filters?.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
    year_level: props.filters?.year_level ? parseInt(props.filters.year_level) : null,
    semester: props.filters?.semester ? parseInt(props.filters.semester) : null,
    shift_id: props.filters?.shift_id ? parseInt(props.filters.shift_id) : null,
})

const applyFilters = () => {
    router.get(route('educational.curriculums.index'), {
        major_id: props.selectedMajorId,
        ...filterForm
    }, { preserveState: true })
}

const selectMajor = (id) => {
    router.get(route('educational.curriculums.index'), { 
        major_id: id,
        ...filterForm
    })
}

/* CURRICULUM BLOCK CRUD */
const curriculumModal = reactive({
    visible: false,
    isEdit: false,
    editId: null,
    form: {
        major_degree_level_id: null,
        academic_year_id: null,
        shift_id: null,
        year_level: 1,
        semester: 1,
        name: ''
    }
})

const showCurriculumModal = (cur = null) => {
    curriculumModal.isEdit = !!cur
    curriculumModal.editId = cur?.id || null
    if (cur) {
        curriculumModal.form = {
            academic_year_id: cur.academic_year_id,
            shift_id: cur.shift_id,
            year_level: cur.year_level,
            semester: cur.semester,
            name: cur.name
        }
    } else {
        curriculumModal.form = {
            major_degree_level_id: props.majorDegreeLevels.find(m => m.major_id === props.selectedMajorId)?.id || null,
            academic_year_id: props.academicYears[0]?.id || null,
            shift_id: null,
            year_level: 1,
            semester: 1,
            name: ''
        }
    }
    curriculumModal.visible = true
}

const handleCurriculumSubmit = () => {
    const data = { ...curriculumModal.form, major_id: props.selectedMajorId }
    if (curriculumModal.isEdit) {
        router.put(route('educational.curriculums.update', curriculumModal.editId), data, {
            onSuccess: () => {
                curriculumModal.visible = false
                message.success('បានកែប្រែជោគជ័យ')
            }
        })
    } else {
        router.post(route('educational.curriculums.store'), data, {
            onSuccess: () => {
                curriculumModal.visible = false
                message.success('បានបង្កើតជោគជ័យ')
            }
        })
    }
}

const handleDeleteCurriculum = (cur) => {
    Modal.confirm({
        title: 'តើអ្នកពិតជាចង់លុបប្លុកនេះមែនទេ?',
        content: `ប្លុក៖ ${cur.name}. ការលុបនេះនឹងដកមុខវិជ្ជាទាំងអស់ក្នុងប្លុកនេះចេញ។`,
        okText: 'លុប',
        okType: 'danger',
        onOk() {
            router.delete(route('educational.curriculums.destroy', cur.id))
        }
    })
}

/* SUBJECT ASSIGNMENT */
const addSubjectModal = reactive({
    visible: false,
    subject: null,
    blockFixed: false,
    form: {
        curriculum_id: null,
        subject_id: null,
        is_required: true,
        order: 0
    }
})

const handleOpenAddSubject = (sub = null, cur = null) => {
    addSubjectModal.subject = sub
    addSubjectModal.blockFixed = !!cur
    addSubjectModal.form.subject_id = sub ? sub.id : null
    addSubjectModal.form.curriculum_id = cur ? cur.id : (props.curriculums[0]?.id || null)
    addSubjectModal.form.is_required = true
    addSubjectModal.form.order = cur ? (cur.subjects.length + 1) : 1
    addSubjectModal.visible = true
}

const handleAddSubjectSubmit = () => {
    if (!addSubjectModal.form.curriculum_id) return message.error('សូមជ្រើសរើសប្លុក')
    if (!addSubjectModal.form.subject_id) return message.error('សូមជ្រើសរើសមុខវិជ្ជា')
    
    router.post(route('educational.curriculums.add-subject', addSubjectModal.form.curriculum_id), addSubjectModal.form, {
        onSuccess: () => {
            addSubjectModal.visible = false
            message.success('បានបន្ថែមមុខវិជ្ជាជោគជ័យ')
        }
    })
}

const handleRemoveSubject = (cur, sub) => {
    Modal.confirm({
        title: 'ដកមុខវិជ្ជាចេញ?',
        content: `តើអ្នកចង់ដកមុខវិជ្ជា ${sub.name} ចេញពីប្លុក ${cur.name} មែនទេ?`,
        onOk() {
            router.delete(route('educational.curriculums.remove-subject', [cur.id, sub.id]))
        }
    })
}

onMounted(() => {
    AOS.init({ duration: 800, once: true })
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
    font-family: 'Kantumruy Pro', sans-serif;
}

.glow-orb { position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.1; z-index: 0; pointer-events: none; }
.orb-1 { width: 600px; height: 600px; background: #3b82f6; top: -100px; right: -100px; }
.orb-2 { width: 500px; height: 500px; background: #8b5cf6; bottom: 10%; left: -100px; }

.curriculum-container { max-width: 1600px; margin: 0 auto; display: flex; gap: 40px; position: relative; z-index: 1; }
@media (max-width: 1200px) { .curriculum-container { flex-direction: column; } }

.major-sidebar { width: 340px; flex-shrink: 0; }
@media (max-width: 1200px) { .major-sidebar { width: 100%; } }

.sidebar-sticky { position: sticky; top: 24px; }
.sidebar-header { margin-bottom: 24px; }
.sidebar-title { font-size: 24px; color: #1e293b; margin: 0; }
.subtitle-badge { display: flex; align-items: center; gap: 8px; margin-top: 4px; }
.sidebar-subtitle { color: #64748b; font-size: 13px; font-weight: 500; }

.search-box { margin-bottom: 24px; }
.modern-search { border-radius: 12px; height: 44px; border: 1px solid #e2e8f0; background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); }

.major-list { display: flex; flex-direction: column; gap: 10px; max-height: 40vh; overflow-y: auto; margin-bottom: 32px; padding-right: 5px; }
.major-glass-card { 
    background: rgba(255, 255, 255, 0.6); backdrop-filter: blur(10px); border: 1px solid #e2e8f0; border-radius: 16px; padding: 14px; 
    cursor: pointer; transition: all 0.3s; display: flex; align-items: center; 
}
.major-glass-card:hover { transform: translateX(5px); background: #fff; border-color: #3b82f6; }
.major-glass-card.is-active { background: #fff; border-color: #3b82f6; box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.1); }
.major-icon-box { width: 40px; height: 40px; border-radius: 10px; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center; margin-right: 12px; font-size: 18px; }
.major-info { flex: 1; min-width: 0; }
.major-name { font-weight: 700; font-size: 14px; color: #1e293b; }
.major-dept { font-size: 11px; color: #94a3b8; font-weight: 600; margin-top: 2px; }

.available-subjects-section { margin-top: 24px; }
.section-title-box { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.pulse-dot { width: 8px; height: 8px; border-radius: 50%; background: #10b981; animation: pulse 2s infinite; }
.section-title { font-size: 13px; color: #10b981; margin: 0; }

.glass-container { background: rgba(255, 255, 255, 0.4); border: 1px solid #e2e8f0; border-radius: 20px; padding: 12px; max-height: 35vh; overflow-y: auto; }
.draggable-subject { 
    background: #fff; border-radius: 12px; padding: 10px 14px; margin-bottom: 8px; border: 1px solid #f1f5f9; 
    display: flex; justify-content: space-between; align-items: center; transition: all 0.2s;
}
.draggable-subject:hover { border-color: #3b82f6; transform: scale(1.02); }
.drag-info { display: flex; flex-direction: column; }
.drag-info .sub-name { font-size: 12px; font-weight: 700; color: #334155; }
.drag-info .sub-code { font-size: 10px; color: #94a3b8; font-weight: 600; margin-top: 2px; }
.add-sub-trigger { color: #3b82f6; }

/* Main Content Layout */
.curriculum-main { flex: 1; padding: 32px; overflow-y: auto; }
.main-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
.main-title { font-family: 'Moul', serif; font-size: 24px; color: #1e293b; margin: 0; }
.main-subtitle { color: #64748b; margin-top: 4px; font-weight: 500; }

.filter-section { background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(10px); padding: 20px; border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.5); margin-bottom: 24px; }
.filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
.filter-item label { display: block; font-size: 12px; font-weight: 700; color: #64748b; margin-bottom: 8px; }

.create-btn { height: 45px; border-radius: 12px; font-weight: 700; background: linear-gradient(135deg, #3b82f6, #2563eb); border: none; box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3); }

.sem-info { display: flex; flex-direction: column; gap: 4px; }
.block-name { font-size: 13px; color: #64748b; }
.meta-tags { display: flex; gap: 4px; margin-top: 4px; }

.curriculum-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 32px; }

.curriculum-card { 
    background: #fff; border-radius: 24px; border: 1px solid #f1f5f9; overflow: hidden; 
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); transition: all 0.3s; display: flex; flex-direction: column; 
}
.curriculum-card:hover { transform: translateY(-5px); border-color: #3b82f6; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.05); }

.card-header { padding: 20px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #fafafa; }
.header-left { display: flex; align-items: center; gap: 16px; }
.hex-badge { 
    width: 40px; height: 40px; background: #3b82f6; color: #fff; border-radius: 12px; 
    display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; font-family: 'Outfit';
}
.block-name { font-size: 15px; font-weight: 700; color: #1e293b; margin: 0; }
.block-tag { font-size: 11px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; }

.subjects-container { padding: 16px; flex: 1; min-height: 250px; max-height: 400px; overflow-y: auto; }
.cur-subject-row { 
    padding: 12px 16px; border-radius: 12px; background: #f8fafc; margin-bottom: 10px; 
    display: flex; justify-content: space-between; align-items: center; border: 1px solid transparent; transition: all 0.2s;
}
.cur-subject-row:hover { background: #fff; border-color: #e2e8f0; }
.sub-lead { display: flex; align-items: center; gap: 14px; flex: 1; }
.order-num { width: 28px; height: 28px; border-radius: 8px; background: #fff; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800; color: #94a3b8; }
.sub-meta { display: flex; flex-direction: column; }
.sub-meta .name { font-size: 13px; font-weight: 700; color: #334155; }
.badges { display: flex; gap: 6px; margin-top: 4px; }
.badge-req { font-size: 9px; padding: 2px 6px; border-radius: 4px; background: #fee2e2; color: #dc2626; font-weight: 800; text-transform: uppercase; }
.badge-opt { font-size: 9px; padding: 2px 6px; border-radius: 4px; background: #f0fdf4; color: #16a34a; font-weight: 800; text-transform: uppercase; }
.badge-cr { font-size: 9px; padding: 2px 6px; border-radius: 4px; background: #eff6ff; color: #3b82f6; font-weight: 800; text-transform: uppercase; }

.remove-btn { color: #fecaca; }
.remove-btn:hover { color: #ef4444; }

.empty-subjects { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 200px; color: #cbd5e1; }
.empty-icon { font-size: 32px; margin-bottom: 8px; }

.card-footer { padding: 16px 24px; border-top: 1px solid #f1f5f9; background: #fcfcfc; }
.stats { display: flex; align-items: center; gap: 10px; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; }
.stats .dot { width: 4px; height: 4px; background: #e2e8f0; border-radius: 50%; }

.empty-state { text-align: center; padding: 100px 0; background: #fff; border-radius: 32px; border: 2px dashed #e2e8f0; }
.empty-icon-box { font-size: 64px; color: #e2e8f0; margin-bottom: 24px; }

/* Modal & Input Styles */
.modern-modal :deep(.ant-modal-content) { border-radius: 20px; padding: 24px; }
.modern-input { border-radius: 10px; height: 44px; }
.modern-select :deep(.ant-select-selector) { border-radius: 10px !important; height: 44px !important; padding: 6px 12px !important; }
.modern-input-number { border-radius: 10px; height: 44px; width: 100%; }

.selected-sub-preview { background: #eff6ff; padding: 16px; border-radius: 12px; margin-bottom: 24px; display: flex; justify-content: center; }
.preview-info { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #3b82f6; }

.add-sub-to-block { color: #3b82f6; font-size: 12px; font-weight: 700; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; margin-right: 8px; padding: 4px 12px; height: 32px; display: inline-flex; align-items: center; justify-content: center; }
.add-sub-to-block:hover { background: #eff6ff; border-color: #3b82f6; }

.sub-option { display: flex; flex-direction: column; line-height: 1.2; padding: 4px 0; }
.sub-option .n { font-weight: 700; font-size: 13px; color: #1e293b; }
.sub-option .c { font-size: 11px; color: #94a3b8; }

.font-moul { font-family: 'Moul', serif; }
.w-full { width: 100%; }
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }

@keyframes pulse { 0% { transform: scale(0.9); opacity: 0.7; } 50% { transform: scale(1.1); opacity: 1; } 100% { transform: scale(0.9); opacity: 0.7; } }
</style>
