<template>
    <a-modal :open="open" :title="`ចុះឈ្មោះសិស្សថ្មីជាក្រុម (Bulk Registration) - ${studentIds.length} នាក់`" @ok="handleOk" @cancel="$emit('update:open', false)" :confirm-loading="submitting" width="600px">
        <div class="mb-6 p-4 bg-blue-50 rounded-xl border border-blue-100 flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center text-white">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div>
                <h4 class="m-0 font-black text-gray-800">បង្កើតកិច្ចសន្យាសិក្សាសម្រាប់សិស្ស: {{ studentIds.length }} នាក់</h4>
                <p class="m-0 text-xs text-gray-400 font-bold uppercase">ព័ត៌មាននេះនឹងកំណត់តម្លៃសិក្សាសរុបសម្រាប់ពួកគេ</p>
            </div>
        </div>

        <a-form layout="vertical">
            <a-form-item label="Academic Year (ឆ្នាំសិក្សា)" required>
                <a-select v-model:value="form.academic_year_id" placeholder="ជ្រើសរើសឆ្នាំសិក្សា" show-search option-filter-prop="label">
                    <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id" :label="ay.name">
                        {{ ay.name }}
                    </a-select-option>
                </a-select>
            </a-form-item>

            <a-form-item label="Program (ជំនាញ + កម្រិត)" required>
                <a-select v-model:value="form.major_degree_level_id" placeholder="ជ្រើសរើសជំនាញ" show-search option-filter-prop="label">
                    <a-select-option v-for="mdl in majorDegreeLevels" :key="mdl.id" :value="mdl.id" :label="`${mdl.major?.name} - ${mdl.degree_level?.name}`">
                        {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
                    </a-select-option>
                </a-select>
            </a-form-item>

            <a-form-item label="Year Level (ឆ្នាំទី)">
                <a-radio-group v-model:value="form.year_level" button-style="solid">
                    <a-radio-button v-for="n in 5" :key="n" :value="n">{{ n }}</a-radio-button>
                </a-radio-group>
            </a-form-item>

            <div v-if="form.academic_year_id && form.major_degree_level_id" class="mt-4 p-4 rounded-xl border-2 border-dashed border-blue-200 bg-blue-50/50 flex items-center justify-between">
                <div>
                    <span class="text-xs text-blue-400 font-bold uppercase block">តម្លៃសិក្សាក្នុងម្នាក់ (Price per student)</span>
                    <span v-if="loadingFee" class="text-gray-400 italic">កំពុងទាញយក...</span>
                    <span v-else class="text-2xl font-black text-blue-600">${{ baseFee }}</span>
                </div>
                <div class="text-right">
                    <span class="text-xs text-gray-400 font-bold uppercase block">សរុប (Total Estim.)</span>
                    <span class="text-lg font-black text-gray-800">${{ baseFee * studentIds.length }}</span>
                </div>
            </div>
            <div v-else class="mt-4 p-4 rounded-xl bg-gray-50 border border-gray-100 text-center text-gray-400 text-xs italic">
                សូមរើសឆ្នាំសិក្សា និងជំនាញ ដើម្បីមើលតម្លៃសិក្សា
            </div>
        </a-form>
    </a-modal>
</template>

<script setup>
import { ref, reactive, onMounted, watch } from 'vue';
import axios from 'axios';
import { message } from 'ant-design-vue';

const props = defineProps({
    open: Boolean,
    studentIds: { type: Array, default: () => [] },
    dropdowns: Object
});

const emit = defineEmits(['update:open', 'success']);

const submitting = ref(false);
const loadingFee = ref(false);
const baseFee = ref(0);
const academicYears = ref(props.dropdowns?.academic_years || []);
const majorDegreeLevels = ref(props.dropdowns?.major_degree_levels || []);

const form = reactive({
    academic_year_id: null,
    major_degree_level_id: null,
    year_level: 1
});

const fetchFee = async () => {
    if (!form.academic_year_id || !form.major_degree_level_id) return;
    loadingFee.value = true;
    try {
        const res = await axios.get('/educational/tuition-fees/lookup', { params: form });
        if (res.data && res.data.success) {
            baseFee.value = Number(res.data.fee);
        }
    } catch (e) {
        console.error('Lookup Fee Error', e);
    } finally {
        loadingFee.value = false;
    }
};

watch(() => [form.academic_year_id, form.major_degree_level_id, form.year_level], () => {
    fetchFee();
});

onMounted(async () => {
    if (!academicYears.value.length || !majorDegreeLevels.value.length) {
        try {
            const res = await axios.get('/educational/curriculums/json');
            const curriculums = res.data?.curriculums || [];
            
            const uniqueYears = new Map();
            const uniqueMDLs = new Map();

            curriculums.forEach(c => {
                if (c.academic_year?.id && !uniqueYears.has(c.academic_year.id)) {
                    uniqueYears.set(c.academic_year.id, { id: c.academic_year.id, name: c.academic_year.name });
                }
                if (c.major_degree_level?.id && !uniqueMDLs.has(c.major_degree_level.id)) {
                    uniqueMDLs.set(c.major_degree_level.id, c.major_degree_level);
                }
            });

            academicYears.value = Array.from(uniqueYears.values());
            majorDegreeLevels.value = Array.from(uniqueMDLs.values());
        } catch (e) {
            console.error('Failed to load bulk registration dependencies', e);
        }
    }
});

const handleOk = async () => {
    if (!form.academic_year_id || !form.major_degree_level_id) {
        return message.warning('សូមបំពេញព័ត៌មានឱ្យបានគ្រប់គ្រាន់!');
    }
    
    submitting.value = true;
    try {
        const res = await axios.post('/educational/api/bulk-register', {
            student_ids: props.studentIds,
            ...form
        });
        
        if (res.data.success) {
            message.success(res.data.message);
            emit('success');
            emit('update:open', false);
        } else {
            message.error(res.data.message);
        }
    } catch (err) {
        message.error(err.response?.data?.message || 'មានបញ្ហាក្នុងការចុះឈ្មោះ ❌');
    } finally {
        submitting.value = false;
    }
};
</script>






