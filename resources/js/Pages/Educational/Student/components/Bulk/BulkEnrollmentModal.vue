<template>
    <a-modal :open="open" :title="`ចុះឈ្មោះចូលរៀនជាក្រុម (Bulk Class Assignment) - ${studentIds.length} នាក់`" @ok="handleOk" @cancel="$emit('update:open', false)" :confirm-loading="submitting" width="600px">
        <div class="mb-6 p-4 bg-purple-50 rounded-xl border border-purple-100 flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-purple-600 flex items-center justify-center text-white">
                <i class="fa-solid fa-users-rectangle"></i>
            </div>
            <div>
                <h4 class="m-0 font-black text-gray-800">សិស្សដែលបានជ្រើសរើស: {{ studentIds.length }} នាក់</h4>
                <p class="m-0 text-xs text-gray-400 font-bold uppercase">សូមជ្រើសរើសថ្នាក់ដែលត្រូវបញ្ចូលពួកគេទៅសិក្សា</p>
            </div>
        </div>
        <a-form layout="vertical">
            <a-row :gutter="12">
                <a-col :span="12">
                    <a-form-item label="ឆ្នាំសិក្សា (Academic Year)">
                        <a-select v-model:value="form.academic_year_id" placeholder="ជ្រើសរើសឆ្នាំសិក្សា" allow-clear @change="onFilterChange">
                            <a-select-option v-for="ay in dropdowns.academic_years" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="12">
                    <a-form-item label="ជំនាញ / កម្រិតសញ្ញាបត្រ (Major / Degree)">
                        <a-select v-model:value="form.major_degree_level_id" placeholder="ជ្រើសរើសជំនាញ" allow-clear @change="onFilterChange" show-search option-filter-prop="label">
                            <a-select-option v-for="mdl in dropdowns.major_degree_levels" :key="mdl.id" :value="mdl.id" :label="`${mdl.major?.name} (${mdl.degree_level?.name})`">
                                {{ mdl.major?.name }} ({{ mdl.degree_level?.name }})
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
            </a-row>

            <a-row :gutter="12">
                <a-col :span="12">
                    <a-form-item label="ឆមាស (Semester)">
                        <a-select v-model:value="form.semester_id" placeholder="ជ្រើសរើសឆមាស" allow-clear @change="onFilterChange">
                            <a-select-option v-for="sem in dropdowns.semesters" :key="sem.id" :value="sem.id">ឆមាសទី {{ sem.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="12">
                    <a-form-item label="ឆ្នាំទី (Year Level)">
                        <a-select v-model:value="form.year_level" placeholder="ជ្រើសរើសឆ្នាំទី" allow-clear @change="onFilterChange">
                            <a-select-option :value="1">ឆ្នាំទី 1</a-select-option>
                            <a-select-option :value="2">ឆ្នាំទី 2</a-select-option>
                            <a-select-option :value="3">ឆ្នាំទី 3</a-select-option>
                            <a-select-option :value="4">ឆ្នាំទី 4</a-select-option>
                            <a-select-option :value="5">ឆ្នាំទី 5</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
            </a-row>

            <a-row :gutter="12">
                <a-col :span="12">
                    <a-form-item label="ជំនាន់ (Generation)">
                        <a-select v-model:value="form.generation_id" placeholder="ជ្រើសរើសជំនាន់" allow-clear @change="onFilterChange">
                            <a-select-option v-for="gen in dropdowns.generations" :key="gen.id" :value="gen.id">ជំនាន់ទី {{ gen.generations }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="12">
                    <a-form-item label="វេនសិក្សា (Study Shift)">
                        <a-select v-model:value="form.shift_id" placeholder="ជ្រើសរើសវេនសិក្សា" allow-clear @change="onFilterChange">
                            <a-select-option v-for="shift in dropdowns.shifts" :key="shift.id" :value="shift.id">{{ shift.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
            </a-row>

            <a-divider style="margin: 8px 0" />

            <!-- Available Classes dropdown -->
            <a-form-item label="ជ្រើសរើស ឆមាស/វេន/ក្រុមសិក្សា (Available Classes)" :required="!autoCreateClass">
                <a-select
                    v-if="!autoCreateClass"
                    v-model:value="form.curriculum_id"
                    placeholder="Choose a class..."
                    :loading="loadingCurriculums"
                    show-search
                    option-filter-prop="label"
                    :disabled="autoCreateClass"
                >
                    <a-select-option v-for="c in curriculums" :key="c.id" :value="c.id" :label="getCurriculumLabel(c)">
                        <div class="py-1">
                            <span class="font-black text-purple-600">Semester {{ c.semester?.name }}</span>
                            <span class="mx-2 text-gray-300">|</span>
                            <span class="font-bold text-gray-800">{{ c.shift?.name || c.study_shift?.name || c.studyShift?.name }}</span>
                            <span class="mx-2 text-gray-300">|</span>
                            <span class="text-xs text-gray-400">Class: {{ c.group?.name || c.name }}</span>
                            <div class="text-[10px] text-gray-400 uppercase mt-1">
                                {{ c.major_degree_level?.major?.name }} - {{ c.major_degree_level?.degree_level?.name }} (Gen: {{ c.generation?.generations || c.generation?.name }})
                            </div>
                        </div>
                    </a-select-option>
                </a-select>

                <!-- Auto-create toggle: shown when no classes found and filters are applied -->
                <div v-if="showAutoCreateToggle" class="mt-3 p-4 rounded-xl border-2 border-dashed transition-all duration-300"
                    :class="autoCreateClass ? 'border-orange-400 bg-orange-50' : 'border-gray-300 bg-gray-50'">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center text-white text-sm"
                                :class="autoCreateClass ? 'bg-orange-500' : 'bg-gray-400'">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                            </div>
                            <div>
                                <p class="m-0 font-bold text-sm" :class="autoCreateClass ? 'text-orange-700' : 'text-gray-600'">
                                    បង្កើតថ្នាក់សិក្សានេះដោយស្វ័យប្រវត្តិ
                                </p>
                                <p class="m-0 text-xs text-gray-400 mt-0.5">
                                    Auto-create this class with the selected filters above
                                </p>
                            </div>
                        </div>
                        <a-switch
                            v-model:checked="autoCreateClass"
                            :checked-children="'បាទ'"
                            :un-checked-children="'ទេ'"
                        />
                    </div>

                    <!-- Warning banner when toggled on -->
                    <div v-if="autoCreateClass" class="mt-3 p-3 bg-orange-100 rounded-lg border border-orange-200">
                        <p class="m-0 text-xs text-orange-700 font-semibold">
                            ⚠️ ប្រព័ន្ធនឹងបង្កើតថ្នាក់ថ្មី រួចហើយចុះឈ្មោះសិស្សចូល {{ studentIds.length }} នាក់ ទៅក្នុងថ្នាក់នោះដោយស្វ័យប្រវត្តិ។
                        </p>
                        <p class="m-0 text-xs text-orange-600 mt-1">
                            The system will create a new class then enroll the {{ studentIds.length }} selected students automatically.
                        </p>

                        <!-- Preview of what will be created -->
                        <div class="mt-2 pt-2 border-t border-orange-200 space-y-1">
                            <p v-if="form.academic_year_id" class="m-0 text-xs text-gray-600">
                                📅 <strong>ឆ្នាំសិក្សា:</strong>
                                {{ dropdowns.academic_years?.find(a => a.id === form.academic_year_id)?.name || '-' }}
                            </p>
                            <p v-if="form.major_degree_level_id" class="m-0 text-xs text-gray-600">
                                📚 <strong>ជំនាញ:</strong>
                                {{ getMajorLabel(form.major_degree_level_id) }}
                            </p>
                            <p v-if="form.semester_id" class="m-0 text-xs text-gray-600">
                                🗓️ <strong>ឆមាស:</strong> ឆមាសទី
                                {{ dropdowns.semesters?.find(s => s.id === form.semester_id)?.name || '-' }}
                            </p>
                            <p v-if="form.year_level" class="m-0 text-xs text-gray-600">
                                🎓 <strong>ឆ្នាំទី:</strong> {{ form.year_level }}
                            </p>
                            <p v-if="form.generation_id" class="m-0 text-xs text-gray-600">
                                🏷️ <strong>ជំនាន់:</strong> ជំនាន់ទី
                                {{ dropdowns.generations?.find(g => g.id === form.generation_id)?.generations || '-' }}
                            </p>
                            <p v-if="form.shift_id" class="m-0 text-xs text-gray-600">
                                ⏰ <strong>វេនសិក្សា:</strong>
                                {{ dropdowns.shifts?.find(s => s.id === form.shift_id)?.name || '-' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Empty state message when loading is done but no classes and toggle not shown -->
                <div v-if="!loadingCurriculums && curriculums.length === 0 && !showAutoCreateToggle && hasAnyFilter" class="mt-2">
                    <a-empty description="រក​មិន​ឃើញ​ថ្នាក់​សិក្សា​ — សូម​បំពេញ​ព័ត៌​មាន​ចំបាច់​ (ឆ្នាំ, ជំនាញ, ឆមាស) ដើម្បី​ប្រើ​ការ​បង្កើត​ស្វ័យ​ប្រវត្តិ" :image-size="50" />
                </div>
            </a-form-item>
        </a-form>
    </a-modal>
</template>

<script setup>
import { ref, reactive, watch, computed } from 'vue';
import axios from 'axios';
import { message } from 'ant-design-vue';

const props = defineProps({
    open: Boolean,
    studentIds: { type: Array, default: () => [] },
    dropdowns: { type: Object, default: () => ({ academic_years: [], major_degree_levels: [], semesters: [], generations: [], shifts: [] }) }
});

const emit = defineEmits(['update:open', 'success']);

const submitting = ref(false);
const loadingCurriculums = ref(false);
const curriculums = ref([]);
const autoCreateClass = ref(false);

const form = reactive({
    curriculum_id: null,
    academic_year_id: null,
    major_degree_level_id: null,
    semester_id: null,
    generation_id: null,
    shift_id: null,
    year_level: null
});

// Check if minimum required filters are filled for auto-create
const hasRequiredFiltersForAutoCreate = computed(() =>
    form.academic_year_id && form.major_degree_level_id && form.semester_id
);

// Check if any filter is applied at all
const hasAnyFilter = computed(() =>
    form.academic_year_id || form.major_degree_level_id || form.semester_id ||
    form.year_level || form.generation_id || form.shift_id
);

// Show the auto-create toggle only when:
// - not loading
// - no classes were found
// - all required minimum filters are set
const showAutoCreateToggle = computed(() =>
    !loadingCurriculums.value &&
    curriculums.value.length === 0 &&
    hasRequiredFiltersForAutoCreate.value
);

const fetchCurriculums = async () => {
    loadingCurriculums.value = true;
    autoCreateClass.value = false; // reset toggle on new fetch
    form.curriculum_id = null;
    try {
        const res = await axios.get('/educational/curriculums/json', {
            params: {
                academic_year_id: form.academic_year_id,
                major_degree_level_id: form.major_degree_level_id,
                semester_id: form.semester_id,
                generation_id: form.generation_id,
                shift_id: form.shift_id,
                year_level: form.year_level
            }
        });
        curriculums.value = res.data.curriculums;
    } catch (err) {
        message.error('មិនអាចទាញយកទិន្នន័យថ្នាក់សិក្សាបានទេ ❌');
        console.error(err);
    } finally {
        loadingCurriculums.value = false;
    }
};

const onFilterChange = () => {
    fetchCurriculums();
};

const getCurriculumLabel = (c) => `Semester ${c.semester?.name} - ${c.shift?.name || c.study_shift?.name || c.studyShift?.name || ''} (${c.group?.name || c.name || ''})`;

const getMajorLabel = (id) => {
    const mdl = props.dropdowns?.major_degree_levels?.find(m => m.id === id);
    if (!mdl) return '-';
    return `${mdl.major?.name || ''} (${mdl.degree_level?.name || ''})`;
};

watch(() => props.open, (newVal) => {
    if (newVal) {
        form.curriculum_id = null;
        form.academic_year_id = null;
        form.major_degree_level_id = null;
        form.semester_id = null;
        form.generation_id = null;
        form.shift_id = null;
        form.year_level = null;
        autoCreateClass.value = false;
        curriculums.value = [];
    }
});

const handleOk = async () => {
    if (!autoCreateClass.value && !form.curriculum_id) {
        return message.warning('សូមជ្រើសរើសថ្នាក់សិក្សាជាមុនសិន!');
    }

    if (autoCreateClass.value && !hasRequiredFiltersForAutoCreate.value) {
        return message.warning('សូមបំពេញ ឆ្នាំសិក្សា, ជំនាញ, និងឆមាស ដើម្បីបង្កើតថ្នាក់ដោយស្វ័យប្រវត្តិ!');
    }

    if (!props.studentIds.length) return message.warning('មិនមានសិស្សត្រូវបានជ្រើសរើសទេ!');

    submitting.value = true;
    try {
        const payload = {
            student_ids: props.studentIds,
        };

        if (autoCreateClass.value) {
            // Pass all filter params so backend can find or create the class
            payload.auto_create = true;
            payload.academic_year_id = form.academic_year_id;
            payload.major_degree_level_id = form.major_degree_level_id;
            payload.semester_id = form.semester_id;
            payload.year_level = form.year_level;
            payload.generation_id = form.generation_id;
            payload.shift_id = form.shift_id;
        } else {
            payload.curriculum_id = form.curriculum_id;
        }

        const res = await axios.post('/educational/api/bulk-enroll', payload);

        if (res.data.success) {
            message.success(res.data.message);
            if (res.data.errors && res.data.errors.length > 0) {
                console.warn('Some students skipped:', res.data.errors);
            }
            emit('success');
            emit('update:open', false);
        }
    } catch (err) {
        message.error(err.response?.data?.message || 'មានបញ្ហាក្នុងការចុះឈ្មោះ ❌');
    } finally {
        submitting.value = false;
    }
};
</script>
