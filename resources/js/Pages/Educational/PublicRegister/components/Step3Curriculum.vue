<template>
    <a-col :span="24">
        <a-card :bordered="false" class="shadow-sm mb-4" :body-style="{ padding: '24px' }">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="d-block text-uppercase tracking-widest fw-black text-muted small mb-2 px-1">ឆ្នាំសិក្សា (Academic Year)</label>
                    <a-select 
                        v-model:value="filterForm.academic_year_id" 
                        class="w-100 h-100 custom-select"
                        placeholder="ជ្រើសរើសឆ្នាំសិក្សា"
                        @change="handleYearChange"
                    >
                        <a-select-option v-for="year in dropdowns.academicYears" :key="year.id" :value="year.id">
                            {{ year.name }}
                        </a-select-option>
                    </a-select>
                </div>
                <div class="col-12 col-md-5">
                    <label class="d-block text-uppercase tracking-widest fw-black text-muted small mb-2 px-1">ឆមាស (Semester)</label>
                    <a-select 
                        v-model:value="filterForm.semester_id" 
                        class="w-100 h-100 custom-select"
                        :placeholder="!filterForm.academic_year_id ? 'សូមជ្រើសរើសឆ្នាំសិក្សាជាមុន' : 'គ្រប់ឆមាស'"
                        allow-clear
                        @change="handleFilterChange"
                        :disabled="!filterForm.academic_year_id"
                    >
                        <a-select-option v-for="sem in dropdowns.semesters" :key="sem.id" :value="sem.id">
                            {{ sem.name }}
                        </a-select-option>
                    </a-select>
                </div>
                <div class="col-12 col-md-2">
                    <a-button @click="resetFilters" block class="h-100 rounded-3">
                        Reset
                    </a-button>
                </div>
            </div>
        </a-card>

        <a-card :bordered="false" class="shadow-sm">
            <a-divider style="border-color: #7cb305" dashed>ជំនាញ និងកម្រិតសិក្សា (Major & Degree)</a-divider>

            <div class="degree-tabs-container">
                <a-tabs v-model:activeKey="localSelectedDegreeId" type="card">
                    <a-tab-pane v-for="group in groupedCurriculums" :key="group.id" :tab="group.name">
                        <div class="major-grid mt-4">
                            <a-radio-group v-model:value="selectedMajorId" class="w-full">
                                <a-row :gutter="[16, 16]">
                                    <a-col v-for="major in getUniqueMajors(group.items)" :key="major.yearLevelKey" :xs="24" :md="12">
                                        <a-radio :value="major.yearLevelKey" class="major-card-wrapper">
                                            <div class="major-card" :class="{ 'active': selectedMajorId === major.yearLevelKey }">
                                                <div class="major-info">
                                                    <div class="major-label">ជំនាញ៖</div>
                                                    <div class="major-name">{{ major.name }}</div>
                                                    <div class="flex gap-2 items-center">
                                                        <a-tag color="blue">ឆ្នាំទី {{ major.year_level }}</a-tag>
                                                        <div class="academic-year-text text-[10px]">ឆ្នាំសិក្សា៖ {{ major.academic_year_name }}</div>
                                                    </div>
                                                </div>
                                                <div class="price-section">
                                                    <div class="price-label">ចាប់ពី៖</div>
                                                    <div class="final-price text-green-600 font-bold text-xl">
                                                        ${{ major.min_price.toFixed(2) }}
                                                    </div>
                                                </div>
                                            </div>
                                        </a-radio>
                                    </a-col>
                                </a-row>
                            </a-radio-group>
                        </div>
                    </a-tab-pane>
                </a-tabs>
            </div>

            <template v-if="selectedMajorId">
                <a-divider style="border-color: #7cb305" dashed>ជ្រើសរើសវេនសិក្សា (Select Shift)</a-divider>
                <div class="shift-grid mt-4">
                    <a-radio-group v-model:value="form.curriculum_id" class="w-full">
                        <a-row :gutter="[16, 16]">
                            <a-col v-for="curr in getShiftsForMajor(selectedMajorId)" :key="curr.id" :xs="12" :sm="8" :md="6">
                                <a-radio :value="curr.id" class="shift-card-wrapper">
                                    <div class="shift-card" :class="{ 'active': form.curriculum_id === curr.id }">
                                        <div class="shift-name text-blue-700">{{ curr.study_shift?.name || curr.studyShift?.name || 'វេនសិក្សាទូទៅ' }}</div>
                                        <div class="shift-time text-[10px] opacity-60 mb-2">{{ curr.study_shift?.name }}</div>
                                        
                                        <div class="flex flex-col gap-1 mt-auto">
                                            <div v-if="curr.semester" class="text-[10px] text-gray-500">
                                                <span class="font-bold">សាមាស៖</span> {{ curr.semester.name }}
                                            </div>
                                            <div v-if="curr.group" class="text-[10px] text-gray-500">
                                                <span class="font-bold">ក្រុម៖</span> {{ curr.group }}
                                            </div>
                                                <div class="mt-1 text-xs font-bold text-green-600 border-t pt-1">
                                                ${{ getPriceForCurriculum(curr).toFixed(2) }}
                                            </div>
                                        </div>
                                    </div>
                                </a-radio>
                            </a-col>
                        </a-row>
                    </a-radio-group>
                </div>
            </template>
            
        </a-card>
    </a-col>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    form: {
        type: Object,
        required: true
    },
    dropdowns: {
        type: Object,
        default: () => ({ shifts: [], curriculums: [], majors: [], academic_years: [], semesters: [] })
    },
    filters: {
        type: Object,
        default: () => ({ academic_year_id: null, semester_id: null })
    },
    selectedDegreeId: {
        type: [Number, String],
        default: null
    },
    groupedCurriculums: {
        type: Array,
        required: true
    }
})

