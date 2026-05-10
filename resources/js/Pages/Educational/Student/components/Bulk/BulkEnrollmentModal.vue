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
            <a-form-item label="Academic Year (ឆ្នាំសិក្សា)">
                <a-select v-model:value="form.academic_year_id" placeholder="Select year" allow-clear @change="fetchCurriculums">
                    <a-select-option v-for="ay in dropdowns.academic_years" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                </a-select>
            </a-form-item>

            <a-row :gutter="12">
                <a-col :span="12">
                    <a-form-item label="Degree Level (កម្រិតសញ្ញាបត្រ)">
                        <a-select v-model:value="form.degree_level_id" placeholder="Select level" allow-clear @change="fetchCurriculums">
                            <a-select-option v-for="dl in dropdowns.degree_levels" :key="dl.id" :value="dl.id">{{ dl.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                <a-col :span="12">
                    <a-form-item label="Major (ជំនាញ)">
                        <a-select v-model:value="form.major_id" placeholder="Select major" allow-clear @change="fetchCurriculums">
                            <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
            </a-row>

            <a-divider style="margin: 8px 0" />

            <a-form-item label="ជ្រើសរើស ឆមាស/វេន/ក្រុមសិក្សា (Available Classes)" required>
                <a-select v-model:value="form.curriculum_id" placeholder="Choose a class..." :loading="loadingCurriculums" show-search option-filter-prop="label">
                    <a-select-option v-for="c in curriculums" :key="c.id" :value="c.id" :label="getCurriculumLabel(c)">
                        <div class="py-1">
                            <span class="font-black text-purple-600">Semester {{ c.semester?.name }}</span>
                            <span class="mx-2 text-gray-300">|</span>
                            <span class="font-bold text-gray-800">{{ c.shift?.name }}</span>
                            <span class="mx-2 text-gray-300">|</span>
                            <span class="text-xs text-gray-400">Class: {{ c.group?.name }}</span>
                            <div class="text-[10px] text-gray-400 uppercase mt-1">
                                {{ c.major_degree_level?.major?.name }} - {{ c.major_degree_level?.degree_level?.name }} (Gen: {{ c.generation?.name }})
                            </div>
                        </div>
                    </a-select-option>
                </a-select>
            </a-form-item>
        </a-form>
    </a-modal>
</template>

<script setup>
import { ref, reactive, watch } from 'vue';
import axios from 'axios';
import { message } from 'ant-design-vue';

const props = defineProps({
    open: Boolean,
    studentIds: { type: Array, default: () => [] },
    dropdowns: { type: Object, default: () => ({ academic_years: [], majors: [], degree_levels: [] }) }
});

const emit = defineEmits(['update:open', 'success']);

const submitting = ref(false);
const loadingCurriculums = ref(false);
const curriculums = ref([]);

const form = reactive({
    curriculum_id: null,
    academic_year_id: null,
    major_id: null,
    degree_level_id: null
});

const fetchCurriculums = async () => {
    loadingCurriculums.value = true;
    try {
        const res = await axios.get('/educational/curriculums/json', {
            params: {
                academic_year_id: form.academic_year_id,
                major_id: form.major_id,
                degree_level_id: form.degree_level_id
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

const getCurriculumLabel = (c) => `Semester ${c.semester?.name} - ${c.shift?.name} (${c.group?.name})`;

watch(() => props.open, (newVal) => {
    if (newVal) {
        form.curriculum_id = null;
        fetchCurriculums();
    }
});

const handleOk = async () => {
    if (!form.curriculum_id) return message.warning('សូមជ្រើសរើសថ្នាក់សិក្សាជាមុនសិន!');
    if (!props.studentIds.length) return message.warning('មិនមានសិស្សត្រូវបានជ្រើសរើសទេ!');
    
    submitting.value = true;
    try {
        const res = await axios.post('/educational/api/bulk-enroll', {
            student_ids: props.studentIds,
            curriculum_id: form.curriculum_id
        });
        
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