const filterForm = reactive({
    academic_year_id: props.filters?.academic_year_id,
    semester_id: props.filters?.semester_id
})

const handleYearChange = () => {
    filterForm.semester_id = null
    handleFilterChange()
}

const handleFilterChange = () => {
    router.get(route('register.index'), filterForm, {
        preserveState: true,
        preserveScroll: true,
        only: ['dropdowns', 'filters']
    })
}

const resetFilters = () => {
    filterForm.academic_year_id = props.dropdowns.academicYears?.[0]?.id
    filterForm.semester_id = null
    handleFilterChange()
}

const emit = defineEmits(['update:selectedDegreeId'])

const localSelectedDegreeId = computed({
    get: () => props.selectedDegreeId,
    set: (val) => {
        emit('update:selectedDegreeId', val)
        selectedMajorId.value = null // Reset major when degree changes
        props.form.curriculum_id = null
    }
})

const selectedMajorId = ref(null)

const getPriceForCurriculum = (curr) => {
    const mdl = curr.major_degree_level || curr.majorDegreeLevel
    const tuitionFees = props.dropdowns?.tuitionFees || []
    
    // Look for matching fee in tuition_fees table
    const matchedFee = tuitionFees.find(tf => 
        tf.major_id === mdl?.major_id && 
        (tf.degree_level_id === (mdl?.degree_level_id || mdl?.degreeLevelId)) &&
        tf.academic_year_id === curr.academic_year_id &&
        tf.year_level === curr.year_level
    )

    const baseFee = Number(matchedFee ? matchedFee.fee_amount : (curr.price || mdl?.tuition_fee || 0))
    const discValue = Number(curr.discount_value || 0)
    
    if (curr.discount_type === 'percent') {
        return baseFee - (baseFee * discValue / 100)
    }
    return baseFee - discValue
}

const getUniqueMajors = (curriculums) => {
    const majors = {}
    curriculums.forEach(curr => {
        const mdl = curr.major_degree_level || curr.majorDegreeLevel
        const major = mdl?.major
        const yearLevel = curr.year_level || 1
        const key = `${major?.id}_${yearLevel}`
        
        if (major && !majors[key]) {
            // Calculate final price using our new helper
            const price = getPriceForCurriculum(curr)
                
            majors[key] = {
                id: major.id,
                yearLevelKey: key, // Internal key
                name: major.name,
                year_level: yearLevel,
                academic_year_name: curr.academic_year?.name || curr.academicYear?.name,
                min_price: price
            }
        }
    })
    return Object.values(majors)
}

const getShiftsForMajor = (majorKey) => {
    if (!props.dropdowns.curriculums || !majorKey) return []
    // majorKey is formatted as "majorId_yearLevel"
    const [mId, yLvl] = majorKey.split('_').map(Number)
    
    return props.dropdowns.curriculums.filter(curr => {
        const mdl = curr.major_degree_level || curr.majorDegreeLevel
        return mdl?.major_id === mId && 
               curr.year_level === yLvl &&
               (mdl?.degree_level_id === props.selectedDegreeId || mdl?.degreeLevelId === props.selectedDegreeId)
    })
}

// Watch for curriculum_id change to sync shift_id
watch(() => props.form.curriculum_id, (newId) => {
    if (newId) {
        const curr = props.dropdowns.curriculums.find(c => c.id === newId)
        if (curr) {
            props.form.shift_id = curr.shift_id || curr.shiftId
            props.form.major_degree_level_id = curr.major_degree_level_id || curr.majorDegreeLevelId
            props.form.year_level = curr.year_level || 1
        }
    }
})

</script>

<style scoped>
.custom-select :deep(.ant-select-selector) {
    height: 44px !important;
    border-radius: 10px !important;
    display: flex;
    align-items: center;
}

/* 🎨 New UX Enhancements */
.shift-grid, .major-grid {
    width: 100%;
}

:deep(.shift-card-wrapper), :deep(.major-card-wrapper) {
    display: flex;
    width: 100%;
    margin-right: 0 !important;
}

:deep(.shift-card-wrapper .ant-radio), :deep(.major-card-wrapper .ant-radio) {
    display: none;
}

:deep(.ant-radio-wrapper) {
    padding: 0;
    margin: 0;
}

.shift-card, .major-card {
    width: 100%;
    padding: 16px;
    border: 2px solid #f1f5f9;
    border-radius: 12px;
    background: white;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.shift-card:hover, .major-card:hover:not(.disabled) {
    border-color: #7cb305;
    background: #f7fee7;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(124, 179, 5, 0.1);
}

.shift-card.active, .major-card.active {
    border-color: #7cb305;
    background: #f7fee7;
    box-shadow: 0 0 0 4px rgba(124, 179, 5, 0.1);
}

.shift-name {
    font-weight: 700;
    font-size: 16px;
    color: #1e293b;
    margin-bottom: 4px;
}

.major-card {
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
}

.major-info {
    flex: 1;
}

.major-label {
    font-size: 12px;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.major-name {
    font-weight: 700;
    font-size: 18px;
    color: #0f172a;
    margin: 4px 0;
}

.academic-year-text {
    font-size: 13px;
    color: #64748b;
}

.price-section {
    text-align: right;
    min-width: 120px;
}

.price-label {
    font-size: 11px;
    color: #64748b;
}

.original-price {
    font-size: 12px;
    text-decoration: line-through;
    color: #94a3b8;
}

.discount-tag {
    margin-top: 4px;
    border-radius: 4px;
    font-weight: 600;
}

.major-card.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: #f8fafc;
}

:deep(.ant-tabs-nav-list) {
    width: 100%;
}

:deep(.ant-tabs-tab) {
    flex: 1;
    text-align: center;
    justify-content: center;
    font-weight: 600;
    border-radius: 8px 8px 0 0 !important;
}

:deep(.ant-tabs-tab-active) {
    background: #f7fee7 !important;
}
</style>






